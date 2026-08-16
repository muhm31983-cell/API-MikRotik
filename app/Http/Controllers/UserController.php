<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->orderBy('name', 'asc')->paginate(15);
        $roles = Role::all();

        return view('users.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role_id'  => ['required', 'exists:roles,id'],
            'status'   => ['required', 'in:0,1'],
        ], [
            'name.required'     => 'Nama user wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email ini sudah terdaftar oleh pengguna lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 6 karakter.',
            'role_id.required'  => 'Pilih peran (role) untuk user.',
            'role_id.exists'    => 'Peran yang dipilih tidak valid.',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id'  => $validated['role_id'],
            'status'   => (bool) $validated['status'],
        ]);

        AuditLog::log('CREATE_USER', 'Users', null, null, ['user_name' => $user->name, 'email' => $user->email]);

        return redirect()->route('users.index')->with('success', "User '{$user->name}' berhasil dibuat.");
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role_id'  => ['required', 'exists:roles,id'],
            'status'   => ['required', 'in:0,1'],
        ], [
            'name.required'     => 'Nama user wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email ini sudah terdaftar oleh pengguna lain.',
            'password.min'      => 'Password minimal 6 karakter jika ingin diubah.',
            'role_id.required'  => 'Pilih peran (role) untuk user.',
            'role_id.exists'    => 'Peran yang dipilih tidak valid.',
        ]);

        $before = $user->toArray();

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->role_id = $validated['role_id'];
        $user->status = (bool) $validated['status'];
        $user->save();

        AuditLog::log('UPDATE_USER', 'Users', null, $before, $user->toArray());

        return redirect()->route('users.index')->with('success', "Data user '{$user->name}' diperbarui.");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->name;
        $user->delete();

        AuditLog::log('DELETE_USER', 'Users', null, ['name' => $name]);

        return redirect()->route('users.index')->with('success', "User '{$name}' telah dihapus.");
    }
}
