<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    /** Daftar log aktivitas (khusus Owner) dengan filter pengguna, modul, aksi, dan tanggal. */
    public function index(Request $request)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak.');
        }

        $query = ActivityLog::with('user');

        foreach (['user_id', 'modul', 'aksi'] as $kolom) {
            if ($request->filled($kolom)) {
                $query->where($kolom, $request->input($kolom));
            }
        }
        if ($request->filled('dari')) {
            $query->whereDate('created_at', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('created_at', '<=', $request->sampai);
        }

        $logs = $query->latest('created_at')->paginate(15)->withQueryString();

        $daftarUser = User::orderBy('name')->get(['id', 'name']);
        $daftarModul = ActivityLog::select('modul')->distinct()->orderBy('modul')->pluck('modul');
        $daftarAksi = ActivityLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        return view('log-aktivitas.index', compact('logs', 'daftarUser', 'daftarModul', 'daftarAksi'));
    }
}