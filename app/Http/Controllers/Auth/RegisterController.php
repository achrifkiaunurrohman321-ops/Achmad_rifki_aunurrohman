<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\User;

class RegisterController extends Controller
{
    public function register()
    {
        return view('auth.register');
    }

   public function registerAction(Request $request)
    {
    $request->validate([
        'nama' => 'required',
        'username' => 'required|unique:users',
        'password' => 'required|min:5'
    ]);

    // Set semua registrasi baru menjadi 'user'
    User::create([
        'nama' => $request->nama,
        'username' => $request->username,
        'password' => bcrypt($request->password),
        'role' => 'user'
    ]);

    return redirect()->route('login')->with('success', 'Registrasi berhasil sebagai user!');
   }
}