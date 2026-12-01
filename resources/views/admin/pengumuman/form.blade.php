@extends('layouts.app')

@section('title', $pengumuman->exists ? 'Edit Pengumuman' : 'Buat Pengumuman')

@section('content')
    <section class="form-card">
        <span class="eyebrow">Informasi peserta</span>
        <h1>{{ $pengumuman->exists ? 'Perbarui pengumuman' : 'Buat pengumuman' }}</h1>
        <p class="form-intro">Isi judul dan informasi yang ingin disampaikan.</p>

        <form
            action="{{ $pengumuman->exists ? route('admin.pengumuman.update', $pengumuman) : route('admin.pengumuman.store') }}"
            method="POST"
            enctype="multipart/form-data"
        >
            @csrf
            @if ($pengumuman->exists)
                @method('PUT')
            @endif

            <div class="field">
                <label for="judul">Judul</label>
                <input id="judul" name="judul" maxlength="255" value="{{ old('judul', $pengumuman->judul) }}" required autofocus>
                @error('judul')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="isi">Isi pengumuman</label>
                <textarea id="isi" name="isi" maxlength="20000" required>{{ old('isi', $pengumuman->isi) }}</textarea>
                @error('isi')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="media">Gambar atau video (opsional)</label>
                <input
                    id="media"
                    name="media"
                    type="file"
                    accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                >
                <small class="muted">JPG, PNG, WEBP, GIF, MP4, WEBM, atau MOV; maksimal 20 MB.</small>
                @error('media')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            @if ($pengumuman->media_path && $pengumuman->media_mime_type)
                <div class="field">
                    <span class="eyebrow">Media saat ini</span>
                    @include('partials.pengumuman-media', ['item' => $pengumuman])
                </div>
            @endif

            <div class="actions">
                <button type="submit">Simpan pengumuman</button>
                <a class="button button--outline" href="{{ route('admin.pengumuman.index') }}">Batal</a>
            </div>
        </form>
    </section>
@endsection
