<?php

namespace App\Http\Controllers;

use App\Models\PendaftaranVaksinasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminVerifikasiPendaftaranController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,diterima,ditolak,kedaluwarsa,semua'],
        ]);
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? 'pending';

        $query = PendaftaranVaksinasi::query()
            ->with(['user.profilPeserta', 'jadwal', 'verifier']);

        if ($status !== 'semua') {
            $query->where('status_pendaftaran', $status);
        }

        if ($search !== '') {
            $query->whereHas('user', function (Builder $userQuery) use ($search): void {
                $userQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profilPeserta', function (Builder $profileQuery) use ($search): void {
                        $profileQuery
                            ->where('nik', 'like', "%{$search}%")
                            ->orWhere('no_telepon', 'like', "%{$search}%");
                    });
            });
        }

        $pendaftaran = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pendaftaran.index', compact('pendaftaran', 'status'));
    }

    public function show(PendaftaranVaksinasi $pendaftaran): View
    {
        $pendaftaran->load(['user.profilPeserta', 'jadwal', 'verifier']);

        return view('admin.pendaftaran.show', compact('pendaftaran'));
    }

    public function terima(PendaftaranVaksinasi $pendaftaran): RedirectResponse
    {
        DB::transaction(function () use ($pendaftaran): void {
            $pendaftaran = PendaftaranVaksinasi::query()
                ->lockForUpdate()
                ->findOrFail($pendaftaran->id);

            abort_unless(
                $pendaftaran->status_pendaftaran === PendaftaranVaksinasi::STATUS_PENDING,
                404,
                'Pendaftaran tidak ditemukan atau sudah diverifikasi.'
            );

            $pendaftaran->update([
                'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITERIMA,
                'alasan_penolakan' => null,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.pendaftaran.index')
            ->with('success', 'Pendaftaran berhasil diterima.');
    }

    public function tolak(Request $request, PendaftaranVaksinasi $pendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($pendaftaran, $validated): void {
            $pendaftaran = PendaftaranVaksinasi::query()
                ->lockForUpdate()
                ->findOrFail($pendaftaran->id);

            abort_unless(
                $pendaftaran->status_pendaftaran === PendaftaranVaksinasi::STATUS_PENDING,
                404,
                'Pendaftaran tidak ditemukan atau sudah diverifikasi.'
            );

            $pendaftaran->update([
                'status_pendaftaran' => PendaftaranVaksinasi::STATUS_DITOLAK,
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.pendaftaran.index')
            ->with('success', 'Pendaftaran berhasil ditolak.');
    }
}
