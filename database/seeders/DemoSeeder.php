<?php
 
namespace Database\Seeders;
 
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
 
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $kamar = [
            // kode, lantai, kapasitas, tarif, fasilitas
            ['A1', 1, 3, 600000, 'Kasur, lemari, kipas angin, kamar mandi dalam'],
            ['A2', 1, 3, 600000, 'Kasur, lemari, kipas angin'],
            ['B1', 2, 3, 700000, 'Kasur, lemari, AC, kamar mandi dalam'],
            ['B2', 2, 2, 700000, 'Kasur, lemari, AC'],
        ];
 
        foreach ($kamar as [$kode, $lantai, $kapasitas, $tarif, $fasilitas]) {
            Room::updateOrCreate(['kode_kamar' => $kode], [
                'lantai' => $lantai,
                'kapasitas' => $kapasitas,
                'tarif_bulanan' => $tarif,
                'fasilitas' => $fasilitas,
                'status' => 'tersedia',
            ]);
        }
 
        $penghuni = [
            // kode, nik (16 digit), nama, email, kode kamar
            ['PH-0001', '1305010101010001', 'Budi Santoso', 'penghuni1@kosanku.test', 'A1'],
            ['PH-0002', '1305010101010002', 'Siti Rahma', 'penghuni2@kosanku.test', 'A1'],
            ['PH-0003', '1305010101010003', 'Dewi Lestari', 'penghuni3@kosanku.test', 'B1'],
        ];
 
        foreach ($penghuni as [$kode, $nik, $nama, $email, $kodeKamar]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $nama,
                'password' => Hash::make('password123'),
                'role' => 'penghuni',
                'is_active' => true,
            ]);
 
            Tenant::updateOrCreate(['kode_penghuni' => $kode], [
                'user_id' => $user->id,
                'nik' => $nik,
                'nama' => $nama,
                'alamat' => 'Batusangkar',
                'no_hp' => '081234567890',
                'tgl_registrasi' => now()->subMonths(2)->toDateString(),
                'room_id' => Room::where('kode_kamar', $kodeKamar)->value('id'),
                'status_aktif' => 'aktif',
            ]);
        }
 
        Room::all()->each->syncStatus();
    }
}
