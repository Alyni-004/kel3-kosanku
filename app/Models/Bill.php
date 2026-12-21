<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bill extends Model
{
    public const NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    protected $fillable = [
        'tenant_id', 'room_id', 'bulan', 'tahun', 'nominal', 'jatuh_tempo',
        'tanggal_bayar', 'metode_bayar', 'bukti_bayar', 'catatan_admin', 'status',
    ];

    protected $appends = ['periode', 'lewat_jatuh_tempo'];

    protected function casts(): array
    {
        return [
            'jatuh_tempo' => 'date:Y-m-d',
            'tanggal_bayar' => 'date:Y-m-d',
        ];
    }

    // Pencatatan riwayat otomatis
    protected static function booted(): void
    {
        $catat = fn (Bill $b, string $jenis, string $ket) => ActivityLog::catat($jenis, $ket, $b->tenant, $b->room);

        static::created(fn (Bill $b) => $catat($b, 'tagihan_dibuat', 'Tagihan ' . $b->periode . ' dibuat.'));

        static::updated(function (Bill $b) use ($catat) {
            if (! $b->wasChanged(['status', 'bukti_bayar'])) {
                return;
            }
            if ($b->status === 'menunggu_verifikasi') {
                $catat($b, 'bukti_diunggah', 'Bukti transfer ' . $b->periode . ' diunggah.');
            } elseif ($b->status === 'lunas') {
                $catat($b, 'bayar_diterima', 'Pembayaran ' . $b->periode . ' diterima (' . $b->metode_bayar . ').');
            } elseif ($b->catatan_admin) {
                $catat($b, 'bayar_ditolak', 'Bukti bayar ' . $b->periode . ' ditolak. Alasan: ' . $b->catatan_admin);
            }
        });

        static::deleted(fn (Bill $b) => $catat($b, 'tagihan_dihapus', 'Tagihan ' . $b->periode . ' dihapus.'));
    }

    // Contoh: "Desember 2026"
    protected function periode(): Attribute
    {
        return Attribute::get(fn () => self::NAMA_BULAN[$this->bulan - 1] . ' ' . $this->tahun);
    }

    // Hanya penanda status jatuh tempo. Aturan bisnis: TIDAK ada denda.
    protected function lewatJatuhTempo(): Attribute
    {
        return Attribute::get(
            fn () => $this->status !== 'lunas' && $this->jatuh_tempo !== null && $this->jatuh_tempo->lt(today())
        );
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
