<?php

namespace App\Http\Controllers\Pokja;

use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use App\Models\KonsentrasiKeahlian;
use App\Models\Siswa;
use App\Models\LaporanPkl;
use App\Services\PdfKopService;
use Illuminate\Http\Request;

class EvaluasiController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->search);
        $konsentrasiId = $request->input('konsentrasi_keahlian_id');
        $kelas = $request->input('kelas');

        $siswas = Siswa::select(['id', 'konsentrasi_keahlian_id', 'dudi_id', 'pembimbing_sekolah_id', 'nis', 'nama_lengkap', 'kelas', 'created_at'])
            ->with(['dudi:id,nama', 'laporan:id,siswa_id', 'pembimbingSekolah:id,nama_lengkap', 'konsentrasiKeahlian:id,kode,nama'])
            ->withCount([
                'jurnal as total_jurnal',
                'jurnal as valid_jurnal' => function ($query) {
                    $query->where('status', 'valid');
                },
                'absensi'
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when($konsentrasiId && $konsentrasiId !== 'semua', fn($q) => $q->where('konsentrasi_keahlian_id', (int) $konsentrasiId))
            ->when($kelas && $kelas !== 'semua', fn($q) => $q->where('kelas', $kelas))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Single SQL aggregates instead of loading all 600+ Siswa records into memory
        $totalSiswa = Siswa::count();
        $laporanMasuk = LaporanPkl::count();
        $rataJurnal = $totalSiswa > 0 ? round(Jurnal::where('status', 'valid')->count() / $totalSiswa, 1) : 0;

        $concentrations = KonsentrasiKeahlian::orderBy('nama')->get(['id', 'kode', 'nama']);
        $availableClasses = Siswa::whereNotNull('kelas')->where('kelas', '!=', '')->distinct()->orderBy('kelas')->pluck('kelas');

        return view('pokja.evaluasi.index', compact(
            'siswas',
            'totalSiswa',
            'laporanMasuk',
            'rataJurnal',
            'concentrations',
            'availableClasses',
            'konsentrasiId',
            'kelas'
        ));
    }

    public function exportPdf(Request $request)
    {
        $search = trim((string) $request->search);
        $konsentrasiId = $request->input('konsentrasi_keahlian_id');
        $kelas = $request->input('kelas');

        $siswas = Siswa::select(['id', 'konsentrasi_keahlian_id', 'dudi_id', 'pembimbing_sekolah_id', 'nis', 'nama_lengkap', 'kelas'])
            ->with(['dudi:id,nama', 'laporan:id,siswa_id', 'pembimbingSekolah:id,nama_lengkap', 'konsentrasiKeahlian:id,kode'])
            ->withCount([
                'jurnal as total_jurnal',
                'jurnal as valid_jurnal' => fn($q) => $q->where('status', 'valid'),
                'absensi',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when($konsentrasiId && $konsentrasiId !== 'semua', fn($q) => $q->where('konsentrasi_keahlian_id', (int) $konsentrasiId))
            ->when($kelas && $kelas !== 'semua', fn($q) => $q->where('kelas', $kelas))
            ->orderBy('kelas')
            ->orderBy('nama_lengkap')
            ->get();

        $totalSiswa = $siswas->count();
        $laporanMasuk = $siswas->filter(fn($s) => $s->laporan !== null)->count();
        $rataJurnal = $totalSiswa > 0 ? round($siswas->avg('valid_jurnal'), 1) : 0;

        $kopData = PdfKopService::getKopData();
        $payload = array_merge($kopData, compact(
            'siswas',
            'totalSiswa',
            'laporanMasuk',
            'rataJurnal',
            'search'
        ));
        unset($siswas);

        $pdf = PdfKopService::renderPdf('pokja.evaluasi.export-pdf', $payload, 'a4', 'landscape');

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
        $payload = array_merge($kopData, compact(
            'siswa',
            'absensiStats',
            'jurnalStats',
            'jurnals'
        ));

        $pdf = PdfKopService::renderPdf('pokja.evaluasi.rapor-pdf', $payload, 'a4', 'portrait');

        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $siswa->nis) ?: $siswa->id;

        return $pdf->stream('rapor-evaluasi-pkl-' . $safeNis . '.pdf');
    }
}
