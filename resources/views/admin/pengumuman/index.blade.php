@extends('layouts.app')

@section('title', 'Kelola Pengumuman')

@section('content')
    <div class="section-heading">
        <div>
            <span class="eyebrow">Informasi resmi</span>
            <h1>Kelola pengumuman</h1>
            <p>Buat, perbarui, atau hapus informasi yang ditampilkan kepada peserta.</p>
        </div>
        <a class="button" href="{{ route('admin.pengumuman.create') }}">Buat pengumuman</a>
    </div>

    @if ($pengumuman->isEmpty())
        <div class="empty-state">Belum ada pengumuman. Buat informasi pertama untuk peserta.</div>
    @else
        <p class="table-scroll-hint">Geser tabel ke samping untuk melihat seluruh kolom.</p>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar pengumuman, dapat digeser horizontal">
            <table class="announcement-admin-table">
                <thead>
                    <tr>
                        <th>Informasi</th>
                        <th>Media</th>
                        <th>Dikelola oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pengumuman as $item)
                        <tr data-table-row>
                            <td>
                                <span class="eyebrow">{{ $item->created_at->format('d-m-Y H:i') }}</span>
                                <a class="announcement-admin-table__title" href="{{ route('pengumuman.show', $item) }}">
                                    {{ $item->judul }}
                                </a>
                                <p class="announcement-admin-table__summary">{{ \Illuminate\Support\Str::limit($item->isi, 180) }}</p>
                            </td>
                            <td>
                                @if ($item->media_path && $item->media_mime_type)
                                    <div class="announcement-admin-table__media">
                                        @include('partials.pengumuman-media', ['item' => $item])
                                    </div>
                                @else
                                    <span class="muted">Tanpa media</span>
                                @endif
                            </td>
                            <td>{{ $item->admin?->name ?? 'Tim vaksinasi' }}</td>
                            <td>
                                <div class="announcement-admin-table__actions">
                                    <a class="button button--outline button--small" href="{{ route('admin.pengumuman.edit', $item) }}">
                                        Edit
                                    </a>
                                    <form
                                        action="{{ route('admin.pengumuman.destroy', $item) }}"
                                        method="POST"
                                        onsubmit="return confirm('Hapus pengumuman ini?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="button--danger button--small" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="pagination-wrap">{{ $pengumuman->links() }}</div>
@endsection
