@props(['active'])
<nav class="tabs-nav mb-3">
    <a href="{{ route('admin.inventory.index') }}" class="{{ $active === 'parts' ? 'active' : '' }}">Suku Cadang</a>
    <a href="{{ route('admin.services.index') }}" class="{{ $active === 'services' ? 'active' : '' }}">Katalog Jasa</a>
</nav>