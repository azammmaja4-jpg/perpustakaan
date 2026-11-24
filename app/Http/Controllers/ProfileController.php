<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->loadCount('loans');

        return view('profile.edit', compact('user'));
    }

    public function update(ProfileRequest $request, ActivityLogger $logger)
    {
        $user = $request->user();
        $data = $request->safe()->except(['avatar', 'current_password', 'password', 'password_confirmation']);

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);
        $logger->log('profile.updated', 'Profil pengguna diperbarui.', $user);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
