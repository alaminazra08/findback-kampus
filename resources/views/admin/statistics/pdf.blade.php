<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Admin</title>
    <style>{!! file_get_contents(public_path('css/pages/admin/statistics/pdf.css')) !!}</style>
</head>

<body>
    <header class="header">
        <table class="letterhead"><tr>
            <td class="logo"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo-findback.png'))) }}" alt="FindBack Kampus"></td>
            <td><strong>{{ $settings['site_name'] }}</strong><br>{{ $settings['institution_name'] }}</td>
        </tr></table>
        <h1>Laporan &amp; Statistik</h1>
        <p class="muted">Periode: {{ $periodRange ?? $periodLabel }} &nbsp; | &nbsp; Dibuat {{ $generatedAt->locale('id')->translatedFormat('j M Y, H:i') }} WIB
            &nbsp; | &nbsp; {{ auth()->user()->name }}</p>
    </header>
    <table class="summary">
        <tr>
            <td><span>Total Laporan</span><strong>{{ $total }}</strong></td>
            <td><span>Barang Hilang</span><strong>{{ $lost }}</strong></td>
            <td><span>Barang Ditemukan</span><strong>{{ $found }}</strong></td>
        </tr>
        <tr>
            <td><span>Pengajuan Klaim</span><strong>{{ $claimTotal }}</strong></td>
            <td><span>Kandidat Pencocokan</span><strong>{{ $matchTotal }}</strong></td>
            <td><span>Barang Dikembalikan</span><strong>{{ $statuses['returned'] ?? 0 }}</strong></td>
        </tr>
    </table>
    <table class="recaps">
        <tr>
            <td>
                <h2>Status Klaim</h2>
                <table class="data">
                    <thead><tr><th>Status</th><th>Jumlah</th></tr></thead>
                    <tbody>
                        @foreach (\App\Support\WorkflowStatus::claims() as $key => $label)
                            <tr><td>{{ $label }}</td><td>{{ $claimStatuses[$key] ?? 0 }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td>
                <h2>Status Pencocokan</h2>
                <table class="data">
                    <thead><tr><th>Status</th><th>Jumlah</th></tr></thead>
                    <tbody>
                        @foreach (\App\Support\WorkflowStatus::matches() as $key => $label)
                            <tr><td>{{ $label }}</td><td>{{ $matchStatuses[$key] ?? 0 }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    @php
        $lostReports = $reports->where('type', 'lost');
        $foundReports = $reports->where('type', 'found');
    @endphp

    <h2>Daftar Laporan Barang Hilang ({{ $lostReports->count() }})</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 25%">Nama Barang</th>
                <th style="width: 25%">Nama Pelapor</th>
                <th style="width: 19%">Lokasi</th>
                <th style="width: 16%">Dilaporkan</th>
                <th style="width: 15%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lostReports as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->reporter_name ?: '—' }}</td>
                    <td>{{ $item->location ?: '—' }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($item->created_at)->locale('id')->translatedFormat('j M Y') }}</td>
                    <td>{{ \App\Support\WorkflowStatus::reports()[$item->status] ?? $item->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada laporan barang hilang pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Daftar Laporan Barang Ditemukan ({{ $foundReports->count() }})</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 25%">Nama Barang</th>
                <th style="width: 25%">Nama Pelapor</th>
                <th style="width: 19%">Lokasi</th>
                <th style="width: 16%">Dilaporkan</th>
                <th style="width: 15%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($foundReports as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->reporter_name ?: '—' }}</td>
                    <td>{{ $item->location ?: '—' }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($item->created_at)->locale('id')->translatedFormat('j M Y') }}</td>
                    <td>{{ \App\Support\WorkflowStatus::reports()[$item->status] ?? $item->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada laporan barang ditemukan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="note">Periode mengikuti tanggal pembuatan masing-masing laporan/klaim/kandidat. Dikembalikan dihitung
        dari status terkini laporan pada periode tersebut, bukan tanggal serah terima. Dokumen ini untuk administrasi
        internal.</p>
</body>

</html>
