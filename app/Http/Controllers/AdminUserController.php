<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

// KAN-56: Kelola pengguna (lihat, ganti role, hapus)
class AdminUserController extends Controller
{
    public const ROLE = ['tenant' => 'Penyewa', 'admin' => 'Admin', 'field_worker' => 'Petugas Lapangan'];

    public function index(Request $request)
    {
        $query = User::withCount('appointments');

        if ($request->filled('q')) {
            $kata = '%' . $request->q . '%';
            $query->where(function ($q) use ($kata) {
                $q->where('name', 'like', $kata)->orWhere('email', 'like', $kata)->orWhere('phone', 'like', $kata);
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('name')->get();
        $roles = self::ROLE;

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate(['role' => 'required|in:' . implode(',', array_keys(self::ROLE))]);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Kamu tidak bisa mengubah role akunmu sendiri.');
        }

        $user->forceFill(['role' => $request->role])->save();

        return back()->with('success', 'Role ' . $user->name . ' diubah menjadi ' . self::ROLE[$request->role] . '.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }

        if ($user->appointments()->exists() || $user->handoverChecklists()->exists()) {
            return back()->with('error', $user->name . ' sudah punya riwayat booking/serah-terima dan tidak bisa dihapus.');
        }

        $user->delete();

        return back()->with('success', 'Pengguna dihapus.');
    }
}