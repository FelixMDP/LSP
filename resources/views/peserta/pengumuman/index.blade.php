@extends('layouts.app')

@section('title', 'Pengumuman')

@section('content')
    <div class="section-heading">
        <div>
            <span class="eyebrow">Informasi resmi</span>
            <h1>Pengumuman vaksinasi</h1>
            <p>Informasi terbaru dari admin untuk peserta.</p>
        </div>
    </div>

    @forelse ($pengumuman as $item)
        <a
            class="content-card announcement-card-link"
            href="{{ route('peserta.pengumuman.show', $item) }}"
            aria-label="Buka pengumuman: {{ $item->judul }}"
        >
            <span class="eyebrow">{{ $item->created_at->format('d-m-Y H:i') }} · {{ $item->admin?->name ?? 'Tim vaksinasi' }}</span>
            <span class="announcement-card-link__title">{{ $item->judul }}</span>
            <span class="announcement-list-preview">{{ \Illuminate\Support\Str::limit($item->isi, 220) }}</span>
        </a>
    @empty
        <div class="empty-state">Belum ada pengumuman saat ini.</div>
    @endforelse

    <div class="pagination-wrap">{{ $pengumuman->links() }}</div>
@endsection
