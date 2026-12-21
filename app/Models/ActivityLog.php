<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const JENIS = [
        'penghuni_masuk' => 'Daftar / masuk',
        'penghuni_pindah' => 'Pindah kamar',
        'penghuni_checkout' => 'Check-out',
        'penghuni_checkin' => 'Check-in lagi',
        'penghuni_diubah' => 'Data penghuni diubah',
        'penghuni_dihapus' => 'Data penghuni dihapus',
        'tagihan_dibuat' => 'Tagihan dibuat',
        'tagihan_dihapus' => 'Tagihan dihapus',
        'bukti_diunggah' => 'Bukti bayar diunggah',
        'bayar_diterima' => 'Pembayaran diterima',
        'bayar_ditolak' => 'Pembayaran ditolak',
        'keluhan_dibuat' => 'Keluhan dibuat',
        'keluhan_diubah' => 'Keluhan diubah',
        'keluhan_disetujui' => 'Keluhan disetujui / diproses',
        'keluhan_selesai' => 'Keluhan selesai',
        'keluhan_ditanggapi' => 'Keluhan ditanggapi',
        'keluhan_dihapus' => 'Keluhan dihapus',
        'kamar' => 'Data kamar',
        'akun' => 'Akun pengguna',
    ];

    protected $fillable = [
        'tenant_id', 'room_id', 'nama_penghuni', 'kode_kamar', 'pelaku', 'jenis', 'keterangan',
    ];

    public static function catat(string $jenis, string $keterangan, ?Tenant $tenant = null, ?Room $room = null): void
    {
        static::create([
            'jenis' => $jenis,
            'keterangan' => $keterangan,
            'tenant_id' => $tenant?->id,
            'nama_penghuni' => $tenant?->nama,
            'room_id' => $room?->id,
            'kode_kamar' => $room?->kode_kamar,
            'pelaku' => auth()->user()?->name ?? 'Sistem',
        ]);
    }
}
