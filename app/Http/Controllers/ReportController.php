<?php

namespace App\Http\Controllers;

use App\Exports\RekapTagihanExport;
use App\Models\Bill;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    // Halaman Laporan: filter, kartu total, dan pratinjau tabel
    public function index(Request $request)
    {
        [$filters, $query] = $this->buildQuery($request);

        $ringkasan = $this->hitungRingkasan(
            (clone $query)->setEagerLoads([])->get(['status', 'nominal', 'metode_bayar'])
        );

        return inertia('Reports/Index', [
            'bills' => $query->paginate(10)->withQueryString(),
            'filters' => $filters,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function pdf(Request $request)
    {
        [$filters, $query] = $this->buildQuery($request);
        $bills = $query->get();

        $pdf = Pdf::loadView('pdf.periode-rekap', [
            'bills' => $bills,
            'ringkasan' => $this->hitungRingkasan($bills),
            'filters' => $filters,
        ])->setPaper('A4', 'landscape');

        $namaFile = $this->namaFile($filters, 'pdf');

        return $request->boolean('download') ? $pdf->download($namaFile) : $pdf->stream($namaFile);
    }

    public function excel(Request $request)
    {
        [$filters, $query] = $this->buildQuery($request);
        $bills = $query->get();

        return Excel::download(
            new RekapTagihanExport($bills, $filters, $this->hitungRingkasan($bills)),
            $this->namaFile($filters, 'xlsx')
        );
    }

    // Satu-satunya tempat filter laporan dibuat
    private function buildQuery(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'dasar' => ['nullable', 'in:jatuh_tempo,tanggal_bayar'],
            'status' => ['nullable', 'in:semua,belum_bayar,menunggu_verifikasi,lunas'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $filters = [
            'dari' => Carbon::parse($data['dari'] ?? today()->startOfMonth())->toDateString(),
            'sampai' => Carbon::parse($data['sampai'] ?? today()->endOfMonth())->toDateString(),
            'dasar' => $data['dasar'] ?? 'jatuh_tempo', // nama kolom dibatasi oleh aturan "in"
            'status' => $data['status'] ?? 'semua',
            'q' => trim((string) ($data['q'] ?? '')),
        ];

        $query = Bill::with(['tenant', 'room'])
            ->whereBetween($filters['dasar'], [$filters['dari'], $filters['sampai']])
            ->when($filters['status'] !== 'semua', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['q'] !== '', function (Builder $q) use ($filters) {
                $q->whereHas('tenant', function (Builder $t) use ($filters) {
                    $t->where('nama', 'like', '%' . $filters['q'] . '%')
                        ->orWhere('kode_penghuni', 'like', '%' . $filters['q'] . '%')
                        ->orWhere('no_hp', 'like', '%' . $filters['q'] . '%');
                });
            })
            ->orderBy($filters['dasar'])
            ->orderBy('tenant_id');

        return [$filters, $query];
    }

    private function hitungRingkasan($bills): array
    {
        return [
            'jumlah' => $bills->count(),
            'total_nominal' => (int) $bills->sum('nominal'),
            'total_lunas' => (int) $bills->where('status', 'lunas')->sum('nominal'),
            'total_menunggu' => (int) $bills->where('status', 'menunggu_verifikasi')->sum('nominal'),
            'total_belum' => (int) $bills->where('status', 'belum_bayar')->sum('nominal'),
            'total_tunai' => (int) $bills->where('status', 'lunas')->where('metode_bayar', 'tunai')->sum('nominal'),
            'total_transfer' => (int) $bills->where('status', 'lunas')->where('metode_bayar', 'transfer')->sum('nominal'),
        ];
    }

    private function namaFile(array $filters, string $ekstensi): string
    {
        return 'laporan-tagihan-' . $filters['dari'] . '_sd_' . $filters['sampai'] . '.' . $ekstensi;
    }
}
