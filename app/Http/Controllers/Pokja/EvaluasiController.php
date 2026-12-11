<?php

namespace App\Http\Controllers\Pokja;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\LaporanPkl;
use App\Services\PdfKopService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class EvaluasiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;
        
        $siswas = Siswa::with(['dudi', 'laporan', 'pembimbingSekolah'])
            ->withCount([
                'jurnal as total_jurnal',
                'jurnal as valid_jurnal' => function ($query) {
                    $query->where('status', 'valid');
                },
                'absensi'
            ])
            ->when($search, function($query) use ($search) {
                $query->where('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Calculate some stats for the header
        $totalSiswa = Siswa::count();
        $laporanMasuk = LaporanPkl::count();
        $rataJurnal = Siswa::withCount(['jurnal' => function($q) { $q->where('status', 'valid'); }])->get()->avg('jurnal_count');
        
        return view('pokja.evaluasi.index', compact('siswas', 'totalSiswa', 'laporanMasuk', 'rataJurnal'));
    }

    public function exportPdf(Request $request)
    {
        $search = $request->search;

        $siswas = Siswa::with(['dudi', 'laporan', 'pembimbingSekolah', 'konsentrasiKeahlian'])
            ->withCount([
                'jurnal as total_jurnal',
                'jurnal as valid_jurnal' => fn($q) => $q->where('status', 'valid'),
                'absensi',
            ])
            ->when($search, function ($query) use ($search) {
                $query->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            })
            ->orderBy('kelas')
            ->orderBy('nama_lengkap')
            ->get();

        $totalSiswa = $siswas->count();
        $laporanMasuk = $siswas->filter(fn($s) => $s->laporan !== null)->count();
        $rataJurnal = $totalSiswa > 0 ? round($siswas->avg('valid_jurnal'), 1) : 0;

        $kopData = PdfKopService::getKopData();
        $pdf = Pdf::loadView('pokja.evaluasi.export-pdf', array_merge($kopData, compact(
            'siswas',
            'totalSiswa',
            'laporanMasuk',
            'rataJurnal',
            'search'
        )))->setPaper('a4', 'landscape');

        return $pdf->download('rekap-evaluasi-progres-pkl-' . now()->format('Y-m-d') . '.pdf');
    }

    public function rapor(Siswa $siswa)
    {
        $siswa->load([
            'user',
            'konsentrasiKeahlian.programKeahlian',
            'dudi',
            'pembimbingSekolah',
            'pembimbingSekolahUmum',
            'pembimbingDudi',
            'laporan',
        ]);

        $absensiCounts = $siswa->absensi()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $absensiStats = [
            'hadir' => (int) ($absensiCounts['hadir'] ?? 0),
            'sakit' => (int) ($absensiCounts['sakit'] ?? 0),
            'izin' => (int) ($absensiCounts['izin'] ?? 0),
            'alpha' => (int) ($absensiCounts['alpha'] ?? 0),
            'libur' => (int) ($absensiCounts['libur'] ?? 0),
        ];
        $absensiStats['total'] = array_sum($absensiStats);

        $jurnals = $siswa->jurnal()
            ->with(['kompetensi', 'tujuanPembelajaran'])
            ->orderByDesc('tanggal')
            ->get();

        $totalJurnal = $jurnals->count();
        $validJurnal = $jurnals->filter(fn($j) => $j->approval_status === 'approved' || $j->status === 'valid')->count();
        $rejectedJurnal = $jurnals->filter(fn($j) => $j->isRejected())->count();
        $pendingJurnal = max(0, $totalJurnal - $validJurnal - $rejectedJurnal);

        $jurnalStats = [
            'total' => $totalJurnal,
            'valid' => $validJurnal,
            'pending' => $pendingJurnal,
            'rejected' => $rejectedJurnal,
        ];

        $kopData = PdfKopService::getKopData();
        $pdf = Pdf::loadView('pokja.evaluasi.rapor-pdf', array_merge($kopData, compact(
            'siswa',
            'absensiStats',
            'jurnalStats',
            'jurnals'
        )))->setPaper('a4', 'portrait');

        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $siswa->nis) ?: $siswa->id;

        return $pdf->stream('rapor-evaluasi-pkl-' . $safeNis . '.pdf');
    }
}
