<form class="admin-person-search" action="{{ $action }}" method="GET" role="search">
    <div class="field admin-person-search__field">
        <label for="admin-person-search">Cari peserta</label>
        <input
            id="admin-person-search"
            name="search"
            type="search"
            value="{{ request('search') }}"
            maxlength="100"
            placeholder="Nama, email, NIK, atau nomor telepon"
        >
    </div>
    <div class="field admin-person-search__status">
        <label for="admin-person-status">Status</label>
        <select id="admin-person-status" name="status">
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="admin-person-search__actions">
        <button class="button button--small" type="submit">Terapkan</button>
        <a class="button button--outline button--small" href="{{ $action }}">Reset</a>
    </div>
</form>
