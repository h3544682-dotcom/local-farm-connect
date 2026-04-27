<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\SMSService;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showAdminLogin()
    {
        return view('auth.admin-login');
    }

    public function adminLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password, 'role' => 'admin'])) {
            $request->session()->regenerate();
            return redirect()->intended('/admin');
        }

        return back()->withErrors(['email' => 'Invalid admin credentials.']);
    }

    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'password' => 'required_if:role,buyer',
            'pin' => 'required_if:role,farmer',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return back()->withErrors(['phone' => 'User not found.']);
        }

        if (!$user->is_active) {
            return back()->withErrors(['phone' => 'Your account is suspended. Contact support.']);
        }

        if ($user->role == 'farmer' && !$user->is_approved) {
            return back()->withErrors(['phone' => 'Your account is pending approval.']);
        }

        $credentials = ['phone' => $request->phone];
        if ($user->role == 'farmer') {
            $credentials['password'] = $request->pin; // PIN is stored in password field
        } else {
            $credentials['password'] = $request->password;
        }

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            if ($user->role == 'admin') return redirect()->intended('/admin');
            if ($user->role == 'farmer') return redirect()->intended('/farmer/dashboard');
            return redirect()->intended('/buyer/dashboard');
        }

        return back()->withErrors(['phone' => 'Incorrect credentials.']);
    }

    public function showFarmerRegister()
    {
        return view('auth.farmer-register');
    }

    public function farmerRegister(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'phone' => 'required|unique:users,phone',
            'pin' => 'required|digits:4|confirmed',
        ]);

        $farmer = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'password' => Hash::make($request->pin), // PIN is our password
            'role' => 'farmer',
            'location' => $request->location,
            'is_approved' => false,
            'is_active' => true,
        ]);

        // Notify Admin
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            try {
                $admin->notify(new \App\Notifications\AdminAlertNotification($farmer, 'new_farmer'));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to notify admin of new farmer: " . $e->getMessage());
            }
        }

        return redirect()->route('login')->with('success', 'Your account is pending admin approval.');
    }

    public function showBuyerRegister()
    {
        return view('auth.buyer-register');
    }

    public function buyerRegister(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'phone' => 'required|unique:users,phone',
            'password' => 'required|min:8|confirmed',
        ]);

        User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'buyer',
            'is_active' => true,
        ]);

        return redirect()->route('login')->with('success', 'Registration successful. Please login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
