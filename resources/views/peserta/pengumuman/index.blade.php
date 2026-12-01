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
        <article class="content-card">
            <a
                class="announcement-detail-trigger"
                href="{{ route('peserta.pengumuman.show', $item) }}"
                data-announcement-open="announcement-detail-{{ $item->id }}"
                aria-haspopup="dialog"
                aria-label="Lihat detail: {{ $item->judul }}"
            >
                <span class="eyebrow">{{ $item->created_at->format('d-m-Y H:i') }} · {{ $item->admin?->name ?? 'Tim vaksinasi' }}</span>
                <span class="announcement-detail-trigger__title">{{ $item->judul }}</span>
                <span class="text-link">Lihat detail <span aria-hidden="true">→</span></span>
            </a>
            <p class="announcement-list-preview">{{ \Illuminate\Support\Str::limit($item->isi, 220) }}</p>
            @include('partials.announcement-detail-dialog', ['item' => $item])
        </article>
    @empty
        <div class="empty-state">Belum ada pengumuman saat ini.</div>
    @endforelse

    <div class="pagination-wrap">{{ $pengumuman->links() }}</div>
@endsection
