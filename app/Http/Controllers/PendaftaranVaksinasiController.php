<?php

namespace App\Http\Controllers;

use App\Models\JadwalVaksinasi;
use App\Models\PendaftaranVaksinasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranVaksinasiController extends Controller
{
    public function index(Request $request): View
    {
        PendaftaranVaksinasi::expireRejectedPaymentRegistrations();

        $userId = $request->user()->getAuthIdentifier();
        $pendaftaranAktif = $request->user()
            ->pendaftaranVaksinasi()
            ->with('jadwal')
            ->whereIn('status_pendaftaran', [
                PendaftaranVaksinasi::STATUS_PENDING,
                PendaftaranVaksinasi::STATUS_DITERIMA,
            ])
            ->whereHas('jadwal', fn (Builder $query) => $query->belumLewat())
            ->first();

        $jadwal = JadwalVaksinasi::query()
            ->withCount('pendaftaranAktif')
            ->withExists([
                'pendaftaran as sudah_mendaftar' => fn (Builder $query) => $query
                    ->where('user_id', $userId)
                    ->whereIn('status_pendaftaran', [
                        PendaftaranVaksinasi::STATUS_PENDING,
                        PendaftaranVaksinasi::STATUS_DITERIMA,
                    ]),
            ])
            ->belumLewat()
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('peserta.jadwal.index', compact('jadwal', 'pendaftaranAktif'));
    }

    public function store(Request $request): RedirectResponse
    {
        PendaftaranVaksinasi::expireRejectedPaymentRegistrations();

        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:jadwal_vaksinasi,id'],
        ]);

        $userId = $request->user()->getAuthIdentifier();

        try {
            DB::transaction(function () use ($validated, $userId): void {
                User::query()
                    ->lockForUpdate()
                    ->findOrFail($userId);

                if (PendaftaranVaksinasi::query()
                    ->where('user_id', $userId)
                    ->whereIn('status_pendaftaran', [
                        PendaftaranVaksinasi::STATUS_PENDING,
                        PendaftaranVaksinasi::STATUS_DITERIMA,
                    ])
                    ->whereHas('jadwal', fn (Builder $query) => $query->belumLewat())
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'jadwal_id' => 'Anda sudah memiliki pendaftaran vaksinasi aktif. Selesaikan pendaftaran tersebut sebelum memilih jadwal lain.',
                    ]);
                }

                $jadwal = JadwalVaksinasi::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['jadwal_id']);

                if ($jadwal->pendaftaran()
                    ->where('user_id', $userId)
                    ->whereIn('status_pendaftaran', [
                        PendaftaranVaksinasi::STATUS_PENDING,
                        PendaftaranVaksinasi::STATUS_DITERIMA,
                    ])
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'jadwal_id' => 'Anda sudah terdaftar pada jadwal ini.',
                    ]);
                }

                if ($jadwal->hasEnded(now('Asia/Jakarta'))) {
                    throw ValidationException::withMessages([
                        'jadwal_id' => 'Jadwal vaksinasi tersebut sudah lewat.',
                    ]);
                }

                if ($jadwal->pendaftaranAktif()->count() >= $jadwal->kuota) {
                    throw ValidationException::withMessages([
                        'jadwal_id' => 'Kuota jadwal vaksinasi sudah penuh.',
                    ]);
                }

                $jadwal->pendaftaran()->create([
                    'user_id' => $userId,
                    'status_pendaftaran' => PendaftaranVaksinasi::STATUS_PENDING,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Anda sudah terdaftar pada jadwal ini.',
            ]);
        }

        return redirect()
            ->route('peserta.jadwal.index')
            ->with('success', 'Pendaftaran jadwal berhasil disimpan.');
    }
}
