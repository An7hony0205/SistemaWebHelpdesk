<?php

namespace App\Http\Controllers;

use App\Domains\Administration\Status;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function index()
    {
        return response()->json(Status::all());
    }

    public function show($id)
    {
        return response()->json(Status::findOrFail($id));
    }
}
