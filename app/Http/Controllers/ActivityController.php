<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $f = $request->validate([
            'tenant_id' => ['nullable', 'integer'],
            'room_id' => ['nullable', 'integer'],
            'jenis' => ['nullable', 'string'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::query()
            // Penghuni: dipaksa hanya miliknya, apa pun isi URL.
            ->when(! $isAdmin, fn ($q) => $q->where('tenant_id', $user->tenant?->id ?? 0))
            ->when($isAdmin && ($f['tenant_id'] ?? null), fn ($q) => $q->where('tenant_id', $f['tenant_id']))
            ->when($isAdmin && ($f['room_id'] ?? null), fn ($q) => $q->where('room_id', $f['room_id']))
            ->when($f['jenis'] ?? null, fn ($q, $v) => $q->where('jenis', $v))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest()->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return inertia('Activities/Index', [
            'logs' => $logs,
            'filters' => (object) $f,
            'jenisList' => ActivityLog::JENIS,
            'tenants' => $isAdmin ? Tenant::orderBy('nama')->get(['id', 'nama']) : [],
            'rooms' => $isAdmin ? Room::orderBy('kode_kamar')->get(['id', 'kode_kamar']) : [],
        ]);
    }
}
