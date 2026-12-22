<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Room;
use App\Models\RoomHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    private function rules(?Room $room = null): array
    {
        return [
            'kode_kamar' => [
                'required', 'string', 'max:10', 'regex:/^[ABab][0-9]+$/',
                Rule::unique('rooms', 'kode_kamar')->ignore($room?->id),
            ],
            'lantai' => ['required', 'in:1,2'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:' . Room::MAX_KAPASITAS],
            'tarif_bulanan' => ['required', 'integer', 'min:0'],
            'fasilitas' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    // AJAX: live search kamar (kode / fasilitas)
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $rooms = Room::withCount('activeTenants')
            ->when($request->query('lantai'), fn ($query, $v) => $query->where('lantai', $v))
            ->when($request->query('status'), fn ($query, $v) => $query->where('status', $v))
            ->where(function ($query) use ($q) {
                $query->where('kode_kamar', 'like', '%' . $q . '%')
                    ->orWhere('fasilitas', 'like', '%' . $q . '%');
            })
            ->orderBy('kode_kamar')
            ->limit(20)
            ->get();

        return response()->json($rooms);
    }

    // AJAX: validasi realtime keunikan kode kamar
    public function cekKode(Request $request)
    {
        $kode = strtoupper(trim((string) $request->query('kode_kamar', '')));
        $abaikanId = $request->query('abaikan');

        $dipakai = Room::where('kode_kamar', $kode)
            ->when($abaikanId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->exists();

        return response()->json(['tersedia' => ! $dipakai]);
    }

    public function index(Request $request)
    {
        $filters = [
            'lantai' => $request->query('lantai', ''),
            'status' => $request->query('status', ''),
        ];

        return inertia('Rooms/Index', [
            'rooms' => Room::withCount('activeTenants')
                ->when($filters['lantai'], fn ($q, $v) => $q->where('lantai', $v))
                ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
                ->orderBy('kode_kamar')->paginate(10)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    // Detail kamar: penghuni sekarang dan riwayat kamar
    public function show(Room $room)
    {
        return inertia('Rooms/Show', [
            'room' => $room->loadCount('activeTenants'),
            'penghuni' => $room->activeTenants()->orderBy('nama')->get(),
            'riwayat' => RoomHistory::with('tenant:id,foto')->where('room_id', $room->id)
                ->orderByDesc('tanggal_masuk')->orderByDesc('id')->get(),
            'log' => ActivityLog::where('room_id', $room->id)->latest()->orderByDesc('id')->limit(15)->get(),
        ]);
    }

    public function create()
    {
        return inertia('Rooms/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $kode = strtoupper($data['kode_kamar']);

        if (Room::lantaiFromKode($kode) !== (int) $data['lantai']) {
            return back()->withErrors([
                'kode_kamar' => 'Kode A wajib Lantai 1 (Bawah) dan kode B wajib Lantai 2 (Atas).',
            ]);
        }

        Room::create([
            'kode_kamar' => $kode,
            'lantai' => (int) $data['lantai'],
            'kapasitas' => (int) $data['kapasitas'],
            'tarif_bulanan' => (int) $data['tarif_bulanan'],
            'fasilitas' => $data['fasilitas'] ?? null,
            'foto' => $request->hasFile('foto') ? $request->file('foto')->store('rooms', 'public') : null,
            'status' => 'tersedia',
        ]);

        return redirect()->route('rooms.index')->with('success', 'Data kamar berhasil disimpan.');
    }

    public function edit(Room $room)
    {
        return inertia('Rooms/Edit', ['room' => $room]);
    }

    public function update(Request $request, Room $room)
    {
        $data = $request->validate($this->rules($room));
        $kode = strtoupper($data['kode_kamar']);

        if (Room::lantaiFromKode($kode) !== (int) $data['lantai']) {
            return back()->withErrors([
                'kode_kamar' => 'Kode A wajib Lantai 1 (Bawah) dan kode B wajib Lantai 2 (Atas).',
            ]);
        }

        $aktif = $room->activeTenants()->count();
        if ($aktif > (int) $data['kapasitas']) {
            return back()->withErrors([
                'kapasitas' => 'Kapasitas tidak boleh lebih kecil dari jumlah penghuni aktif (' . $aktif . ').',
            ]);
        }

        $fotoPath = $room->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath); // hapus file lama
            }
            $fotoPath = $request->file('foto')->store('rooms', 'public');
        }

        $room->update([
            'kode_kamar' => $kode,
            'lantai' => (int) $data['lantai'],
            'kapasitas' => (int) $data['kapasitas'],
            'tarif_bulanan' => (int) $data['tarif_bulanan'],
            'fasilitas' => $data['fasilitas'] ?? null,
            'foto' => $fotoPath,
        ]);
        $room->syncStatus();

        return redirect()->route('rooms.index')->with('success', 'Data kamar berhasil diperbarui.');
    }

    public function destroy(Room $room)
    {
        if ($room->tenants()->exists() || Bill::where('room_id', $room->id)->exists()) {
            return back()->with('error', 'Kamar masih memiliki data penghuni atau tagihan sehingga tidak dapat dihapus.');
        }

        if ($room->foto) {
            Storage::disk('public')->delete($room->foto);
        }
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Data kamar dihapus.');
    }
}
