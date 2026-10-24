<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // Avatar is optional here and only changes when the form is actually saved.
        $request->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Only touch the avatar on an explicit new upload or remove — otherwise leave it untouched
        // (so saving other fields never wipes an existing Google/uploaded photo).
        $disk = config('specs.avatar_disk', 'public');
        if ($request->boolean('remove_avatar')) {
            if ($user->avatar_path) {
                Storage::disk($disk)->delete($user->avatar_path);
            }
            $user->avatar = null;
            $user->avatar_path = null;
        } elseif ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk($disk)->delete($user->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars/'.$user->id, $disk);
            $user->avatar = Storage::disk($disk)->url($path);
            $user->avatar_path = $path;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('toast', 'Profile updated successfully!');
    }

    /**
     * Live handle availability check for the settings form (JSON).
     */
    public function checkUsername(Request $request): JsonResponse
    {
        $u = strtolower(trim((string) $request->query('username', '')));
        $valid = (bool) preg_match('/^[a-z0-9_]{3,20}$/', $u);
        $available = $valid && ! User::where('username', $u)
            ->where('id', '!=', auth()->id())
            ->exists();

        return response()->json(['valid' => $valid, 'available' => $available]);
    }

    /**
     * Inline handle save from the "finish your profile" card (AJAX, username only).
     */
    public function updateHandle(Request $request): JsonResponse
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-z0-9_]+$/', Rule::unique(User::class)->ignore(auth()->id())],
        ], [
            'username.regex' => 'Lowercase letters, numbers, and underscores only.',
        ]);

        $user = $request->user();
        $user->username = $data['username'];
        $user->save();

        return response()->json(['ok' => true, 'username' => $user->username]);
    }

    /**
     * Inline bio save from the "finish your profile" card (AJAX, bio only).
     */
    public function updateBio(Request $request): JsonResponse
    {
        $data = $request->validate(['bio' => ['nullable', 'string', 'max:160']]);

        $user = $request->user();
        $user->bio = $data['bio'] ?? null;
        $user->save();

        return response()->json(['ok' => true, 'bio' => $user->bio]);
    }

    /**
     * Upload (or replace) the user's avatar. Returns JSON for the inline "finish your profile" card,
     * or redirects back for the standard profile form.
     */
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $disk = config('specs.avatar_disk', 'public');

        // Remove the previously uploaded file (never touches an external provider URL).
        if ($user->avatar_path) {
            Storage::disk($disk)->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars/'.$user->id, $disk);
        $user->avatar = Storage::disk($disk)->url($path);
        $user->avatar_path = $path;
        $user->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'avatar' => $user->avatar]);
        }

        return back();
    }

    /**
     * Remove the user's uploaded avatar (reverts to the initial-letter fallback).
     */
    public function removeAvatar(Request $request)
    {
        $user = $request->user();
        $disk = config('specs.avatar_disk', 'public');

        if ($user->avatar_path) {
            Storage::disk($disk)->delete($user->avatar_path);
        }
        $user->avatar = null;
        $user->avatar_path = null;
        $user->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    /**
     * Remember that the owner dismissed the "finish your profile" card.
     */
    public function dismissPrompt(Request $request): JsonResponse
    {
        $request->user()->profile_prompt_dismissed = true;
        $request->user()->save();

        return response()->json(['dismissed' => true]);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        // If the user signed up with a social provider, skip password validation
        if ($user->provider_name === 'google' || $user->provider_name === 'facebook') {
            // No password required, just proceed with deletion
        } else {
            // Validate password for normal users
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
