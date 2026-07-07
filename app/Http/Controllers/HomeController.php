<?php

namespace App\Http\Controllers;

use App\Models\Table;

class HomeController extends Controller
{
    public function index()
    {
        $tables = Table::orderBy('code')->get();

        return view('home.index', compact('tables'));
    }
}
