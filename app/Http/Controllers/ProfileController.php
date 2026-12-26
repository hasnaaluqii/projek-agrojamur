<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profil\UpdateFotoProfilRequest;
use App\Http\Requests\Profil\UpdateProfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $user->fill([
            'nama_lengkap' => $data['nama_lengkap'],
            'username'     => $data['username'],
            'no_whatsapp'  => $data['no_whatsapp'],
        ]);

        $gantiSandi = ! empty($data['sandi_baru']);
        if ($gantiSandi) {
            $user->password = $data['sandi_baru'];
        }

        if (! $user->isDirty()) {
            return back()->with('warning', 'Tidak ada perubahan data.');
        }

        $user->save();

        if ($gantiSandi) {
            $request->session()->regenerate();
        }

        return redirect()->route('profil.edit')->with(
            'success',
            $gantiSandi ? 'Profil dan kata sandi berhasil diperbarui.' : 'Profil berhasil diperbarui.'
        );
    }

    public function updateFoto(UpdateFotoProfilRequest $request): RedirectResponse
    {
        $user = $request->user();
        $lama = $user->foto_profil;

        $path = $request->file('foto_profil')->store('avatars', 'public');

        $user->update(['foto_profil' => $path]);

        if ($lama && $lama !== $path && Storage::disk('public')->exists($lama)) {
            Storage::disk('public')->delete($lama);
        }

        return redirect()->route('profil.edit')->with('success', 'Foto profil berhasil diperbarui.');
    }
}