<?php
 
namespace App\Http\Controllers;
 
use App\Models\Bill;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
 
class BillController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'semua');
 
        $query = Bill::with(['tenant', 'room'])
            ->orderByDesc('tahun')->orderByDesc('bulan')->orderBy('tenant_id');
 
        if ($user->role === 'penghuni') {
            $query->where('tenant_id', $user->tenant?->id ?? 0); // hanya tagihan milik sendiri
        }
 
        if (in_array($status, ['belum_bayar', 'menunggu_verifikasi', 'lunas'], true)) {
            $query->where('status', $status);
        }
 
        return inertia('Bills/Index', [
            'bills' => $query->paginate(10)->withQueryString(),
            'filterStatus' => $status,
            'bulanDefault' => now()->month,
            'tahunDefault' => now()->year,
        ]);
    }
 
    // Admin: halaman terpisah untuk buat tagihan periode
    public function create()
    {
        $activeTenantsCount = Tenant::where('status_aktif', 'aktif')
            ->whereNotNull('room_id')
            ->count();
 
        return inertia('Bills/Create', [
            'bulanDefault' => now()->month,
            'tahunDefault' => now()->year,
            'activeTenantsCount' => $activeTenantsCount,
        ]);
    }
 
    // Admin: buat tagihan satu periode untuk semua penghuni aktif
    public function generate(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2024', 'max:2100'],
        ]);
 
        $tenants = Tenant::with('room')
            ->where('status_aktif', 'aktif')
            ->whereNotNull('room_id')
            ->get();
 
        if ($tenants->isEmpty()) {
            return back()->with('error', 'Tidak ada penghuni aktif yang memiliki kamar.');
        }
 
        $jatuhTempo = Carbon::create($data['tahun'], $data['bulan'], 10)->toDateString();
        $dibuat = 0;
 
        DB::transaction(function () use ($tenants, $data, $jatuhTempo, &$dibuat) {
            foreach ($tenants as $tenant) {
                $bill = Bill::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'bulan' => $data['bulan'], 'tahun' => $data['tahun']],
                    [
                        'room_id' => $tenant->room_id,
                        'nominal' => $tenant->room->tarif_bulanan,
                        'jatuh_tempo' => $jatuhTempo,
                        'status' => 'belum_bayar',
                    ]
                );
 
                if ($bill->wasRecentlyCreated) {
                    $dibuat++;
                }
            }
        });
 
        $dilewati = $tenants->count() - $dibuat;
 
        return redirect()
            ->route('bills.periode', ['bulan' => $data['bulan'], 'tahun' => $data['tahun']])
            ->with(
                $dibuat > 0 ? 'success' : 'error',
                $dibuat . ' tagihan dibuat, ' . $dilewati . ' dilewati karena periode tersebut sudah ada.'
            );
    }
 
    // Admin: lihat tagihan berdasarkan bulan dan tahun
    public function periode(Request $request)
    {
        [$filters, $query] = $this->buildPeriodeQuery($request);
 
        return inertia('Bills/Periode', [
            'bills' => $query->paginate(10)->withQueryString(),
            'filters' => $filters,
        ]);
    }
 
    // Admin: daftar tagihan lunas (untuk menu Pembayaran Lunas)
    public function lunasIndex(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
 
        $bills = Bill::with(['tenant', 'room'])
            ->where('status', 'lunas')
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('tenant', function ($t) use ($search) {
                    $t->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('kode_penghuni', 'like', '%' . $search . '%');
                });
            })
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
 
        return inertia('Bills/Paid', [
            'bills' => $bills,
            'filters' => ['q' => $search],
        ]);
    }
 
    // Admin atau pemilik tagihan: unduh/lihat PDF tagihan & bukti pembayaran
    public function pdf(Request $request, Bill $bill)
    {
        $user = $request->user();
        if ($user->role === 'penghuni') {
            abort_unless($user->tenant && $bill->tenant_id === $user->tenant->id, 403);
        }
 
        $bill->load(['tenant', 'room']);
 
        $namaFile = sprintf('tagihan-%s-%02d-%d.pdf', $bill->id, $bill->bulan, $bill->tahun);
 
        $pdf = Pdf::loadView('pdf.bill', [
            'bill' => $bill,
        ])->setPaper('A4', 'portrait');
 
        if ($request->boolean('download')) {
            return $pdf->download($namaFile);
        }
 
        return $pdf->stream($namaFile);
    }
 
    // Admin: export PDF rekap bulanan tagihan
    public function periodePdf(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
 
        [$filters, $query] = $this->buildPeriodeQuery($request);
        $bills = $query->get();
 
        $ringkasan = [
            'jumlah' => $bills->count(),
            'total_nominal' => $bills->sum('nominal'),
            'total_lunas' => $bills->where('status', 'lunas')->sum('nominal'),
            'total_menunggu' => $bills->where('status', 'menunggu_verifikasi')->sum('nominal'),
            'total_belum' => $bills->where('status', 'belum_bayar')->sum('nominal'),
            'total_tunai' => $bills->where('status', 'lunas')->where('metode_bayar', 'tunai')->sum('nominal'),
            'total_transfer' => $bills->where('status', 'lunas')->where('metode_bayar', 'transfer')->sum('nominal'),
        ];
 
        $namaFile = sprintf('rekap-tagihan-%02d-%d.pdf', $filters['bulan'], $filters['tahun']);
 
        $pdf = Pdf::loadView('pdf.periode-rekap', [
            'bills' => $bills,
            'ringkasan' => $ringkasan,
            'filters' => $filters,
        ])->setPaper('A4', 'landscape');
 
        if ($request->boolean('download')) {
            return $pdf->download($namaFile);
        }
 
        return $pdf->stream($namaFile);
    }
 
    // Penghuni: unggah bukti transfer
    public function uploadBukti(Request $request, Bill $bill)
    {
        $tenantId = $request->user()->tenant?->id;
        abort_unless($tenantId && $bill->tenant_id === $tenantId, 403);
 
        if ($bill->status === 'lunas') {
            return back()->with('error', 'Tagihan sudah lunas.');
        }
 
        $request->validate([
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
 
        if ($bill->bukti_bayar) {
            Storage::disk('public')->delete($bill->bukti_bayar); // ganti bukti lama
        }
 
        $bill->update([
            'bukti_bayar' => $request->file('bukti_bayar')->store('payments', 'public'),
            'metode_bayar' => 'transfer',
            'status' => 'menunggu_verifikasi',
            'catatan_admin' => null,
        ]);
 
        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
    }
 
    // Admin: tandai lunas (transfer terverifikasi atau tunai tanpa bukti)
    public function tandaiLunas(Bill $bill)
    {
        $galat = DB::transaction(function () use ($bill) {
            $b = Bill::lockForUpdate()->find($bill->id);
 
            if ($b->status === 'lunas') {
                return 'Tagihan sudah lunas sebelumnya.';
            }
 
            $b->update([
                'status' => 'lunas',
                'tanggal_bayar' => today()->toDateString(),
                'metode_bayar' => $b->bukti_bayar ? 'transfer' : 'tunai',
                'catatan_admin' => null,
            ]);
 
            return null;
        });
 
        return $galat
            ? back()->with('error', $galat)
            : back()->with('success', 'Tagihan berhasil ditandai lunas.');
    }
 
    // Admin: tolak bukti transfer disertai catatan
    public function tolak(Request $request, Bill $bill)
    {
        $data = $request->validate(['catatan_admin' => ['required', 'string', 'max:255']]);
 
        $galat = DB::transaction(function () use ($bill, $data) {
            $b = Bill::lockForUpdate()->find($bill->id);
 
            if ($b->status !== 'menunggu_verifikasi') {
                return 'Hanya tagihan berstatus menunggu verifikasi yang dapat ditolak.';
            }
 
            if ($b->bukti_bayar) {
                Storage::disk('public')->delete($b->bukti_bayar);
            }
 
            $b->update([
                'status' => 'belum_bayar',
                'bukti_bayar' => null,
                'metode_bayar' => null,
                'catatan_admin' => $data['catatan_admin'],
            ]);
 
            return null;
        });
 
        return $galat
            ? back()->with('error', $galat)
            : back()->with('success', 'Bukti ditolak. Penghuni dapat mengunggah ulang.');
    }
 
    public function destroy(Bill $bill)
    {
        if ($bill->status !== 'belum_bayar') {
            return back()->with('error', 'Hanya tagihan berstatus belum bayar yang dapat dihapus.');
        }
 
        if ($bill->bukti_bayar) {
            Storage::disk('public')->delete($bill->bukti_bayar);
        }
 
        $bill->delete();
 
        return back()->with('success', 'Tagihan dihapus.');
    }
 
    /**
     * @return array{0: array{bulan: int, tahun: int, status: string, q: string}, 1: Builder}
     */
    private function buildPeriodeQuery(Request $request): array
    {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'status' => ['nullable', 'in:semua,belum_bayar,menunggu_verifikasi,lunas'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
 
        $status = $data['status'] ?? 'semua';
        $search = trim((string) ($data['q'] ?? ''));
 
        $filters = [
            'bulan' => (int) $data['bulan'],
            'tahun' => (int) $data['tahun'],
            'status' => $status,
            'q' => $search,
        ];
 
        $query = Bill::with(['tenant', 'room'])
            ->where('bulan', $filters['bulan'])
            ->where('tahun', $filters['tahun'])
            ->when($status !== 'semua', fn (Builder $q) => $q->where('status', $status))
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->whereHas('tenant', function (Builder $t) use ($search) {
                    $t->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('kode_penghuni', 'like', '%' . $search . '%')
                        ->orWhere('no_hp', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('tenant_id');
 
        return [$filters, $query];
    }
}
