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
 
    public static function generateKode(): string
    {
        return 'PH-' . str_pad((string) ((static::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
    }
}
