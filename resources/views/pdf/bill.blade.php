<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 28px; }
        .kop { border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 18px; }
        .judul { font-size: 18px; font-weight: bold; color: #0f766e; }
        .meta td { padding: 4px 8px 4px 0; vertical-align: middle; }
        .tabel { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .tabel th, .tabel td { border: 1px solid #d1d5db; padding: 9px; text-align: left; }
        .tabel th { background: #f3f4f6; }
        .kanan { text-align: right; }
        .badge { padding: 2px 7px; font-size: 10px; font-weight: bold; background: #dcfce7; color: #166534; }
        .ttd { margin-top: 32px; text-align: right; font-size: 11px; }
    </style>
</head>
<body>
    <div class="kop">
        <img src="{{ public_path('images/KosanKu-logo-latar-terang.png') }}" alt="KosanKu" style="height: 48px;">
        <div>Bukti Pembayaran / Tagihan Kos (#{{ $bill->id }})</div>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Penghuni:</strong> {{ $bill->tenant->nama ?? '-' }} ({{ $bill->tenant->kode_penghuni ?? '-' }})</td>
            <td><strong>Kamar:</strong> {{ $bill->room->kode_kamar ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>No. HP:</strong> {{ $bill->tenant->no_hp ?? '-' }}</td>
            <td><strong>Status:</strong> <span class="badge">{{ strtoupper(str_replace('_', ' ', $bill->status)) }}</span></td>
        </tr>
        <tr>
            <td><strong>Jatuh Tempo:</strong> {{ $bill->jatuh_tempo ? \Illuminate\Support\Carbon::parse($bill->jatuh_tempo)->format('d/m/Y') : '-' }}</td>
            <td><strong>Tanggal Bayar:</strong> {{ $bill->tanggal_bayar ? \Illuminate\Support\Carbon::parse($bill->tanggal_bayar)->format('d/m/Y') : '-' }}</td>
        </tr>
    </table>

    <table class="tabel">
        <thead>
            <tr>
                <th>Periode</th>
                <th>Keterangan</th>
                <th>Metode</th>
                <th class="kanan">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ sprintf('%02d/%d', $bill->bulan, $bill->tahun) }}</td>
                <td>Sewa Kamar Bulanan</td>
                <td>{{ $bill->metode_bayar ? ucfirst($bill->metode_bayar) : '-' }}</td>
                <td class="kanan">Rp {{ number_format($bill->nominal ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="ttd">
        Dicetak {{ now()->format('d/m/Y H:i') }}<br><br><br>
        ( Pengelola KosanKu )
    </div>
</body>
</html>
