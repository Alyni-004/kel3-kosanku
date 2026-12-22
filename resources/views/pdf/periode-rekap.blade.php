<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; margin: 22px; }
        .kop { border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 14px; }
        .judul { font-size: 17px; font-weight: bold; color: #0f766e; }
        .sub { font-size: 10px; color: #4b5563; }
        .ringkasan { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .ringkasan td { border: 1px solid #d1d5db; padding: 7px 9px; background: #f9fafb; }
        .tabel { width: 100%; border-collapse: collapse; }
        .tabel th, .tabel td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        .tabel th { background: #f3f4f6; }
        .kanan { text-align: right; }
        .tengah { text-align: center; }
        .ttd { margin-top: 22px; text-align: right; font-size: 10px; }
    </style>
</head>
<body>
    @php
        $periodeLabel = \Illuminate\Support\Carbon::parse($filters['dari'])->format('d/m/Y')
            . ' s.d. ' . \Illuminate\Support\Carbon::parse($filters['sampai'])->format('d/m/Y');
        $dasarLabel = $filters['dasar'] === 'tanggal_bayar' ? 'berdasarkan tanggal bayar' : 'berdasarkan jatuh tempo';
    @endphp

    <div class="kop">
        <img src="{{ public_path('images/KosanKu-logo-latar-terang.png') }}" alt="KosanKu" style="height: 40px;">
        <div class="judul">Laporan Tagihan</div>
        <div class="sub">
            Periode: {{ $periodeLabel }} ({{ $dasarLabel }})
            | Filter Status: {{ $filters['status'] }}
            @if ($filters['q'] !== '') | Pencarian: "{{ $filters['q'] }}" @endif
        </div>
    </div>

    <table class="ringkasan">
        <tr>
            <td><strong>Total Tagihan ({{ $ringkasan['jumlah'] }}):</strong><br>Rp {{ number_format($ringkasan['total_nominal'], 0, ',', '.') }}</td>
            <td><strong>Lunas:</strong><br>Rp {{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</td>
            <td><strong>Menunggu Verifikasi:</strong><br>Rp {{ number_format($ringkasan['total_menunggu'], 0, ',', '.') }}</td>
            <td><strong>Belum Bayar:</strong><br>Rp {{ number_format($ringkasan['total_belum'], 0, ',', '.') }}</td>
            <td><strong>Tunai / Transfer:</strong><br>Rp {{ number_format($ringkasan['total_tunai'], 0, ',', '.') }} / Rp {{ number_format($ringkasan['total_transfer'], 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="tabel">
        <thead>
            <tr>
                <th class="tengah" style="width: 36px;">No</th>
                <th>Penghuni</th>
                <th>Kamar</th>
                <th class="kanan">Nominal</th>
                <th>Jatuh Tempo</th>
                <th>Status</th>
                <th>Metode</th>
                <th>Tgl Bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bills as $i => $b)
                <tr>
                    <td class="tengah">{{ $i + 1 }}</td>
                    <td>{{ $b->tenant?->kode_penghuni ? $b->tenant->kode_penghuni . ' - ' : '' }}{{ $b->tenant?->nama ?? '-' }}</td>
                    <td>{{ $b->room?->kode_kamar ?? '-' }}</td>
                    <td class="kanan">Rp {{ number_format($b->nominal ?? 0, 0, ',', '.') }}</td>
                    <td>{{ $b->jatuh_tempo ? \Illuminate\Support\Carbon::parse($b->jatuh_tempo)->format('d/m/Y') : '-' }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $b->status)) }}</td>
                    <td>{{ $b->metode_bayar ? ucfirst($b->metode_bayar) : '-' }}</td>
                    <td>{{ $b->tanggal_bayar ? \Illuminate\Support\Carbon::parse($b->tanggal_bayar)->format('d/m/Y') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="tengah">Tidak ada data tagihan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd">
        Dicetak {{ now()->format('d/m/Y H:i') }}<br><br><br>
        ( Pemilik / Pengelola KosanKu )
    </div>
</body>
</html>
