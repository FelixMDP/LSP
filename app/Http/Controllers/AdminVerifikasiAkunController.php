<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminVerifikasiAkunController extends Controller
{
    // Menampilkan daftar akun peserta yang menunggu verifikasi
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,diterima,ditolak,semua'],
        ]);
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? 'pending';

        $query = User::query()
            ->with(['profilPeserta', 'verifier'])
            ->where('role', 'peserta');

        if ($status !== 'semua') {
            $query->where('status_akun', $status);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('profilPeserta', function (Builder $profileQuery) use ($search): void {
                        $profileQuery
                            ->where('nik', 'like', "%{$search}%")
                            ->orWhere('no_telepon', 'like', "%{$search}%");
                    });
            });
        }

        $peserta = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.verifikasi-akun', compact('peserta', 'status'));
    }

    // Menerima akun peserta
    public function terima(User $user)
    {
        if ($user->role !== 'peserta' || $user->status_akun !== 'pending') {
            abort(404, 'Data peserta tidak ditemukan atau sudah diverifikasi.');
        }

        $user->update([
            'status_akun' => 'diterima',
            'alasan_penolakan' => null,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.verifikasi-akun.index')
            ->with('success', 'Akun peserta berhasil diterima.');
    }

    // Menolak akun peserta
    public function tolak(Request $request, User $user)
    {
        if ($user->role !== 'peserta' || $user->status_akun !== 'pending') {
            abort(404, 'Data peserta tidak ditemukan atau sudah diverifikasi.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => 'required|string|max:1000',
        ]);

        $user->update([
            'status_akun' => 'ditolak',
            'alasan_penolakan' => $validated['alasan_penolakan'],
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.verifikasi-akun.index')
            ->with('success', 'Akun peserta berhasil ditolak.');
    }
}
