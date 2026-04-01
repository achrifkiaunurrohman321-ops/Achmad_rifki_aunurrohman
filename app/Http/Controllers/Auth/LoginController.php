<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * ===============================
     * TAMPILKAN HALAMAN LOGIN
     * ===============================
     */
    public function login()
    {
        return view('auth.login');
    }

    /**
     * ===============================
     * PROSES LOGIN
     * ===============================
     */
    public function loginAction(Request $request)
{
    $request->validate([
        'username' => 'required',
        'password' => 'required',
    ]);

    $credentials = $request->only('username', 'password');

    if (Auth::attempt($credentials)) {

        // PENTING: jangan regenerate
        $request->session()->migrate(false);

        return redirect('/home');
    }

    return back()->withErrors([
        'username' => 'Username atau password salah.',
    ]);
}


    /**
     * ===============================
     * LOGOUT (BOOKING TETAP ADA)
     * ===============================
     */
    public function logout(Request $request)
    {
        // Logout user (hapus auth)
        Auth::logout();

        // JANGAN invalidate / flush session
        // supaya session booking tetap ada
        $request->session()->regenerateToken();

        return redirect('/home');
    }
}
