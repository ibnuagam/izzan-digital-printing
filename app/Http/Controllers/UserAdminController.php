<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserAdminController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'role' => ['nullable', Rule::in(['admin', 'manajer', 'pelanggan'])]]);
        $users = User::query()->when($data['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%")))->when($data['role'] ?? null, fn ($q, $role) => $q->where('role', $role))->orderBy('name')->paginate(15)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)], 'phone' => ['nullable', 'string', 'max:30'], 'role' => ['required', Rule::in(['admin', 'manajer', 'pelanggan'])], 'password' => ['nullable', 'string', 'min:12', 'confirmed']]);
        if (blank($data['password'] ?? null)) unset($data['password']);
        $user->update($data);

        return redirect()->route('admin.users.index')->with('status', 'Pengguna berhasil diperbarui.');
    }
}
