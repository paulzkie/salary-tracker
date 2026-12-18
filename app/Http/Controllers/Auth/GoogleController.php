<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /**
     * Redirect to Google OAuth provider
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            \Log::info('Google user retrieved: ' . $googleUser->getEmail());

            // Find or create user in user_tbl
            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                \Log::info('Creating new Google user: ' . $googleUser->getEmail());

                $user = User::create([
                    'name' => $googleUser->getName() ?? $googleUser->getEmail(),
                    'email' => $googleUser->getEmail(),
                    'password' => Hash::make(uniqid()),
                    'google_id' => $googleUser->getId(),
                    'created_date' => now(),
                ]);

                \Log::info('User created with ID: ' . $user->id);
            } else {
                \Log::info('Existing user found: ' . $user->email);
                // Update google_id if not set
                if (!$user->google_id) {
                    $user->update(['google_id' => $googleUser->getId()]);
                    \Log::info('Updated google_id for user: ' . $user->id);
                }
            }

            // Check if user was created/found
            if (!$user) {
                throw new \Exception('Failed to create or find user');
            }

            \Log::info('About to login user with ID: ' . $user->id);

            // Regenerate session ID before login to prevent session fixation
            request()->session()->regenerate();

            // Authenticate the user
            Auth::login($user, remember: true);

            \Log::info('User logged in, Auth::check(): ' . (Auth::check() ? 'true' : 'false'));
            \Log::info('Current user ID: ' . (Auth::id() ?? 'null'));

            // Redirect to dashboard
            return redirect('/salary_maintenance')->with('success', 'Logged in successfully with Google!');

        } catch (\Exception $e) {
            \Log::error('Google login error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return redirect('/login')->with('error', 'Google login failed: ' . $e->getMessage());
        }
    }
}
