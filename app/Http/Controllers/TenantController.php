<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TenantController extends Controller
{
    // AJAX: validasi realtime keunikan NIK
    public function cekNik(Request $request)
    {
        $nik = trim((string) $request->query('nik', ''));
        $abaikanId = $request->query('abaikan');

        $dipakai = Tenant::where('nik', $nik)
            ->when($abaikanId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->exists();

        return response()->json(['tersedia' => ! $dipakai]);
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $kamar = $request->query('room_id');
        $status = $request->query('status');

        $tenants = Tenant::with('room')
            ->when($kamar, fn ($q) => $q->where('room_id', $kamar))
            ->when($status, fn ($q) => $q->where('status_aktif', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_penghuni', 'like', '%' . $search . '%')
                        ->orWhere('nama', 'like', '%' . $search . '%')
                        ->orWhere('nik', 'like', '%' . $search . '%')
                        ->orWhere('no_hp', 'like', '%' . $search . '%')
                        ->orWhereHas('room', function ($r) use ($search) {
                            $r->where('kode_kamar', 'like', '%' . $search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return inertia('Tenants/Index', [
            'tenants' => $tenants,
            'rooms' => Room::withCount('activeTenants')->orderBy('kode_kamar')->get(),
            'filters' => ['q' => $search, 'room_id' => $kamar, 'status' => $status],
        ]);
    }

    public function create()
    {
        $rooms = Room::withCount('activeTenants')->orderBy('kode_kamar')->get()
            ->filter(fn ($room) => $room->sisa_slot > 0)
            ->values();

        return inertia('Tenants/Create', [
            'rooms' => $rooms,
            'kodeBaru' => Tenant::generateKode(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16', 'unique:tenants,nik'],
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'alamat' => ['nullable', 'string'],
            'no_hp' => ['required', 'string', 'max:20'],
            'tgl_registrasi' => ['required', 'date'],
            'room_id' => ['required', 'exists:rooms,id'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $fotoPath = null;

        try {
            DB::transaction(function () use ($request, $data, &$fotoPath) {
                // Kunci baris kamar agar pengecekan kapasitas aman dari proses bersamaan.
                $room = Room::lockForUpdate()->findOrFail($data['room_id']);

                if ($room->activeTenants()->count() >= $room->kapasitas) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Kamar ' . $room->kode_kamar . ' sudah penuh (maksimal ' . $room->kapasitas . ' penghuni).',
                    ]);
                }

                if ($request->hasFile('foto')) {
                    $fotoPath = $request->file('foto')->store('tenants', 'public');
                }

                $user = User::create([
                    'name' => $data['nama'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => 'penghuni',
                    'is_active' => true,
                ]);

                Tenant::create([
                    'user_id' => $user->id,
                    'kode_penghuni' => Tenant::generateKode(),
                    'nik' => $data['nik'],
                    'nama' => $data['nama'],
                    'alamat' => $data['alamat'] ?? null,
                    'no_hp' => $data['no_hp'],
                    'tgl_registrasi' => $data['tgl_registrasi'],
                    'room_id' => $room->id,
                    'foto' => $fotoPath,
                    'status_aktif' => 'aktif',
                ]);

                $room->syncStatus();
            });
        } catch (\Throwable $e) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath); // bersihkan file bila transaksi gagal
            }
            throw $e;
        }

        return redirect()->route('tenants.index')->with('success', 'Penghuni dan akun login berhasil dibuat.');
    }

    public function edit(Tenant $tenant)
    {
        return inertia('Tenants/Edit', ['tenant' => $tenant->load('room')]);
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16', Rule::unique('tenants', 'nik')->ignore($tenant->id)],
            'nama' => ['required', 'string', 'max:120'],
            'alamat' => ['nullable', 'string'],
            'no_hp' => ['required', 'string', 'max:20'],
            'tgl_registrasi' => ['required', 'date'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $fotoPath = $tenant->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('tenants', 'public');
        }

        DB::transaction(function () use ($tenant, $data, $fotoPath) {
            $tenant->update([
                'nik' => $data['nik'],
                'nama' => $data['nama'],
                'alamat' => $data['alamat'] ?? null,
                'no_hp' => $data['no_hp'],
                'tgl_registrasi' => $data['tgl_registrasi'],
                'foto' => $fotoPath,
            ]);

            $tenant->user?->update(['name' => $data['nama']]); // sinkron nama akun login
        });

        return redirect()->route('tenants.index')->with('success', 'Data penghuni berhasil diperbarui.');
    }

    // PATCH: check-in lagi untuk penghuni yang sudah keluar
    public function checkin(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['room_id' => ['required', 'exists:rooms,id']]);

        $galat = DB::transaction(function () use ($tenant, $data) {
            $t = Tenant::lockForUpdate()->find($tenant->id);
            if ($t->status_aktif === 'aktif') {
                return 'Penghuni masih aktif.';
            }
            $kamar = Room::lockForUpdate()->findOrFail($data['room_id']);
            if ($kamar->activeTenants()->count() >= $kamar->kapasitas) {
                return 'Kamar ' . $kamar->kode_kamar . ' sudah penuh.';
            }
            $t->update(['status_aktif' => 'aktif', 'room_id' => $kamar->id]);
            $kamar->syncStatus();
            return null;
        });

        return $galat
            ? back()->with('error', $galat)
            : back()->with('success', 'Penghuni berhasil check-in lagi.');
    }

    // PATCH: check-out (anti proses ganda)
    public function checkout(Tenant $tenant)
    {
        $galat = DB::transaction(function () use ($tenant) {
            $t = Tenant::lockForUpdate()->find($tenant->id);

            if ($t->status_aktif === 'keluar') {
                return 'Penghuni sudah check-out sebelumnya.';
            }

            $t->update(['status_aktif' => 'keluar']);
            $t->room?->syncStatus(); // hitung ulang slot kamar asal

            return null;
        });

        return $galat
            ? back()->with('error', $galat)
            : back()->with('success', 'Check-out berhasil dan slot kamar diperbarui.');
    }

    // PATCH: pindah kamar (atomik: kamar asal dan tujuan dihitung ulang bersamaan)
    public function pindah(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['room_id' => ['required', 'exists:rooms,id']]);

        $galat = DB::transaction(function () use ($tenant, $data) {
            $t = Tenant::lockForUpdate()->find($tenant->id);

            if ($t->status_aktif !== 'aktif') {
                return 'Penghuni sudah tidak aktif.';
            }
            if ((int) $t->room_id === (int) $data['room_id']) {
                return 'Penghuni sudah berada di kamar tersebut.';
            }

            $tujuan = Room::lockForUpdate()->findOrFail($data['room_id']);
            if ($tujuan->activeTenants()->count() >= $tujuan->kapasitas) {
                return 'Kamar ' . $tujuan->kode_kamar . ' sudah penuh.';
            }

            $asal = $t->room_id ? Room::lockForUpdate()->find($t->room_id) : null;

            $t->update(['room_id' => $tujuan->id]);
            $asal?->syncStatus();
            $tujuan->syncStatus();

            return null;
        });

        return $galat
            ? back()->with('error', $galat)
            : back()->with('success', 'Penghuni berhasil dipindahkan ke kamar baru.');
    }

    public function destroy(Tenant $tenant)
    {
        if ($tenant->status_aktif === 'aktif') {
            return back()->with('error', 'Lakukan check-out terlebih dahulu sebelum menghapus data penghuni.');
        }

        DB::transaction(function () use ($tenant) {
            // Hapus file milik penghuni (foto, bukti bayar, foto keluhan).
            $tenant->bills->each(fn ($b) => $b->bukti_bayar && Storage::disk('public')->delete($b->bukti_bayar));
            $tenant->complaints->each(fn ($c) => $c->foto && Storage::disk('public')->delete($c->foto));
            if ($tenant->foto) {
                Storage::disk('public')->delete($tenant->foto);
            }

            $user = $tenant->user;
            $tenant->delete();
            $user?->delete();
        });

        return back()->with('success', 'Data penghuni dihapus.');
    }
}
