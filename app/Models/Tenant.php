<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'user_id', 'kode_penghuni', 'nik', 'nama', 'alamat', 'no_hp',
        'tgl_registrasi', 'room_id', 'foto', 'status_aktif',
    ];

    protected function casts(): array
    {
        return ['tgl_registrasi' => 'date:Y-m-d'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    // Pencatatan riwayat otomatis
    protected static function booted(): void
    {
        static::created(function (Tenant $t) {
            $kamar = Room::find($t->room_id);
            $t->bukaHunian($t->tgl_registrasi);
            ActivityLog::catat('penghuni_masuk', 'Terdaftar dan masuk kamar ' . ($kamar?->kode_kamar ?? '-') . '.', $t, $kamar);
        });

        static::updated(function (Tenant $t) {
            $kamar = Room::find($t->room_id);

            if ($t->wasChanged('status_aktif')) {
                if ($t->status_aktif === 'keluar') {
                    $t->tutupHunian();
                    ActivityLog::catat('penghuni_checkout', 'Check-out dari kamar ' . ($kamar?->kode_kamar ?? '-') . '.', $t, $kamar);
                } else {
                    $t->bukaHunian(today());
                    ActivityLog::catat('penghuni_checkin', 'Check-in lagi di kamar ' . ($kamar?->kode_kamar ?? '-') . '.', $t, $kamar);
                }
            } elseif ($t->wasChanged('room_id')) {
                $asal = Room::find($t->getOriginal('room_id'));
                $t->tutupHunian();
                $t->bukaHunian(today());
                $ket = 'Pindah dari kamar ' . ($asal?->kode_kamar ?? '-') . ' ke ' . ($kamar?->kode_kamar ?? '-') . '.';
                ActivityLog::catat('penghuni_pindah', $ket, $t, $kamar);
                if ($asal) {
                    // Catatan untuk kamar asal (tampil di detail kamar lama)
                    ActivityLog::catat('penghuni_pindah', $t->nama . ' pindah keluar dari kamar ini.', null, $asal);
                }
            } elseif ($t->wasChanged(['nama', 'nik', 'alamat', 'no_hp', 'tgl_registrasi', 'foto'])) {
                ActivityLog::catat('penghuni_diubah', $t->wasChanged('foto') ? 'Foto profil diganti.' : 'Data penghuni diperbarui.', $t, $kamar);
            }
        });

        static::deleting(function (Tenant $t) {
            $t->tutupHunian();
            ActivityLog::catat('penghuni_dihapus', 'Data penghuni dan akun login dihapus.', $t, Room::find($t->room_id));
        });
    }

    public function bukaHunian($tanggal): void
    {
        if ($this->room_id) {
            RoomHistory::create([
                'tenant_id' => $this->id,
                'room_id' => $this->room_id,
                'nama_penghuni' => $this->nama,
                'tanggal_masuk' => $tanggal,
            ]);
        }
    }

    public function tutupHunian(): void
    {
        RoomHistory::where('tenant_id', $this->id)
            ->whereNull('tanggal_keluar')
            ->update(['tanggal_keluar' => today()->toDateString()]);
    }

    public static function generateKode(): string
    {
        return 'PH-' . str_pad((string) ((static::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
    }
}
