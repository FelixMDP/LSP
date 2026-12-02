@php
    $mediaUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($item->media_path);
@endphp

<figure class="announcement-media">
    @if (str_starts_with($item->media_mime_type, 'image/'))
        <img src="{{ $mediaUrl }}" alt="Lampiran pengumuman: {{ $item->judul }}" loading="lazy">
    @elseif (str_starts_with($item->media_mime_type, 'video/'))
        <video controls preload="metadata" playsinline>
            <source src="{{ $mediaUrl }}" type="{{ $item->media_mime_type }}">
            Browser Anda tidak mendukung pemutaran video.
        </video>
        <figcaption class="announcement-media__caption">
            Putar video menggunakan kontrol di atas.
            <a href="{{ $mediaUrl }}" download>Unduh video</a> jika format tidak didukung browser.
        </figcaption>
    @endif
</figure>
