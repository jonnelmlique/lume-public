<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ToolsController extends Controller
{
    /**
     * Display tools page
     */
    public function index()
    {
        return view('tools.index');
    }
}
