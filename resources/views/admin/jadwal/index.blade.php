@extends('layouts.app')

@section('title', 'Kelola Jadwal Vaksinasi')

@section('content')
    <div class="section-heading">
        <div>
            <span class="eyebrow">Pengaturan layanan</span>
            <h1>Kelola jadwal vaksinasi</h1>
            <p>Tambahkan tanggal, waktu, dan kuota yang dapat dipilih peserta.</p>
        </div>
    </div>

    <section class="form-card">
        <span class="eyebrow">Jadwal baru</span>
        <h2>Input jadwal vaksinasi</h2>
        <p class="form-intro">Jadwal yang disimpan akan langsung tersedia untuk peserta.</p>

        <form action="{{ route('admin.jadwal.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal</label>
                    <input
                        id="tanggal"
                        name="tanggal"
                        type="date"
                        min="{{ today()->toDateString() }}"
                        value="{{ old('tanggal') }}"
                        required
                    >
                    @error('tanggal')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="kuota">Kuota tersedia</label>
                    <input
                        id="kuota"
                        name="kuota"
                        type="number"
                        min="1"
                        max="10000"
                        value="{{ old('kuota', 50) }}"
                        required
                    >
                    @error('kuota')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="jam_mulai">Jam mulai</label>
                    <input
                        id="jam_mulai"
                        name="jam_mulai"
                        type="time"
                        value="{{ old('jam_mulai') }}"
                        required
                    >
                    @error('jam_mulai')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="jam_selesai">Jam selesai</label>
                    <input
                        id="jam_selesai"
                        name="jam_selesai"
                        type="time"
                        value="{{ old('jam_selesai') }}"
                        required
                    >
                    @error('jam_selesai')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <button type="submit">Simpan jadwal</button>
        </form>
    </section>

    <section class="content-card">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Daftar jadwal</span>
                <h2>Jadwal mendatang</h2>
                <p>Kuota menunjukkan jumlah tempat yang masih tersedia dari total kuota.</p>
            </div>
        </div>

        @if ($jadwal->isEmpty())
            <div class="empty-state">Belum ada jadwal vaksinasi mendatang.</div>
        @else
            <p class="table-scroll-hint">Geser tabel ke samping untuk melihat seluruh kolom.</p>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Daftar jadwal vaksinasi admin, dapat digeser horizontal">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Kuota tersedia</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwal as $item)
                            @php
                                $sisaKuota = max($item->kuota - $item->pendaftaran_aktif_count, 0);
                            @endphp
                            <tr data-table-row>
                                <td><strong>{{ $item->tanggal->format('d-m-Y') }}</strong></td>
                                <td>{{ substr($item->jam_mulai, 0, 5) }}-{{ substr($item->jam_selesai, 0, 5) }}</td>
                                <td>{{ $sisaKuota }} dari {{ $item->kuota }} tempat</td>
                                <td>
                                    @if ($sisaKuota > 0)
                                        <span class="badge">Tersedia</span>
                                    @else
                                        <span class="badge badge--muted">Penuh</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $jadwal->links() }}</div>
        @endif
    </section>
@endsection
