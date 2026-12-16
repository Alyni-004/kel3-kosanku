<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 
class Complaint extends Model
{
    protected $fillable = [
        'tenant_id', 'room_id', 'judul', 'deskripsi', 'foto', 'tanggapan_admin', 'status',
    ];
 
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
 
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
