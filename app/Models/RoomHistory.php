<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomHistory extends Model
{
    protected $fillable = ['tenant_id', 'room_id', 'nama_penghuni', 'tanggal_masuk', 'tanggal_keluar'];

    protected function casts(): array
    {
        return ['tanggal_masuk' => 'date:Y-m-d', 'tanggal_keluar' => 'date:Y-m-d'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
