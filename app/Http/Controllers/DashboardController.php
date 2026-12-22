<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Complaint;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'penghuni') {
            $tenant = $user->tenant()->with('room')->first();

            $tagihanTerdekat = [];
            $grafikStatus = [
                'label' => ['Lunas', 'Menunggu verifikasi', 'Belum bayar'],
                'jumlah' => [0, 0, 0],
            ];
            $tagihanAktif = 0;
            $keluhanAktif = 0;

            if ($tenant) {
                $counts = Bill::where('tenant_id', $tenant->id)
                    ->selectRaw("
                        SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END) AS lunas,
                        SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                        SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END) AS belum_bayar
                    ")
                    ->first();

                $lunas = (int) ($counts->lunas ?? 0);
                $menunggu = (int) ($counts->menunggu ?? 0);
                $belumBayar = (int) ($counts->belum_bayar ?? 0);

                $tagihanAktif = $menunggu + $belumBayar;
                $grafikStatus['jumlah'] = [$lunas, $menunggu, $belumBayar];

                $keluhanAktif = Complaint::where('tenant_id', $tenant->id)
                    ->where('status', '!=', 'selesai')
                    ->count();

                $tagihanTerdekat = Bill::where('tenant_id', $tenant->id)
                    ->with('room:id,kode_kamar')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get()
                    ->map(function ($b) use ($tenant) {
                        $jatuhTempo = $b->jatuh_tempo
                            ? Carbon::parse($b->jatuh_tempo)
                            : null;

                        return [
                            'id' => $b->id,
                            'kamar' => $b->room?->kode_kamar ?? ($tenant->room?->kode_kamar ?? '-'),
                            'periode' => $b->periode,
                            'nominal' => (int) $b->nominal,
                            'jatuh_tempo' => $jatuhTempo?->toDateString(),
                            'status' => $b->status,
                            'terlambat' => $b->status === 'belum_bayar' && $jatuhTempo?->lt(today()),
                        ];
                    });
            }

            return inertia('Dashboard', [
                'role' => 'penghuni',
                'profil' => $tenant,
                'statistik' => [
                    'tagihan_aktif' => $tagihanAktif,
                    'keluhan_aktif' => $keluhanAktif,
                ],
                'grafikStatus' => $grafikStatus,
                'tagihanTerdekat' => $tagihanTerdekat,
            ]);
        }

        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $label = [];
        $jumlah = [];

        for ($i = 5; $i >= 0; $i--) {
            $awal = today()->startOfMonth()->subMonths($i);
            $akhir = $awal->copy()->endOfMonth();

            $label[] = $namaBulan[$awal->month - 1] . ' ' . $awal->year;
            $jumlah[] = (int) Bill::where('status', 'lunas')
                ->whereBetween('tanggal_bayar', [$awal->toDateString(), $akhir->toDateString()])
                ->sum('nominal');
        }

        // Tabel ringkasan hunian per lantai
        $hunianLantai = Room::withCount('activeTenants')->orderBy('lantai')->get()
            ->groupBy('lantai')
            ->map(fn ($kamar, $lantai) => [
                'lantai' => (int) $lantai === 1 ? 'Lantai Bawah (A)' : 'Lantai Atas (B)',
                'jumlah_kamar' => $kamar->count(),
                'kapasitas' => (int) $kamar->sum('kapasitas'),
                'terisi' => (int) $kamar->sum('active_tenants_count'),
            ])
            ->values();

        // Tabel: 5 tagihan belum lunas dengan jatuh tempo paling dekat
        $tagihanTerdekat = Bill::with(['tenant:id,nama', 'room:id,kode_kamar'])
            ->where('status', '!=', 'lunas')
            ->orderBy('jatuh_tempo')->limit(5)->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'penghuni' => $b->tenant?->nama ?? '-',
                'kamar' => $b->room?->kode_kamar ?? '-',
                'periode' => $b->periode,
                'nominal' => (int) $b->nominal,
                'jatuh_tempo' => $b->jatuh_tempo?->toDateString(),
                'status' => $b->status,
                'terlambat' => $b->status === 'belum_bayar' && $b->jatuh_tempo?->lt(today()),
            ]);

        return inertia('Dashboard', [
            'role' => 'admin',
            'statistik' => [
                'jumlah_kamar' => Room::count(),
                'kapasitas_total' => (int) Room::sum('kapasitas'),
                'akun_penghuni' => Tenant::where('status_aktif', 'aktif')->count(),
                'belum_bayar' => Bill::whereIn('status', ['belum_bayar', 'menunggu_verifikasi'])->count(),
                'terlambat' => Bill::where('status', 'belum_bayar')->whereDate('jatuh_tempo', '<', today())->count(),
                'lunas' => Bill::where('status', 'lunas')->count(),
                'pemasukan_bulan_ini' => (int) Bill::where('status', 'lunas')
                    ->whereBetween('tanggal_bayar', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])
                    ->sum('nominal'),
                'keluhan_aktif' => Complaint::where('status', '!=', 'selesai')->count(),
                'keluhan_menunggu' => Complaint::where('status', 'menunggu')->count(),
            ],
            'grafik' => ['label' => $label, 'jumlah' => $jumlah],
            'grafikStatus' => [
                'label' => ['Lunas', 'Menunggu verifikasi', 'Belum bayar'],
                'jumlah' => [
                    Bill::where('status', 'lunas')->count(),
                    Bill::where('status', 'menunggu_verifikasi')->count(),
                    Bill::where('status', 'belum_bayar')->count(),
                ],
            ],
            'hunianLantai' => $hunianLantai,
            'tagihanTerdekat' => $tagihanTerdekat,
        ]);
    }
}