@php
    $isAdmin = auth()->user()->role === 'admin';
    $dashboardRoute = $isAdmin ? 'admin.dashboard' : 'peserta.dashboard';
    $panelName = $isAdmin ? 'Panel Admin' : 'Portal Peserta';
@endphp

<aside class="app-sidebar" id="app-sidebar" data-app-sidebar aria-label="Navigasi {{ $panelName }}">
    <a class="sidebar-brand" href="{{ route($dashboardRoute) }}">
        <img src="{{ asset('images/vaksinsehat-logo.jpg') }}" alt="" width="42" height="42">
        <span class="sidebar-brand__text">
            <strong>VaksinSehat</strong>
            <small>{{ $panelName }}</small>
        </span>
    </a>

    <nav class="sidebar-navigation" aria-label="Menu utama">
        <span class="sidebar-section-label">Ringkasan</span>
        <a
            class="sidebar-link {{ request()->routeIs($dashboardRoute) ? 'is-active' : '' }}"
            href="{{ route($dashboardRoute) }}"
            @if (request()->routeIs($dashboardRoute)) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
            <span>Dashboard</span>
        </a>

        @if ($isAdmin)
            <span class="sidebar-section-label">Verifikasi dan layanan</span>
            <a
                class="sidebar-link {{ request()->routeIs('admin.verifikasi-akun.*') ? 'is-active' : '' }}"
                href="{{ route('admin.verifikasi-akun.index') }}"
                @if (request()->routeIs('admin.verifikasi-akun.*')) aria-current="page" @endif
                @if ($sidebarNotifications['accounts'] > 0) aria-label="Akun peserta, {{ $sidebarNotifications['accounts'] }} menunggu verifikasi" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.25"/><path d="M3.5 19v-1.2A4.8 4.8 0 0 1 8.3 13h1.4a4.8 4.8 0 0 1 4.8 4.8V19M16 5.2a3.3 3.3 0 0 1 0 6.4M17 13.3a4.7 4.7 0 0 1 3.5 4.5V19"/></svg>
                <span>Akun peserta</span>
                @if ($sidebarNotifications['accounts'] > 0)
                    <span class="sidebar-notification" aria-hidden="true">{{ $sidebarNotifications['accounts'] }}</span>
                @endif
            </a>
            <a
                class="sidebar-link {{ request()->routeIs('admin.jadwal.*') ? 'is-active' : '' }}"
                href="{{ route('admin.jadwal.index') }}"
                @if (request()->routeIs('admin.jadwal.*')) aria-current="page" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17M8 14h3M8 17h6"/></svg>
                <span>Jadwal vaksinasi</span>
            </a>
            <a
                class="sidebar-link {{ request()->routeIs('admin.pendaftaran.*') ? 'is-active' : '' }}"
                href="{{ route('admin.pendaftaran.index') }}"
                @if (request()->routeIs('admin.pendaftaran.*')) aria-current="page" @endif
                @if ($sidebarNotifications['registrations'] > 0) aria-label="Pendaftaran, {{ $sidebarNotifications['registrations'] }} menunggu verifikasi" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4.5h8M9 3.5h6a1 1 0 0 1 1 1v2H8v-2a1 1 0 0 1 1-1Z"/><rect x="5" y="5.5" width="14" height="15" rx="2"/><path d="m8.5 13 2 2 5-5"/></svg>
                <span>Pendaftaran</span>
                @if ($sidebarNotifications['registrations'] > 0)
                    <span class="sidebar-notification" aria-hidden="true">{{ $sidebarNotifications['registrations'] }}</span>
                @endif
            </a>
            <a
                class="sidebar-link {{ request()->routeIs('admin.pembayaran.*') ? 'is-active' : '' }}"
                href="{{ route('admin.pembayaran.index') }}"
                @if (request()->routeIs('admin.pembayaran.*')) aria-current="page" @endif
                @if ($sidebarNotifications['payments'] > 0) aria-label="Pembayaran, {{ $sidebarNotifications['payments'] }} menunggu verifikasi" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9.5h18M7 14.5h4"/></svg>
                <span>Pembayaran</span>
                @if ($sidebarNotifications['payments'] > 0)
                    <span class="sidebar-notification" aria-hidden="true">{{ $sidebarNotifications['payments'] }}</span>
                @endif
            </a>

            <span class="sidebar-section-label">Informasi</span>
            <a
                class="sidebar-link {{ request()->routeIs('admin.pengumuman.*') ? 'is-active' : '' }}"
                href="{{ route('admin.pengumuman.index') }}"
                @if (request()->routeIs('admin.pengumuman.*')) aria-current="page" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13V9a1 1 0 0 1 1-1h4l8-4v16l-8-4H5a1 1 0 0 1-1-1v-2ZM9 16l1.5 4h3L12 16M20 9a4 4 0 0 1 0 4"/></svg>
                <span>Pengumuman</span>
            </a>
        @else
            <span class="sidebar-section-label">Layanan</span>
            <a
                class="sidebar-link {{ request()->routeIs('peserta.jadwal.*') ? 'is-active' : '' }}"
                href="{{ route('peserta.jadwal.index') }}"
                @if (request()->routeIs('peserta.jadwal.*')) aria-current="page" @endif
                @if ($sidebarNotifications['registrations'] > 0) aria-label="Jadwal vaksinasi, {{ $sidebarNotifications['registrations'] }} menunggu persetujuan" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17M8 14h3M8 17h6"/></svg>
                <span>Jadwal vaksinasi</span>
                @if ($sidebarNotifications['registrations'] > 0)
                    <span class="sidebar-notification" aria-hidden="true">{{ $sidebarNotifications['registrations'] }}</span>
                @endif
            </a>
            <a
                class="sidebar-link {{ request()->routeIs('peserta.pembayaran.*') ? 'is-active' : '' }}"
                href="{{ route('peserta.pembayaran.index') }}"
                @if (request()->routeIs('peserta.pembayaran.*')) aria-current="page" @endif
                @if ($sidebarNotifications['payments'] > 0) aria-label="Pembayaran, {{ $sidebarNotifications['payments'] }} menunggu verifikasi" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9.5h18M7 14.5h4"/></svg>
                <span>Pembayaran</span>
                @if ($sidebarNotifications['payments'] > 0)
                    <span class="sidebar-notification" aria-hidden="true">{{ $sidebarNotifications['payments'] }}</span>
                @endif
            </a>

            <span class="sidebar-section-label">Informasi</span>
            <a
                class="sidebar-link {{ request()->routeIs('peserta.pengumuman.*') ? 'is-active' : '' }}"
                href="{{ route('peserta.pengumuman.index') }}"
                @if (request()->routeIs('peserta.pengumuman.*')) aria-current="page" @endif
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13V9a1 1 0 0 1 1-1h4l8-4v16l-8-4H5a1 1 0 0 1-1-1v-2ZM9 16l1.5 4h3L12 16M20 9a4 4 0 0 1 0 4"/></svg>
                <span>Pengumuman</span>
            </a>
        @endif
    </nav>

    <div class="sidebar-bottom">
        <a class="sidebar-link sidebar-public-link" href="{{ route('jadwal.publik') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M3.8 12h16.4M12 3.5c2.2 2.3 3.3 5.1 3.3 8.5s-1.1 6.2-3.3 8.5c-2.2-2.3-3.3-5.1-3.3-8.5s1.1-6.2 3.3-8.5Z"/></svg>
            <span>Lihat jadwal publik</span>
        </a>

        <div class="sidebar-account">
            <span class="sidebar-account__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="sidebar-account__identity">
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ $isAdmin ? 'Administrator' : 'Peserta terverifikasi' }}</small>
            </span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="sidebar-logout" type="submit" aria-label="Keluar dari akun">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H10M14 8l4 4-4 4M8 12h10"/></svg>
                </button>
            </form>
        </div>
    </div>
</aside>
