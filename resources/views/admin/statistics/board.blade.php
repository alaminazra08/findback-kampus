<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Papan Informasi FindBack</title>
    <style>{!! file_get_contents(public_path('css/pages/admin/statistics/board.css')) !!}</style>
</head>
<body>
    @php($logo = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/logo-findback.png'))))
    @foreach ($pages as $page)
        @php($items = $page['items'])
        <section class="slide {{ $loop->last ? 'last' : '' }}">
            <header class="header">
                <table class="brand"><tr>
                    <td class="logo"><img src="{{ $logo }}" alt="FindBack Kampus"></td>
                    <td><strong>FindBack Kampus</strong><br>{{ $settings['site_name'] }}</td>
                </tr></table>
                <h1>Barang Hilang &amp; Ditemukan</h1>
                <table class="summary" role="presentation">
                    <tr>
                        <td class="summary-date">Terakhir diperbarui: {{ $generatedAt->locale('id')->translatedFormat('j M Y, H:i') }} WIB</td>
                        <td class="summary-total">{{ $total }} laporan aktif</td>
                    </tr>
                </table>
            </header>

            @if ($items->isNotEmpty())
                <table class="cards cols-3 count-{{ $items->count() }}" role="presentation">
                    @foreach ($items->chunk(3) as $row)
                        <tr>
                            @foreach ($row as $item)
                                <td class="card">
                                    <table class="card-topline" role="presentation"><tr>
                                        <td><span class="badge {{ $item->type === 'found' ? 'found' : '' }}">{{ $item->type === 'found' ? 'DITEMUKAN' : 'HILANG' }}</span></td>
                                        <td class="card-date">{{ $item->event_date ? \Illuminate\Support\Carbon::parse($item->event_date)->locale('id')->translatedFormat('j M Y') : 'Tanggal tidak dicantumkan' }}</td>
                                    </tr></table>
                                    <h2>{{ mb_strimwidth($item->title, 0, 42, '…') }}</h2>
                                    <div class="card-image {{ $item->board_photo ? '' : 'placeholder' }}">
                                        @if ($item->board_photo)
                                            <img src="{{ $item->board_photo }}" alt="Foto {{ $item->title }}">
                                        @else
                                            <span>Foto belum tersedia</span>
                                        @endif
                                    </div>
                                    <div class="meta-block">
                                        <strong>Lokasi</strong>
                                        <span>{{ mb_strimwidth($item->location ?: 'Belum dicantumkan', 0, 48, '…') }}</span>
                                    </div>
                                    @if (filled($item->description))
                                        <div class="description">
                                            <strong>Keterangan</strong>
                                            <p>{{ mb_strimwidth(trim(strip_tags($item->description)), 0, 105, '…') }}</p>
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                            @for ($empty = $row->count(); $empty < 3; $empty++)
                                <td class="empty-cell"></td>
                            @endfor
                        </tr>
                    @endforeach
                </table>
            @else
                <div class="empty">Belum ada laporan aktif pada periode ini.</div>
            @endif

            <footer class="footer">
                <strong>Jika mengenali barang ini, segera hubungi petugas fakultas.</strong>
                <span>{{ $loop->iteration }} / {{ $loop->count }}</span>
            </footer>
        </section>
    @endforeach
</body>
</html>
