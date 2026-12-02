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
        <article class="content-card announcement-card">
            <a
                class="announcement-card__link"
                href="{{ route('peserta.pengumuman.show', $item) }}"
                aria-label="Buka pengumuman: {{ $item->judul }}"
            ></a>
            <div class="announcement-card__content">
                <span class="eyebrow">{{ $item->created_at->format('d-m-Y H:i') }} · {{ $item->admin?->name ?? 'Tim vaksinasi' }}</span>
                <h2 class="announcement-card__title">{{ $item->judul }}</h2>
                <p class="announcement-list-preview">{{ \Illuminate\Support\Str::limit($item->isi, 220) }}</p>
            </div>
            @if ($item->media_path && $item->media_mime_type)
                <div class="announcement-card__media">
                    @include('partials.pengumuman-media', ['item' => $item])
                </div>
            @endif
        </article>
    @empty
        <div class="empty-state">Belum ada pengumuman saat ini.</div>
    @endforelse

    <div class="pagination-wrap">{{ $pengumuman->links() }}</div>
@endsection
