<dialog
    class="announcement-dialog"
    id="announcement-detail-{{ $item->id }}"
    aria-labelledby="announcement-detail-title-{{ $item->id }}"
    data-announcement-dialog
>
    <article class="announcement-dialog__panel">
        <div class="announcement-dialog__header">
            <span class="eyebrow">{{ $item->created_at->format('d-m-Y H:i') }} · {{ $item->admin?->name ?? 'Tim vaksinasi' }}</span>
            <form method="dialog">
                <button class="button button--outline button--small" type="submit">Tutup</button>
            </form>
        </div>
        <h2 id="announcement-detail-title-{{ $item->id }}">{{ $item->judul }}</h2>
        <div class="announcement-dialog__content">{{ $item->isi }}</div>
        @if ($item->media_path && $item->media_mime_type)
            @include('partials.pengumuman-media', ['item' => $item])
        @endif
    </article>
</dialog>
