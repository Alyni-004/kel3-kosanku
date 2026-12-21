<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    protected $fillable = [
        'tenant_id', 'room_id', 'judul', 'deskripsi', 'foto', 'tanggapan_admin', 'status',
    ];

    // Pencatatan riwayat otomatis
    protected static function booted(): void
    {
        $catat = fn (Complaint $c, string $jenis, string $ket) => ActivityLog::catat($jenis, $ket, $c->tenant, $c->room);

        static::created(fn (Complaint $c) => $catat($c, 'keluhan_dibuat', 'Mengirim keluhan: ' . $c->judul));

        static::updated(function (Complaint $c) use ($catat) {
            $tanggapan = $c->tanggapan_admin ? ' Tanggapan: ' . $c->tanggapan_admin : '';

            if ($c->wasChanged('status')) {
                $jenis = match ($c->status) {
                    'diproses' => 'keluhan_disetujui',
                    'selesai' => 'keluhan_selesai',
                    default => 'keluhan_ditanggapi',
                };
                $catat($c, $jenis, 'Keluhan "' . $c->judul . '" berstatus ' . $c->status . '.' . $tanggapan);
            } elseif ($c->wasChanged('tanggapan_admin')) {
                $catat($c, 'keluhan_ditanggapi', 'Keluhan "' . $c->judul . '" ditanggapi.' . $tanggapan);
            } elseif ($c->wasChanged(['judul', 'deskripsi', 'foto'])) {
                $catat($c, 'keluhan_diubah', 'Mengubah keluhan: ' . $c->judul);
            }
        });

        static::deleted(fn (Complaint $c) => $catat($c, 'keluhan_dihapus', 'Menghapus keluhan: ' . $c->judul));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
