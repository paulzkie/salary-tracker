<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

class Login extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            return redirect()->route('salary_maintenance');
        }

        return response()
            ->view('login')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function validateLogin(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid email or password.',
        ], 401);
    }

    public function logout()
    {
        Auth::logout();
        Session::flush();

        return redirect('/login');
    }

    public function registration()
    {
        if (Auth::check()) {
            return redirect()->route('salary_maintenance');
        }

        return response()
            ->view('register')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function checkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:150',
        ]);

        $exists = User::where('email', $request->email)->exists();

        return response()->json(['exists' => $exists]);
    }

    public function register(RegisterRequest $request)
    {
        try {
            $validated = $request->validated();

            // Create new user
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'created_date' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Registration successful! You can now log in.',
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Registration failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
