<?php

namespace App\Http\Controllers;

use App\Domains\Identity\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->user()->can('gestionar usuarios')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $users = User::with('roles')
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('id')
            ->get();

        return response()->json($users);
    }

    public function show(Request $request, $id)
    {
        if (! $request->user()->can('gestionar usuarios')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $user = User::with('roles')
            ->where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        return response()->json($user);
    }

    public function update(Request $request, $id)
    {
        if (! $request->user()->can('gestionar usuarios')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $user = User::where('tenant_id', $request->user()->tenant_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'role' => ['sometimes', 'required', Rule::in(['Admin', 'Soporte', 'Usuario Final'])],
        ]);

        $updateData = [];
        if (array_key_exists('name', $validated)) {
            $updateData['name'] = $validated['name'];
        }
        if (array_key_exists('last_name', $validated)) {
            $updateData['last_name'] = $validated['last_name'];
        }
        if (array_key_exists('email', $validated)) {
            $updateData['email'] = $validated['email'];
        }
        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        if (! empty($updateData)) {
            $user->update($updateData);
        }

        if (! empty($validated['role'])) {
            $user->syncRoles([$validated['role']]);
        }

        return response()->json($user->load('roles'));
    }

    public function agents(Request $request)
    {
        if (! $request->user()->hasRole(['Soporte', 'Admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $agents = User::role(['Soporte', 'Admin'])
            ->where('tenant_id', $request->user()->tenant_id)
            ->select(['id', 'name', 'email'])
            ->orderBy('name')
            ->get();

        return response()->json($agents);
    }
}
