<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


class UserController extends Controller
{
    public function profile()
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        return view('auth.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($data);
        $user->save();

        return back()->with('message', 'Profile updated');
    }
    
    public function changeImg(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $file = $validated['avatar'];
        $hash = hash_file('sha256', $file->getRealPath());
        $fileName = $hash.'.'.$file->extension();
        $path = 'images/users/'.$user->id;

        if ($user->avatar && ! Str::startsWith($user->avatar, ['http://', 'https://'])) {
            Storage::disk('public')->delete($user->avatar);
        }

        $storedPath = $file->storeAs($path, $fileName, 'public');

        $user->avatar = $storedPath;
        $user->save();

        return back()->with('message', 'Image updated');
    }

    public function download(string $document)
    {
        $allowed = ['privacy.pdf', 'cookie-policy.pdf'];

        if (! in_array($document, $allowed, true)) {
            abort(404);
        }

        return Storage::disk('local')->download($document);
    }
}
