<?php

namespace App\Http\Controllers;

use App\Models\JadwalVaksinasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminJadwalVaksinasiController extends Controller
{
    public function index(): View
    {
        $jadwal = JadwalVaksinasi::query()
            ->withCount('pendaftaranAktif')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('admin.jadwal.index', compact('jadwal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        if (
            $validated['tanggal'] === today()->toDateString()
            && $validated['jam_mulai'] <= now()->format('H:i')
        ) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jam mulai untuk jadwal hari ini harus lebih dari waktu sekarang.',
            ]);
        }

        $jadwalDuplikat = JadwalVaksinasi::query()
            ->whereDate('tanggal', $validated['tanggal'])
            ->where('jam_mulai', $validated['jam_mulai'].':00')
            ->where('jam_selesai', $validated['jam_selesai'].':00')
            ->exists();

        if ($jadwalDuplikat) {
            throw ValidationException::withMessages([
                'tanggal' => 'Jadwal dengan tanggal dan waktu tersebut sudah tersedia.',
            ]);
        }

        JadwalVaksinasi::query()->create([
            'tanggal' => $validated['tanggal'],
            'jam_mulai' => $validated['jam_mulai'].':00',
            'jam_selesai' => $validated['jam_selesai'].':00',
            'kuota' => $validated['kuota'],
        ]);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('success', 'Jadwal vaksinasi berhasil ditambahkan.');
    }
}
