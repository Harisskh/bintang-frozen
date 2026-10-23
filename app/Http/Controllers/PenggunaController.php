<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenggunaController extends Controller
{
    /** Daftar pengguna dengan pencarian nama/username dan filter role. */
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('cari')) {
            $keyword = $request->cari;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$keyword}%")->orWhere('username', 'like', "%{$keyword}%"));
        }
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $pengguna = $query->orderBy('role')->orderBy('name')->paginate(10)->withQueryString();

        return view('pengguna.index', compact('pengguna'));
    }

    /** Form tambah pengguna. */
    public function create() { return view('pengguna.create'); }

    /** Simpan pengguna baru; hak akses tambahan hanya berlaku untuk non-Owner. */
    public function store(StoreUserRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'password' => $request->password,
            'role' => $request->role,
            'hak_akses_tambahan' => $request->role === 'owner' ? [] : ($request->hak_akses_tambahan ?? []),
            'is_active' => true,
        ]);

        ActivityLog::catat('Pengguna', 'Tambah', "Menambahkan pengguna {$user->name} ({$user->role})", $user->id);

        return redirect()->route('pengguna.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    /** Form ubah pengguna. */
    public function edit(User $pengguna) { return view('pengguna.edit', compact('pengguna')); }

    /** Simpan perubahan pengguna; role akun yang sedang dipakai tidak bisa diubah, password hanya diganti bila diisi. */
    public function update(UpdateUserRequest $request, User $pengguna)
    {
        $role = $pengguna->id === auth()->id() ? $pengguna->role : $request->role;

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'role' => $role,
            'hak_akses_tambahan' => $role === 'owner' ? [] : ($request->hak_akses_tambahan ?? []),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $pengguna->update($data);

        ActivityLog::catat('Pengguna', 'Ubah', "Memperbarui data pengguna {$pengguna->name} (username: {$pengguna->username}, role: " . ucfirst(str_replace('_', ' ', $role)) . ")", $pengguna->id);

        return redirect()->route('pengguna.index')->with('success', 'Akun berhasil diperbarui.');
    }

    /** Hapus pengguna; bila sudah punya riwayat aktivitas, hanya dinonaktifkan. Akun sendiri tidak bisa dihapus. */
    public function destroy(User $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        $punyaRiwayat = DB::table('sales_orders')->where('user_id', $pengguna->id)->exists()
            || DB::table('sales_orders')->where('assigned_to', $pengguna->id)->exists()
            || DB::table('stock_ins')->where('user_id', $pengguna->id)->exists()
            || DB::table('stock_adjustments')->where('user_id', $pengguna->id)->exists()
            || DB::table('payments')->where('user_id', $pengguna->id)->exists()
            || DB::table('activity_logs')->where('user_id', $pengguna->id)->exists();

        if ($punyaRiwayat) {
            $pengguna->update(['is_active' => false]);
            ActivityLog::catat('Pengguna', 'Nonaktifkan', "Menonaktifkan {$pengguna->name} (gagal dihapus, ada riwayat aktivitas)", $pengguna->id);

            return back()->with('warning', 'Akun tidak dapat dihapus karena memiliki riwayat aktivitas. Akun telah dinonaktifkan.');
        }

        $pengguna->delete();
        ActivityLog::catat('Pengguna', 'Hapus', "Menghapus pengguna {$pengguna->name}", $pengguna->id);

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    /** Aktifkan atau nonaktifkan pengguna (akun sendiri tidak bisa dinonaktifkan). */
    public function toggleStatus(User $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun yang sedang digunakan.');
        }

        $pengguna->update(['is_active' => ! $pengguna->is_active]);

        return back()->with('success', $pengguna->is_active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.');
    }
}