<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    public const MAX_KAPASITAS = 3;

    protected $fillable = [
        'kode_kamar', 'lantai', 'kapasitas', 'tarif_bulanan', 'fasilitas', 'foto', 'status',
    ];

    protected $appends = ['jumlah_penghuni_aktif', 'sisa_slot', 'label_lantai'];

    // Pencatatan riwayat otomatis
    protected static function booted(): void
    {
        static::created(fn (Room $r) => ActivityLog::catat('kamar', 'Kamar ' . $r->kode_kamar . ' ditambahkan.', null, $r));

        static::updated(function (Room $r) {
            if ($r->wasChanged(['kode_kamar', 'lantai', 'kapasitas', 'tarif_bulanan', 'fasilitas', 'foto'])) {
                ActivityLog::catat('kamar', 'Data kamar ' . $r->kode_kamar . ' diubah.', null, $r);
            }
        });

        static::deleted(fn (Room $r) => ActivityLog::catat('kamar', 'Kamar ' . $r->kode_kamar . ' dihapus.', null, $r));
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function activeTenants(): HasMany
    {
        return $this->hasMany(Tenant::class)->where('status_aktif', 'aktif');
    }

    // Memakai hasil withCount('activeTenants') bila ada, agar tidak terjadi N+1 query.
    protected function jumlahPenghuniAktif(): Attribute
    {
        return Attribute::get(
            fn () => $this->attributes['active_tenants_count'] ?? $this->activeTenants()->count()
        );
    }

    protected function sisaSlot(): Attribute
    {
        return Attribute::get(
            fn () => max(0, (int) $this->kapasitas - (int) $this->jumlah_penghuni_aktif)
        );
    }

    protected function labelLantai(): Attribute
    {
        return Attribute::get(
            fn () => (int) $this->lantai === 1 ? 'Lantai Bawah (A)' : 'Lantai Atas (B)'
        );
    }

    // A => lantai 1, B => lantai 2, selain itu null.
    public static function lantaiFromKode(string $kode): ?int
    {
        return match (strtoupper(substr(trim($kode), 0, 1))) {
            'A' => 1,
            'B' => 2,
            default => null,
        };
    }

    // Status dihitung dari jumlah penghuni aktif, bukan diisi manual.
    public function syncStatus(): void
    {
        $aktif = $this->activeTenants()->count();
        $this->update(['status' => $aktif >= $this->kapasitas ? 'penuh' : 'tersedia']);
    }
}
