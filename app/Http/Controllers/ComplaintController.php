<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ComplaintController extends Controller
{
    // Penghuni hanya boleh mengubah/menghapus keluhan miliknya yang masih menunggu.
    private function pastikanMilikSendiri(Request $request, Complaint $complaint): void
    {
        $tenantId = $request->user()->tenant?->id;
        abort_unless($tenantId && $complaint->tenant_id === $tenantId, 403);
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Complaint::with(['tenant', 'room'])->latest();
        if ($user->role === 'penghuni') {
            $query->where('tenant_id', $user->tenant?->id ?? 0);
        }

        $status = $request->query('status', '');
        if (in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
            $query->where('status', $status);
        }

        return inertia('Complaints/Index', [
            'filterStatus' => $status,
            'complaints' => $query->paginate(10)->withQueryString(),
            'punyaTenant' => $user->role === 'admin' || $user->tenant !== null,
        ]);
    }

    public function store(Request $request)
    {
        $tenant = $request->user()->tenant;
        if (! $tenant || $tenant->status_aktif !== 'aktif') {
            return back()->with('error', 'Akun Anda belum terhubung dengan data penghuni aktif.');
        }

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        Complaint::create([
            'tenant_id' => $tenant->id,
            'room_id' => $tenant->room_id,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'],
            'foto' => $request->hasFile('foto') ? $request->file('foto')->store('complaints', 'public') : null,
            'status' => 'menunggu',
        ]);

        return back()->with('success', 'Keluhan berhasil dikirim.');
    }

    public function update(Request $request, Complaint $complaint)
    {
        $this->pastikanMilikSendiri($request, $complaint);

        if ($complaint->status !== 'menunggu') {
            return back()->with('error', 'Keluhan yang sudah diproses tidak dapat diedit.');
        }

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $fotoPath = $complaint->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath) {
                Storage::disk('public')->delete($fotoPath); // ganti foto lama
            }
            $fotoPath = $request->file('foto')->store('complaints', 'public');
        }

        $complaint->update([
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'],
            'foto' => $fotoPath,
        ]);

        return back()->with('success', 'Keluhan berhasil diperbarui.');
    }

    // Admin: ubah status dan beri tanggapan (PATCH + route model binding)
    public function updateStatus(Request $request, Complaint $complaint)
    {
        $data = $request->validate([
            'status' => ['required', 'in:menunggu,diproses,selesai'],
            'tanggapan_admin' => ['nullable', 'string'],
        ]);

        $complaint->update($data);

        return back()->with('success', 'Status keluhan diperbarui.');
    }

    public function destroy(Request $request, Complaint $complaint)
    {
        $this->pastikanMilikSendiri($request, $complaint);

        if ($complaint->status !== 'menunggu') {
            return back()->with('error', 'Keluhan yang sudah diproses tidak dapat dihapus.');
        }

        if ($complaint->foto) {
            Storage::disk('public')->delete($complaint->foto);
        }
        $complaint->delete();

        return back()->with('success', 'Keluhan dihapus.');
    }
}
