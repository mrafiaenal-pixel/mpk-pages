<?php

namespace App\Http\Controllers;

use App\Models\DailyLife;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DailyLifeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        $dailyLives = DailyLife::where('id_users', $user->id_users)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10);

        $totalAktivitas = DailyLife::where('id_users', $user->id_users)->count();
        $totalRutinitasPositif = DailyLife::where('id_users', $user->id_users)
            ->where('kategori', 'rutinitas_positif')
            ->count();

        return view('admin.daily-life', [
            'dailyLives' => $dailyLives,
            'totalAktivitas' => $totalAktivitas,
            'totalRutinitasPositif' => $totalRutinitasPositif,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:2000',
            'tanggal' => 'required|date',
            'kategori' => ['required', Rule::in(['umum', 'kegiatan', 'rapat', 'piket', 'belajar', 'rutinitas_positif'])],
        ]);

        DailyLife::create([
            'id_users' => Auth::id(),
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'],
            'tanggal' => $validated['tanggal'],
            'kategori' => $validated['kategori'],
        ]);

        return redirect()->route('admin.daily-life.index')
            ->with('success', 'Aktivitas harian berhasil dicatat.');
    }

    public function destroy(DailyLife $dailyLife)
    {
        $user = Auth::user();

        abort_unless((int) $dailyLife->id_users === (int) $user->id_users, 403);

        $dailyLife->delete();

        return redirect()->route('admin.daily-life.index')
            ->with('success', 'Aktivitas harian berhasil dihapus.');
    }
}
