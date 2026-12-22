<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const JENIS = [
        'penghuni_masuk'     => 'Daftar / masuk',
        'penghuni_pindah'    => 'Pindah kamar',
        'penghuni_checkout'  => 'Check-out',
        'penghuni_checkin'   => 'Check-in',
        'penghuni_diubah'    => 'Data penghuni diubah',
        'penghuni_dihapus'   => 'Data penghuni dihapus',
        'tagihan_dibuat'     => 'Tagihan dibuat',
        'tagihan_dihapus'    => 'Tagihan dihapus',
        'bukti_diunggah'     => 'Bukti bayar diunggah',
        'bayar_diterima'     => 'Pembayaran diterima',
        'bayar_ditolak'      => 'Pembayaran ditolak',
        'keluhan_dibuat'     => 'Keluhan dibuat',
        'keluhan_diubah'     => 'Keluhan diubah',
        'keluhan_disetujui'  => 'Keluhan disetujui / diproses',
        'keluhan_selesai'    => 'Keluhan selesai',
        'keluhan_ditanggapi' => 'Keluhan ditanggapi',
        'keluhan_dihapus'    => 'Keluhan dihapus',
        'kamar'              => 'Data kamar',
        'akun'               => 'Akun pengguna',
    ];

    public const KATEGORI_JENIS = [
        'Pembayaran' => [
            'tagihan_dibuat',
            'tagihan_dihapus',
            'bukti_diunggah',
            'bayar_diterima',
            'bayar_ditolak',
        ],
        'Keluhan' => [
            'keluhan_dibuat',
            'keluhan_diubah',
            'keluhan_disetujui',
            'keluhan_selesai',
            'keluhan_ditanggapi',
            'keluhan_dihapus',
        ],
        'Penghuni' => [
            'penghuni_masuk',
            'penghuni_pindah',
            'penghuni_checkout',
            'penghuni_checkin',
            'penghuni_diubah',
            'penghuni_dihapus',
            'kamar',
            'akun',
        ],
    ];

    protected $fillable = [
        'tenant_id',
        'room_id',
        'nama_penghuni',
        'kode_kamar',
        'pelaku',
        'jenis',
        'keterangan',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function kategori(): string
    {
        foreach (self::KATEGORI_JENIS as $kategori => $daftarJenis) {
            if (in_array($this->jenis, $daftarJenis, true)) {
                return $kategori;
            }
        }

        return 'Penghuni';
    }

    public function tone(): string
    {
        return match ($this->jenis) {
            'bayar_ditolak', 'penghuni_dihapus', 'tagihan_dihapus', 'keluhan_dihapus' => 'danger',
            'bayar_diterima', 'keluhan_selesai' => 'success',
            'bukti_diunggah', 'keluhan_disetujui', 'penghuni_pindah', 'penghuni_checkin' => 'warning',
            default => 'info',
        };
    }

    public static function catat(
        string $jenis,
        string $keterangan,
        ?Tenant $tenant = null,
        ?Room $room = null,
        ?string $pelaku = null
    ): void {
        $authUser = auth()->user();
        $resolvedTenant = $tenant ?? ($authUser?->role === 'penghuni' ? $authUser->tenant : null);
        $resolvedRoom = $room ?? $resolvedTenant?->room;

        static::create([
            'jenis'         => $jenis,
            'keterangan'    => $keterangan,
            'tenant_id'     => $resolvedTenant?->id,
            'nama_penghuni' => $resolvedTenant?->nama,
            'room_id'       => $resolvedRoom?->id,
            'kode_kamar'    => $resolvedRoom?->kode_kamar,
            'pelaku'        => $pelaku ?? $authUser?->name ?? 'Sistem',
        ]);
    }
}