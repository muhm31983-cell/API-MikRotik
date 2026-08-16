@extends('layouts.app')

@section('title', 'User Management - NOC System')
@section('title_header', 'Manajemen Pengguna & Peran Hak Akses (RBAC)')

@section('content')
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-white">Daftar Pengguna Sistem NOC</h2>
        <p class="text-xs text-slate-400">Pengaturan peran akun: Super Admin, Admin, Operator, & Viewer</p>
    </div>
    <button onclick="document.getElementById('createUserModal').classList.remove('hidden')" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center">
        <i class="fa-solid fa-user-plus mr-1.5"></i> Tambah User Baru
    </button>
</div>

<!-- Table Users -->
<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-950 text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <th class="py-3.5 px-6">Nama User</th>
                    <th class="py-3.5 px-4">Email</th>
                    <th class="py-3.5 px-4">Peran (Role)</th>
                    <th class="py-3.5 px-4">Status Akun</th>
                    <th class="py-3.5 px-4">Terakhir Login</th>
                    <th class="py-3.5 px-6 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                @foreach($users as $usr)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-6 font-bold text-white flex items-center space-x-3">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($usr->name) }}&background=0891b2&color=fff" class="w-8 h-8 rounded-full border border-slate-700" alt="Avatar">
                            <span>{{ $usr->name }}</span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-cyan-400">{{ $usr->email }}</td>
                        <td class="py-3.5 px-4">
                            @if($usr->hasRole('super-admin'))
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-purple-500/20 text-purple-400 border border-purple-500/30">Super Admin</span>
                            @elseif($usr->hasRole('admin'))
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-cyan-500/20 text-cyan-400 border border-cyan-500/30">Admin</span>
                            @elseif($usr->hasRole('operator'))
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-amber-500/20 text-amber-400 border border-amber-500/30">Operator</span>
                            @elseif($usr->hasRole('viewer'))
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-blue-500/20 text-blue-400 border border-blue-500/30">Viewer</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase bg-slate-500/20 text-slate-300 border border-slate-500/30">{{ $usr->role->name ?? 'User' }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($usr->status)
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-bold text-[10px]">AKTIF</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-400 font-bold text-[10px]">NONAKTIF</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-500">{{ $usr->last_login_at ? $usr->last_login_at->format('d/m/Y H:i') : '-' }}</td>
                        <td class="py-3.5 px-6 text-center flex items-center justify-center space-x-2">
                            <button onclick="openEditModal({{ json_encode($usr) }})" class="p-1 text-slate-400 hover:text-cyan-400 transition" title="Edit User">
                                <i class="fa-solid fa-user-pen"></i>
                            </button>
                            @if($usr->id !== auth()->id())
                                <form action="{{ route('users.destroy', $usr->id) }}" method="POST" onsubmit="return confirm('Hapus user ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 text-slate-400 hover:text-rose-400 transition" title="Hapus User">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span class="text-slate-500 text-[10px] font-semibold">(Self)</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $users->links() }}
        </div>
    @endif
</div>

<!-- Modal Create User -->
<div id="createUserModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm {{ $errors->any() && !old('_method') ? '' : 'hidden' }} flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-white text-sm">Tambah User Baru</h3>
            <button onclick="document.getElementById('createUserModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white focus:border-cyan-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Email Address *</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-mono focus:border-cyan-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Password *</label>
                <input type="password" name="password" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-mono focus:border-cyan-400 focus:outline-none" placeholder="••••••••">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Peran (Role) *</label>
                <select name="role_id" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white focus:border-cyan-400 focus:outline-none">
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" {{ old('role_id') == $r->id ? 'selected' : '' }}>{{ $r->name }} — {{ $r->description }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Status Akun *</label>
                <select name="status" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white focus:border-cyan-400 focus:outline-none">
                    <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('createUserModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl font-bold transition">Batal</button>
                <button type="submit" class="px-4 py-2 bg-cyan-600 hover:bg-cyan-500 text-white rounded-xl font-bold shadow-md transition">Simpan User</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit User -->
<div id="editUserModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-white text-sm">Edit User</h3>
            <button onclick="document.getElementById('editUserModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="editUserForm" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Nama Lengkap *</label>
                <input type="text" name="name" id="edit-name" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-semibold">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Email Address *</label>
                <input type="email" name="email" id="edit-email" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-mono font-semibold">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Password (Kosongkan jika tidak diubah)</label>
                <input type="password" name="password" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-mono" placeholder="••••••••">
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Peran (Role) *</label>
                <select name="role_id" id="edit-role" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-semibold">
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}">{{ $r->name }} — {{ $r->description }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-slate-300 uppercase font-semibold mb-1">Status Akun *</label>
                <select name="status" id="edit-status" required class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-white font-semibold">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')" class="px-4 py-2 bg-slate-800 text-slate-300 rounded-xl font-bold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-cyan-600 text-white rounded-xl font-bold shadow-md">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openEditModal(user) {
        document.getElementById('edit-name').value = user.name;
        document.getElementById('edit-email').value = user.email;
        document.getElementById('edit-role').value = user.role_id;
        document.getElementById('edit-status').value = user.status ? '1' : '0';
        
        // Update form action dynamically
        document.getElementById('editUserForm').action = '/users/' + user.id;
        
        // Show modal
        document.getElementById('editUserModal').classList.remove('hidden');
    }
</script>
@endpush
