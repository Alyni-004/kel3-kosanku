<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'tenant' => $request->user()->tenant,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    // Admin dan penghuni mengganti foto profilnya sendiri
    public function updateFoto(Request $request): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $berkas = $request->file('foto');

        if ($user->role === 'penghuni') {
            $tenant = $user->tenant;
            abort_unless($tenant, 403);

            $lama = $tenant->foto;
            $pathBaru = $berkas->store('tenants', 'public');
            $tenant->forceFill(['foto' => $pathBaru])->save();

            if ($lama && Storage::disk('public')->exists($lama)) {
                Storage::disk('public')->delete($lama);
            }
        } else {
            $lama = $user->foto;
            $pathBaru = $berkas->store('users', 'public');
            $user->forceFill(['foto' => $pathBaru])->save();

            if ($lama && Storage::disk('public')->exists($lama)) {
                Storage::disk('public')->delete($lama);
            }
        }

        return back()->with('success', 'Foto profil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}