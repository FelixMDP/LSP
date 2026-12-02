@extends('layouts.app')

@section('title', 'Verifikasi Akun Peserta')

@section('content')
    <div class="section-heading">
        <div>
            <span class="eyebrow">Administrasi peserta</span>
            <h1>Verifikasi akun</h1>
            <p>Periksa data peserta sebelum memberikan akses ke layanan.</p>
        </div>
    </div>

    @include('partials.admin-person-search', [
        'action' => route('admin.verifikasi-akun.index'),
        'status' => $status,
        'statuses' => [
            'pending' => 'Menunggu verifikasi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'semua' => 'Semua status',
        ],
    ])

    @if ($peserta->isEmpty())
        <div class="empty-state">
            {{ request()->filled('search') || $status !== 'pending' ? 'Tidak ada akun peserta yang cocok dengan filter.' : 'Tidak ada akun yang menunggu verifikasi.' }}
        </div>
    @else
        <p class="table-scroll-hint">Geser tabel ke samping untuk melihat seluruh kolom.</p>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar akun peserta, dapat digeser horizontal">
            <table>
                <thead>
                    <tr>
                        <th>Peserta</th>
                        <th>Identitas</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($peserta as $user)
                        <tr data-table-row>
                            <td><strong>{{ $user->name }}</strong><br><span class="muted">{{ $user->email }}</span></td>
                            <td>NIK: {{ $user->profilPeserta?->nik ?? '-' }}<br>Telepon: {{ $user->profilPeserta?->no_telepon ?? '-' }}</td>
                            <td>{{ $user->profilPeserta?->alamat ?? '-' }}</td>
                            <td>
                                <span class="badge">{{ $user->status_akun }}</span>
                                @if ($user->alasan_penolakan)
                                    <p class="form-error">{{ $user->alasan_penolakan }}</p>
                                @endif
                            </td>
                            <td>
                                @if ($user->status_akun === 'pending')
                                    <div class="stack">
                                        <form action="{{ route('admin.verifikasi-akun.terima', $user) }}" method="POST">
                                            @csrf
                                            <button type="submit">Terima akun</button>
                                        </form>
                                        <form action="{{ route('admin.verifikasi-akun.tolak', $user) }}" method="POST">
                                            @csrf
                                            <label class="sr-only" for="alasan-{{ $user->id }}">Alasan penolakan</label>
                                            <input id="alasan-{{ $user->id }}" name="alasan_penolakan" placeholder="Alasan penolakan" required>
                                            <button class="button--outline" type="submit">Tolak akun</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="muted">{{ $user->verifier?->name ?? 'Sistem' }}</span>
                                    @if ($user->verified_at)
                                        <br><span class="muted">{{ $user->verified_at->format('d-m-Y H:i') }}</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $peserta->links() }}</div>
    @endif
@endsection
