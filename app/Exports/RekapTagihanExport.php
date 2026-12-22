<?php

namespace App\Exports;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class RekapTagihanExport implements
    FromArray,
    WithColumnWidths,
    WithColumnFormatting,
    WithTitle,
    WithStrictNullComparison,
    WithEvents
{
    private int $barisHeader = 4;
    private int $jumlahData;

    public function __construct(
        private Collection $bills,
        private array $filters,
        private array $ringkasan
    ) {
        $this->jumlahData = $bills->count();
    }

    public function title(): string
    {
        return 'Rekap Tagihan';
    }

    public function array(): array
    {
        $periode = Carbon::parse($this->filters['dari'])->format('d/m/Y') . ' s.d. '
            . Carbon::parse($this->filters['sampai'])->format('d/m/Y');
        $dasar = $this->filters['dasar'] === 'tanggal_bayar' ? 'tanggal bayar' : 'jatuh tempo';

        $baris = [
            ['KosanKu - Laporan Tagihan'],
            ['Periode: ' . $periode . ' (berdasarkan ' . $dasar . ') | Status: ' . $this->filters['status'] . ' | Dicetak: ' . now()->format('d/m/Y H:i')],
            [''],
            ['No', 'Kode Penghuni', 'Nama Penghuni', 'Kamar', 'Nominal (Rp)', 'Jatuh Tempo', 'Status', 'Metode', 'Tanggal Bayar'],
        ];

        foreach ($this->bills as $i => $b) {
            $baris[] = [
                $i + 1,
                $b->tenant?->kode_penghuni ?? '-',
                $b->tenant?->nama ?? '-',
                $b->room?->kode_kamar ?? '-',
                (int) $b->nominal,
                $b->jatuh_tempo ? Carbon::parse($b->jatuh_tempo)->format('d/m/Y') : '-',
                strtoupper(str_replace('_', ' ', $b->status)),
                $b->metode_bayar ? ucfirst($b->metode_bayar) : '-',
                $b->tanggal_bayar ? Carbon::parse($b->tanggal_bayar)->format('d/m/Y') : '-',
            ];
        }

        if ($this->jumlahData === 0) {
            $baris[] = ['Tidak ada data tagihan pada periode ini.'];
        }

        $r = $this->ringkasan;
        $baris[] = [''];
        $baris[] = ['', '', '', 'Total tagihan (' . $r['jumlah'] . ')', (int) $r['total_nominal']];
        $baris[] = ['', '', '', 'Lunas', (int) $r['total_lunas']];
        $baris[] = ['', '', '', 'Menunggu verifikasi', (int) $r['total_menunggu']];
        $baris[] = ['', '', '', 'Belum bayar', (int) $r['total_belum']];

        return $baris;
    }

    public function columnWidths(): array
    {
        return ['A' => 6, 'B' => 16, 'C' => 28, 'D' => 22, 'E' => 16, 'F' => 14, 'G' => 22, 'H' => 12, 'I' => 14];
    }

    public function columnFormats(): array
    {
        return ['E' => '#,##0'];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $akhirData = $this->barisHeader + max($this->jumlahData, 1);
                $awalRingkasan = $akhirData + 2;
                $akhirRingkasan = $awalRingkasan + 3;

                // Judul
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('475569');

                // Header tabel
                $sheet->getStyle("A{$this->barisHeader}:I{$this->barisHeader}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension($this->barisHeader)->setRowHeight(22);

                // Border tabel utama
                $sheet->getStyle("A{$this->barisHeader}:I{$akhirData}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '64748B'],
                        ],
                    ],
                ]);

                // Border & bold ringkasan
                $sheet->getStyle("D{$awalRingkasan}:E{$akhirRingkasan}")->applyFromArray([
                    'font' => ['bold' => true],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '64748B'],
                        ],
                    ],
                ]);
            },
        ];
    }
}