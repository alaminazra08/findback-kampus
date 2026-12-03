<article class="cu-item">
    <a class="cu-item-photo" href="{{ $detailUrl ?? route('user.items.show', $item) }}">
        @if ($item->photo_path)
            <img src="{{ asset('storage/' . $item->photo_path) }}" alt="{{ $item->title }}" loading="lazy">
        @else
            <span class="cu-placeholder">
                @include('user.components.icon', ['icon' => 'box'])
                <small>Foto belum tersedia</small>
            </span>
        @endif
        <span class="cu-badge {{ $item->type === 'found' ? 'green' : 'red' }}">
            {{ $item->type === 'found' ? 'Ditemukan' : 'Hilang' }}
        </span>
    </a>

    <div class="cu-item-copy">
        <h3>
            <a href="{{ $detailUrl ?? route('user.items.show', $item) }}">{{ $item->title }}</a>
        </h3>
        <p>
            @include('user.components.icon', ['icon' => 'pin'])
            <span>{{ $item->location ?: 'Lokasi tidak dicantumkan' }}</span>
        </p>
        <p>
            @include('user.components.icon', ['icon' => 'clock'])
            <span>{{ $item->event_date?->locale('id')->translatedFormat('j M Y') ?? 'Tanggal tidak tersedia' }}</span>
        </p>

        <a class="cu-card-link" href="{{ $detailUrl ?? route('user.items.show', $item) }}">
            <span class="cu-card-link-label">Lihat detail</span>
            <span class="cu-card-link-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" focusable="false">
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </span>
        </a>
    </div>
</article>
