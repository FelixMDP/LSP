@extends('layouts.app')

@section('title', 'Verifikasi Pendaftaran')

@section('content')
    <div class="section-heading">
        <div>
            <span class="eyebrow">Persetujuan admin</span>
            <h1>Verifikasi pendaftaran</h1>
            <p>Tinjau peserta dan jadwal pilihan sebelum memberi keputusan.</p>
        </div>
    </div>

    @include('partials.admin-person-search', [
        'action' => route('admin.pendaftaran.index'),
        'status' => $status,
        'statuses' => [
            'pending' => 'Menunggu verifikasi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'kedaluwarsa' => 'Kedaluwarsa',
            'semua' => 'Semua status',
        ],
    ])

    @if ($pendaftaran->isEmpty())
        <div class="empty-state">
            {{ request()->filled('search') || $status !== 'pending' ? 'Tidak ada pendaftaran peserta yang cocok dengan filter.' : 'Tidak ada pendaftaran yang menunggu verifikasi.' }}
        </div>
    @else
        <p class="table-scroll-hint">Geser tabel ke samping untuk melihat seluruh kolom.</p>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar pendaftaran, dapat digeser horizontal">
            <table>
                <thead>
                    <tr>
                        <th>Peserta</th>
                        <th>Identitas</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendaftaran as $item)
                        <tr data-table-row>
                            <td><strong>{{ $item->user->name }}</strong><br><span class="muted">{{ $item->user->email }}</span></td>
                            <td>{{ $item->user->profilPeserta?->nik ?? '-' }}</td>
                            <td>{{ $item->jadwal->tanggal->format('d-m-Y') }}<br>{{ substr($item->jadwal->jam_mulai, 0, 5) }}-{{ substr($item->jadwal->jam_selesai, 0, 5) }}</td>
                            <td>
                                <span class="badge">{{ $item->status_pendaftaran }}</span>
                                @if ($item->alasan_penolakan)
                                    <p class="form-error">{{ $item->alasan_penolakan }}</p>
                                @endif
                                @if ($item->verified_at)
                                    <p class="muted">{{ $item->verifier?->name ?? 'Sistem' }}<br>{{ $item->verified_at->format('d-m-Y H:i') }}</p>
                                @endif
                            </td>
                            <td><a class="button button--outline button--small" href="{{ route('admin.pendaftaran.show', $item) }}">Periksa detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $pendaftaran->links() }}</div>
    @endif
@endsection
