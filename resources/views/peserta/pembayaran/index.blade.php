@extends('layouts.app')

@section('title', 'Pembayaran Vaksinasi')

@section('content')
    <div class="section-heading">
        <div>
            <span class="eyebrow">Pembayaran peserta</span>
            <h1>Pembayaran vaksinasi</h1>
            <p>Unggah bukti setelah pendaftaran jadwal Anda diterima.</p>
        </div>
    </div>

    @if (!is_int($biaya) || $biaya < 1)
        <div class="alert alert--error">
            Nominal pembayaran belum dikonfigurasi. Admin perlu mengatur <code>VAKSINASI_BIAYA</code>.
        </div>
    @else
        <section class="content-card">
            <span class="eyebrow">Nominal pembayaran</span>
            <h2>Rp {{ number_format($biaya, 0, ',', '.') }}</h2>
            <p class="muted">Nominal ini ditetapkan sistem. Unggah bukti berformat JPG, PNG, atau PDF dengan ukuran maksimal 5 MB.</p>
        </section>
    @endif

    @php
        $hasAcceptedRegistration = $pendaftaran->getCollection()->contains(
            fn ($item) => $item->status_pendaftaran === \App\Models\PendaftaranVaksinasi::STATUS_DITERIMA
        );
    @endphp

    @if ($hasAcceptedRegistration && is_int($biaya) && $biaya > 0)
        <section class="transfer-card" aria-label="Informasi rekening simulasi">
            <div class="transfer-card__heading">
                <span class="eyebrow">Pembayaran simulasi</span>
                <span class="badge">Rekening demo</span>
            </div>
            <p class="muted">Gunakan informasi ini sebagai panduan simulasi unggah bukti pembayaran.</p>
            <dl class="transfer-details">
                <div>
                    <dt>Bank</dt>
                    <dd>{{ $rekeningDemo['bank'] }}</dd>
                </div>
                <div>
                    <dt>Nomor rekening</dt>
                    <dd class="transfer-details__number">{{ $rekeningDemo['nomor'] }}</dd>
                </div>
                <div>
                    <dt>Atas nama</dt>
                    <dd>{{ $rekeningDemo['atas_nama'] }}</dd>
                </div>
                <div>
                    <dt>Nominal</dt>
                    <dd>Rp {{ number_format($biaya, 0, ',', '.') }}</dd>
                </div>
            </dl>
            <p class="transfer-card__notice">Ini rekening fiktif untuk demonstrasi. Jangan melakukan transfer uang sungguhan.</p>
        </section>
    @endif

    @if ($pendaftaran->isEmpty())
        <div class="empty-state">Belum ada pendaftaran vaksinasi. Pilih jadwal terlebih dahulu.</div>
    @else
        <p class="table-scroll-hint">Geser tabel ke samping untuk melihat seluruh kolom.</p>
        <div class="table-wrap payment-history-table" tabindex="0" role="region" aria-label="Riwayat pembayaran vaksinasi">
            <table>
                <thead>
                    <tr>
                        <th>Jadwal</th>
                        <th>Status pendaftaran</th>
                        <th>Status pembayaran</th>
                        <th>Nominal</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendaftaran as $item)
                        <tr data-table-row>
                            <td>
                                <strong>{{ $item->jadwal->tanggal->format('d-m-Y') }}</strong>
                                <span class="muted">
                                    {{ substr($item->jadwal->jam_mulai, 0, 5) }}-{{ substr($item->jadwal->jam_selesai, 0, 5) }}
                                </span>
                            </td>
                            <td><span class="badge">{{ $item->status_pendaftaran }}</span></td>
                            <td>
                                @if ($item->pembayaran)
                                    <span class="badge">{{ $item->pembayaran->status_pembayaran }}</span>
                                    @if ($item->pembayaran->alasan_penolakan)
                                        <p class="payment-history-note">Alasan penolakan: {{ $item->pembayaran->alasan_penolakan }}</p>
                                    @endif
                                    @if (
                                        $item->status_pendaftaran === \App\Models\PendaftaranVaksinasi::STATUS_DITERIMA
                                        && $item->pembayaran->status_pembayaran === \App\Models\Pembayaran::STATUS_DITOLAK
                                        && $item->pembayaran->verified_at
                                    )
                                        <p class="payment-history-note">
                                            Unggah ulang sebelum
                                            <time
                                                datetime="{{ $item->pembayaran->verified_at->copy()->addHour()->toIso8601String() }}"
                                                data-local-time
                                            >{{ $item->pembayaran->verified_at->copy()->addHour()->format('d-m-Y H:i') }}</time>.
                                        </p>
                                    @endif
                                @else
                                    <span class="badge badge--muted">Bukti pembayaran belum dikirim</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $jumlahPembayaran = $item->pembayaran?->jumlah_pembayaran ?? $biaya;
                                @endphp
                                @if (is_numeric($jumlahPembayaran))
                                    Rp {{ number_format((float) $jumlahPembayaran, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="payment-history-action">
                                @if ($item->status_pendaftaran === \App\Models\PendaftaranVaksinasi::STATUS_KEDALUWARSA)
                                    <p class="payment-history-note">Batas waktu unggah ulang telah lewat. Kuota sudah dilepaskan.</p>
                                    <a class="button button--small" href="{{ route('peserta.jadwal.index') }}">Daftar ulang dan pilih jadwal</a>
                                @elseif ($item->status_pendaftaran === \App\Models\PendaftaranVaksinasi::STATUS_DITERIMA)
                                    @if (!$item->pembayaran || $item->pembayaran->status_pembayaran === \App\Models\Pembayaran::STATUS_DITOLAK)
                                        @if (is_int($biaya) && $biaya > 0)
                                            <form
                                                class="payment-upload-form"
                                                action="{{ route('peserta.pembayaran.store', $item) }}"
                                                method="POST"
                                                enctype="multipart/form-data"
                                            >
                                                @csrf
                                                <label for="bukti-{{ $item->id }}">Bukti pembayaran</label>
                                                <input
                                                    id="bukti-{{ $item->id }}"
                                                    type="file"
                                                    name="bukti_pembayaran"
                                                    accept=".jpg,.jpeg,.png,.pdf"
                                                    required
                                                >
                                                <button class="button--small" type="submit">Kirim bukti pembayaran</button>
                                            </form>
                                        @endif
                                    @elseif ($item->pembayaran->status_pembayaran === \App\Models\Pembayaran::STATUS_PENDING)
                                        <span class="badge badge--muted">Menunggu verifikasi admin</span>
                                    @else
                                        <span class="badge">Pembayaran terverifikasi</span>
                                    @endif
                                @elseif ($item->status_pendaftaran === \App\Models\PendaftaranVaksinasi::STATUS_PENDING)
                                    <span class="badge badge--muted">Menunggu verifikasi pendaftaran</span>
                                @else
                                    <span class="badge badge--muted">Pendaftaran belum disetujui</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="pagination-wrap">{{ $pendaftaran->links() }}</div>
@endsection
