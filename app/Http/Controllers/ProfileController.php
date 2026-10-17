<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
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
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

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
