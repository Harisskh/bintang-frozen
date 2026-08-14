<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak.');
        }

        $query = ActivityLog::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('modul')) {
            $query->where('modul', $request->modul);
        }

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->aksi);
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