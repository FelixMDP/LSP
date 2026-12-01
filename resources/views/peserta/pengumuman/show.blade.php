@extends('layouts.app')

@section('title', 'Detail Pengumuman')

@section('content')
    <article class="content-card announcement-detail-page">
        <a class="text-link" href="{{ route('peserta.pengumuman.index') }}">← Kembali ke pengumuman</a>
        <span class="eyebrow">{{ $pengumuman->created_at->format('d-m-Y H:i') }} · {{ $pengumuman->admin?->name ?? 'Tim vaksinasi' }}</span>
        <h1>{{ $pengumuman->judul }}</h1>
        <div class="announcement-dialog__content">{{ $pengumuman->isi }}</div>
        @if ($pengumuman->media_path && $pengumuman->media_mime_type)
            @include('partials.pengumuman-media', ['item' => $pengumuman])
        @endif
    </article>
@endsection
