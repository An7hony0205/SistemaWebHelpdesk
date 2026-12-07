<?php

namespace App\Http\Controllers;

use App\Domains\Administration\Priority;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    public function index()
    {
        return response()->json(Priority::orderBy('level')->get());
    }

    public function show($id)
    {
        return response()->json(Priority::findOrFail($id));
    }
}
