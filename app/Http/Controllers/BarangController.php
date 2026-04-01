<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Diskonbarang;

class BarangController extends Controller
{
    public function index()
    {
        $diskon = DiskonBarang::all();
        if (auth()->user()->role === 'admin') {
            return view('admin.diskon.index', compact('diskon'));
        }
        return view('user.diskon.index', compact('diskon'));
    }
}
