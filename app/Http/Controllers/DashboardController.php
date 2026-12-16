<?php
 
namespace App\Http\Controllers;
 
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
 
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
 
        if ($user->role === 'penghuni') {
            $tenant = $user->tenant()->with('room')->first();
 
            return inertia('Dashboard', [
                'role' => 'penghuni',
                'profil' => $tenant,
                'statistik' => [
                    'tagihan_aktif' => $tenant
                        ? Bill::where('tenant_id', $tenant->id)->where('status', '!=', 'lunas')->count() : 0,
                    'keluhan_aktif' => $tenant
                        ? Complaint::where('tenant_id', $tenant->id)->where('status', '!=', 'selesai')->count() : 0,
                ],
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
 
        return inertia('Dashboard', [
            'role' => 'admin',
            'statistik' => [
                'jumlah_kamar' => Room::count(),
                'akun_penghuni' => Tenant::where('status_aktif', 'aktif')->count(),
                'belum_bayar' => Bill::whereIn('status', ['belum_bayar', 'menunggu_verifikasi'])->count(),
                'lunas' => Bill::where('status', 'lunas')->count(),
            ],
            'grafik' => ['label' => $label, 'jumlah' => $jumlah],
        ]);
    }
}
