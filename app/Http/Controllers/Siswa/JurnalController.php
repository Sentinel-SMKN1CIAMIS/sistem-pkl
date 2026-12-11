<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Jurnal;
use App\Models\Kompetensi;
use Illuminate\Support\Facades\Storage;

class JurnalController extends Controller
{
    private function requirePkl()
    {
        $siswa = auth()->user()->siswa;
        if (!$siswa || !$siswa->dudi_id) {
            return redirect()->route('siswa.pengajuan_pkl.status')
                ->with('error', 'Anda belum dapat mengakses menu ini. Pastikan pengajuan PKL telah disetujui.');
        }

        if ($siswa->status_pkl === 'belum_mulai') {
            return redirect()->route('siswa.pengajuan_pkl.status')
                ->with('error', 'Tempat PKL Anda sudah disetujui, namun Anda belum bisa mengakses menu ini karena menunggu Tim Pokja memetakan Guru Pembimbing Sekolah.');
        }

        if (!in_array($siswa->status_pkl, ['sedang_pkl', 'selesai'])) {
            return redirect()->route('siswa.pengajuan_pkl.status')
                ->with('error', 'Anda belum dapat mengakses menu ini. Pastikan Surat Pengantar telah di-ACC dan DUDI telah membalas (menerima) Anda.');
        }

        return null;
    }

    public function checkAttendance(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
        ]);

        $siswa = auth()->user()->siswa;
        if (!$siswa) {
            return response()->json(['exists' => false, 'status' => null]);
        }

        $absensi = \App\Models\Absensi::where('siswa_id' . '', $siswa->id)
            ->where('tanggal' . '', $request->tanggal)
            ->first();

        if ($absensi) {
            return response()->json([
                'exists' => true,
                'status' => $absensi->status,
                'waktu_datang' => $absensi->waktu_datang ? \Carbon\Carbon::parse($absensi->waktu_datang)->format('H:i') : null,
                'waktu_pulang' => $absensi->waktu_pulang ? \Carbon\Carbon::parse($absensi->waktu_pulang)->format('H:i') : null,
                'keterangan' => $absensi->keterangan,
                'alasan' => $absensi->alasan,
            ]);
        }

        return response()->json([
            'exists' => false,
            'status' => null,
        ]);
    }

    public function index(Request $request)
    {
        if ($redirect = $this->requirePkl()) return $redirect;

        $siswa = auth()->user()->siswa;
        
        $month = $request->query('month', now()->format('m'));
        $year = $request->query('year', now()->format('Y'));
        
        $currentDate = \Carbon\Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $currentDate->daysInMonth;
        
        $jurnals = Jurnal::where('siswa_id', $siswa->id)
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->with(['kompetensi', 'tujuanPembelajaran'])
            ->get()
            ->keyBy(function($item) {
                return \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d');
            });
            
        $absensis = \App\Models\Absensi::where('siswa_id', $siswa->id)
            ->whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->get()
            ->keyBy(function($item) {
                return \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d');
            });

        $nationalHolidays = \App\Models\HariLiburNasional::whereMonth('tanggal', $month)
            ->whereYear('tanggal', $year)
            ->get()
            ->keyBy(fn($h) => \Carbon\Carbon::parse($h->tanggal)->format('Y-m-d'));
            
        $startDayOfWeek = $currentDate->copy()->startOfMonth()->dayOfWeekIso;
        $calendar = [];
        
        for ($i = 1; $i < $startDayOfWeek; $i++) {
            $calendar[] = [
                'date' => null,
                'is_current_month' => false,
            ];
        }
        
        $today = now()->format('Y-m-d');
        
        $maxBackdateDays = Jurnal::getMaxBackdateDays();
        
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $dateObj = $currentDate->copy()->day($i);
            $dateStr = $dateObj->format('Y-m-d');
            $jurnal = $jurnals->get($dateStr);
            $absensi = $absensis->get($dateStr);
            $nationalHoliday = $nationalHolidays->get($dateStr);
            $isRoutineOff = $siswa->isRoutineDayOff($dateObj);
            
            $diffInDays = \Carbon\Carbon::parse($dateStr)->diffInDays(\Carbon\Carbon::today(), false);
            
            $status = 'belum_diisi';
            if ($jurnal) {
                if ($jurnal->isRejected()) {
                    $status = 'rejected';
                } elseif ($jurnal->approval_status === 'approved' || $jurnal->status === 'valid') {
                    $status = 'approved';
                } else {
                    $status = $jurnal->approval_status ?? 'pending';
                }
            } elseif ($absensi && in_array($absensi->status, ['izin', 'sakit', 'libur'])) {
                $status = 'libur';
            } elseif ($nationalHoliday && (!$absensi || $absensi->status !== 'hadir')) {
                $status = 'libur_nasional';
            } elseif ($isRoutineOff && (!$absensi || $absensi->status !== 'hadir')) {
                $status = 'libur_rutin';
            } elseif ($dateStr > $today) {
                $status = 'akan_datang';
            } elseif ($diffInDays > $maxBackdateDays) {
                $status = 'terlewat';
            }
            
            $calendar[] = [
                'date' => $dateStr,
                'day' => $i,
                'is_current_month' => true,
                'is_today' => $dateStr === $today,
                'is_routine_off' => $isRoutineOff,
                'national_holiday' => $nationalHoliday,
                'status' => $status,
                'jurnal' => $jurnal,
                'absensi' => $absensi,
            ];
        }
        
        $endDayOfWeek = $currentDate->copy()->endOfMonth()->dayOfWeekIso;
        for ($i = $endDayOfWeek; $i < 7; $i++) {
            $calendar[] = [
                'date' => null,
                'is_current_month' => false,
            ];
        }
            
        $hasAbsenToday = \App\Models\Absensi::where('siswa_id', $siswa->id)
            ->where('tanggal', \Carbon\Carbon::today()->toDateString())
            ->exists();
        $isTodayRoutineOff = $siswa->isRoutineDayOff(\Carbon\Carbon::today())
            || \App\Models\HariLiburNasional::findByDate(\Carbon\Carbon::today()) !== null;
            
        $maxBackdateDays = Jurnal::getMaxBackdateDays();
            
        return view('siswa.jurnal.index', compact('calendar', 'currentDate', 'hasAbsenToday', 'isTodayRoutineOff', 'maxBackdateDays'));
    }

    public function create()
    {
        if ($redirect = $this->requirePkl()) return $redirect;

        $siswa = auth()->user()->siswa;
        $today = \Carbon\Carbon::today();

        // Check removed: Students can open the form any day to backfill journals.

        $kompetensis = Kompetensi::where('konsentrasi_keahlian_id', $siswa->konsentrasi_keahlian_id)
            ->orderBy('sort_order', 'asc')
            ->get();
        
        // Get CP/TP master data for dropdown (Tujuan Pembelajaran)
        $tujuanPembelajaran = Kompetensi::where('konsentrasi_keahlian_id', $siswa->konsentrasi_keahlian_id)
            ->whereNotNull('tp')
            ->orderBy('sort_order', 'asc')
            ->get();
        
        // Get max backdate allowed
        $maxBackdateDays = Jurnal::getMaxBackdateDays();
        $minDate = $today->copy()->subDays($maxBackdateDays)->format('Y-m-d');
        $maxDate = $today->format('Y-m-d');
        
        return view('siswa.jurnal.create', compact('kompetensis', 'tujuanPembelajaran', 'minDate', 'maxDate'));
    }

    public function store(Request $request)
    {
        if ($redirect = $this->requirePkl()) return $redirect;

        $request->validate([
            'kompetensi_id' => 'required|exists:kompetensis,id',
            'cp_id'         => 'nullable|exists:kompetensis,id',
            'cp'            => 'nullable|string|max:500',
            'tanggal'       => 'required|date',
            'kegiatan'      => 'required|string',
            'catatan'       => 'nullable|string',
            'foto_cropped'  => 'nullable|string', // Base64 cropped image
        ]);

        $siswa = auth()->user()->siswa;
        $requestDate = \Carbon\Carbon::parse($request->tanggal);

        // Validasi backdate - cek apakah tanggal dalam jangkauan yang diperbolehkan (max 7 hari lalu)
        if (!Jurnal::isDateAllowedForEntry($request->tanggal)) {
            $maxBackdateDays = Jurnal::getMaxBackdateDays();
            return back()->withInput()->with('error', 'Anda hanya dapat mengisi jurnal untuk maksimal ' . $maxBackdateDays . ' hari sebelumnya.');
        }

        // Validasi apakah siswa sudah memiliki jurnal pada tanggal tersebut
        $hasJurnalForDate = Jurnal::where('siswa_id', $siswa->id)
            ->where('tanggal', $request->tanggal)
            ->exists();

        if ($hasJurnalForDate) {
            return back()->withInput()->with('error', 'Anda sudah mengisi jurnal pada tanggal ' . $requestDate->format('d/m/Y') . '. Satu hari hanya boleh 1 jurnal.');
        }

        // Cek status absensi untuk tanggal yang diinput
        $absensi = \App\Models\Absensi::where('siswa_id', $siswa->id)
            ->where('tanggal', $request->tanggal)
            ->first();

        // Block journal creation if status is izin, sakit, or libur
        if ($absensi && in_array($absensi->status, ['izin', 'sakit', 'libur'])) {
            return back()->withInput()->with('error', 'Anda tidak dapat mengisi jurnal pada hari di mana Anda berstatus Izin, Sakit, atau Libur.');
        }

        if (!$absensi) {
            $request->validate([
                'alasan_alpha' => 'required|string|min:10|max:500',
            ], [
                'alasan_alpha.required' => 'Anda wajib mengisi alasan tidak melakukan absensi pada tanggal ini.',
                'alasan_alpha.min' => 'Alasan tidak melakukan absensi minimal 10 karakter.',
            ]);

            \App\Models\Absensi::create([
                'siswa_id' => $siswa->id,
                'tanggal' => $request->tanggal,
                'status' => 'alpha',
                'alasan' => $request->alasan_alpha,
                'approval_status' => 'pending',
            ]);
        } elseif ($absensi->status === 'alpha' && $request->filled('alasan_alpha')) {
            $absensi->update([
                'alasan' => $request->alasan_alpha,
            ]);
        }

        $data = [
            'siswa_id'           => $siswa->id,
            'kompetensi_id'      => $request->kompetensi_id,
            'cp_id'              => $request->cp_id,
            'cp'                 => $request->cp,
            'tanggal'            => $request->tanggal,
            'deskripsi_pekerjaan'=> $request->kegiatan,
            'catatan'            => $request->catatan,
            'status'             => 'pending',
        ];

        // Handle cropped base64 image
        if ($request->filled('foto_cropped')) {
            $imageData = $request->foto_cropped;
            if (!preg_match('/^data:image\/(jpeg|png|jpg);base64,/', $imageData)) {
                return back()->withInput()->with('error', 'Format foto tidak valid. Harus berupa gambar JPEG atau PNG.');
            }
            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $imageData);
            $imageData = str_replace(' ', '+', $imageData);
            $binaryData = base64_decode($imageData);

            // Compress to JPEG 85% using GD if available
            if (extension_loaded('gd') && function_exists('imagecreatefromstring')) {
                $image = @imagecreatefromstring($binaryData);
                if ($image !== false) {
                    ob_start();
                    imagejpeg($image, null, 85);
                    $binaryData = ob_get_clean();
                    imagedestroy($image);
                }
            }

            $fileName = 'jurnal/' . $siswa->id . '_' . time() . '.jpg';
            Storage::disk('public')->put($fileName, $binaryData);
            $data['foto_path'] = $fileName;
        }

        $jurnal = Jurnal::create($data);

        // Notify Mentor Industri
        if ($siswa->pembimbing_dudi_id && $siswa->pembimbingDudi?->user_id) {
            \App\Models\Notifikasi::create([
                'from_user_id' => auth()->id(),
                'to_user_id' => $siswa->pembimbingDudi->user_id,
                'judul' => 'Jurnal Baru dari ' . $siswa->nama_lengkap,
                'pesan' => 'Siswa Anda telah mengirimkan jurnal harian baru untuk tanggal ' . $data['tanggal'],
                'tipe' => 'info'
            ]);
        }

        return redirect()->route('siswa.jurnal.index')->with('success', 'Jurnal berhasil disimpan.');
    }

    public function edit(Jurnal $jurnal)
    {
        if ($redirect = $this->requirePkl()) return $redirect;

        $siswa = auth()->user()->siswa;

        if ($jurnal->siswa_id !== $siswa->id) { abort(403); }
        if (!$jurnal->isEditableByStudent()) {
            return redirect()->route('siswa.jurnal.index')->with('error', 'Jurnal yang sudah disetujui tidak dapat diedit.');
        }

        $kompetensis = Kompetensi::where('konsentrasi_keahlian_id', $siswa->konsentrasi_keahlian_id)
            ->orderBy('sort_order', 'asc')
            ->get();
        $tujuanPembelajaran = Kompetensi::where('konsentrasi_keahlian_id', $siswa->konsentrasi_keahlian_id)
            ->whereNotNull('tp')
            ->orderBy('sort_order', 'asc')
            ->get();

        $today = \Carbon\Carbon::today();
        $maxBackdateDays = Jurnal::getMaxBackdateDays();
        $minDate = $today->copy()->subDays($maxBackdateDays)->format('Y-m-d');
        $jurnalDateStr = \Carbon\Carbon::parse($jurnal->tanggal)->format('Y-m-d');
        if ($jurnalDateStr < $minDate) {
            $minDate = $jurnalDateStr;
        }
        $maxDate = $today->format('Y-m-d');

        return view('siswa.jurnal.edit', compact('jurnal', 'kompetensis', 'tujuanPembelajaran', 'minDate', 'maxDate'));
    }

    public function update(Request $request, Jurnal $jurnal)
    {
        if ($redirect = $this->requirePkl()) return $redirect;

        $siswa = auth()->user()->siswa;

        if ($jurnal->siswa_id !== $siswa->id) { abort(403); }
        if (!$jurnal->isEditableByStudent()) {
            return redirect()->route('siswa.jurnal.index')->with('error', 'Jurnal yang sudah disetujui tidak dapat diedit.');
        }

        $request->validate([
            'kompetensi_id' => 'required|exists:kompetensis,id',
            'cp_id'         => 'nullable|exists:kompetensis,id',
            'cp'            => 'nullable|string|max:500',
            'tanggal'       => 'required|date',
            'kegiatan'      => 'required|string',
            'catatan'       => 'nullable|string',
            'foto_cropped'  => 'nullable|string',
        ]);

        $requestDate = \Carbon\Carbon::parse($request->tanggal);
        $originalDateStr = \Carbon\Carbon::parse($jurnal->tanggal)->format('Y-m-d');
        $isSameDate = $requestDate->format('Y-m-d') === $originalDateStr;

        // Validasi backdate hanya jika siswa mengubah tanggal (revisi jurnal ditolak pada tanggal aslinya tetap diizinkan)
        if (!$isSameDate && !Jurnal::isDateAllowedForEntry($request->tanggal)) {
            $maxBackdateDays = Jurnal::getMaxBackdateDays();
            return back()->withInput()->with('error', 'Anda hanya dapat mengisi jurnal untuk maksimal ' . $maxBackdateDays . ' hari sebelumnya.');
        }

        // Cek tanggal duplikat jika tanggal diubah
        if (!$isSameDate) {
            $hasJurnalForDate = Jurnal::where('siswa_id', $siswa->id)
                ->where('tanggal', $request->tanggal)
                ->exists();

            if ($hasJurnalForDate) {
                return back()->withInput()->with('error', 'Anda sudah mengisi jurnal pada tanggal ' . $requestDate->format('d/m/Y') . '. Satu hari hanya boleh 1 jurnal.');
            }
        }

        // Cek status absensi untuk tanggal yang diinput
        $absensi = \App\Models\Absensi::where('siswa_id' . '', $siswa->id)
            ->where('tanggal' . '', $request->tanggal)
            ->first();

        if (!$absensi) {
            $request->validate([
                'alasan_alpha' => 'required|string|min:10|max:500',
            ], [
                'alasan_alpha.required' => 'Anda wajib mengisi alasan tidak melakukan absensi pada tanggal ini.',
                'alasan_alpha.min' => 'Alasan tidak melakukan absensi minimal 10 karakter.',
            ]);

            \App\Models\Absensi::create([
                'siswa_id' => $siswa->id,
                'tanggal' => $request->tanggal,
                'status' => 'alpha',
                'alasan' => $request->alasan_alpha,
                'approval_status' => 'pending',
            ]);
        } elseif ($absensi->status === 'alpha' && $request->filled('alasan_alpha')) {
            $absensi->update([
                'alasan' => $request->alasan_alpha,
            ]);
        }

        $wasRejected = $jurnal->isRejected();

        $data = [
            'kompetensi_id'      => $request->kompetensi_id,
            'cp_id'              => $request->cp_id,
            'cp'                 => $request->cp,
            'tanggal'            => $request->tanggal,
            'deskripsi_pekerjaan'=> $request->kegiatan,
            'catatan'            => $request->catatan,
        ];

        // Jika siswa merevisi jurnal yang ditolak, kembalikan status ke pending agar bisa diverifikasi ulang
        if ($wasRejected) {
            $data['status'] = 'pending';
            $data['approval_status'] = 'pending';
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }

        if ($request->filled('foto_cropped')) {
            $imageData = $request->foto_cropped;
            if (!preg_match('/^data:image\/(jpeg|png|jpg);base64,/', $imageData)) {
                return back()->withInput()->with('error', 'Format foto tidak valid. Harus berupa gambar JPEG atau PNG.');
            }
            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $imageData);
            $imageData = str_replace(' ', '+', $imageData);
            $binaryData = base64_decode($imageData);

            // Compress to JPEG 85% using GD if available
            if (extension_loaded('gd') && function_exists('imagecreatefromstring')) {
                $image = @imagecreatefromstring($binaryData);
                if ($image !== false) {
                    ob_start();
                    imagejpeg($image, null, 85);
                    $binaryData = ob_get_clean();
                    imagedestroy($image);
                }
            }

            $fileName = 'jurnal/' . $siswa->id . '_' . time() . '.jpg';
            Storage::disk('public')->put($fileName, $binaryData);
            
            if ($jurnal->foto_path) {
                Storage::disk('public')->delete($jurnal->foto_path);
            }
            $data['foto_path'] = $fileName;
        }

        $jurnal->update($data);

        if ($wasRejected) {
            if ($siswa->pembimbingSekolah && $siswa->pembimbingSekolah->user_id) {
                \App\Models\Notifikasi::create([
                    'from_user_id' => auth()->id(),
                    'to_user_id' => $siswa->pembimbingSekolah->user_id,
                    'judul' => 'Revisi Jurnal dari ' . $siswa->nama_lengkap,
                    'pesan' => 'Siswa telah merevisi jurnal yang ditolak untuk tanggal ' . $data['tanggal'] . '. Silakan tinjau kembali.',
                    'tipe' => 'info',
                    'is_read' => false,
                ]);
            }

            return redirect()->route('siswa.jurnal.index')->with('success', 'Revisi jurnal berhasil dikirim ulang untuk diverifikasi.');
        }

        return redirect()->route('siswa.jurnal.index')->with('success', 'Jurnal berhasil diperbarui.');
    }

    public function destroy(Jurnal $jurnal)
    {
        if ($jurnal->siswa_id !== auth()->user()->siswa->id) { abort(403); }
        if ($jurnal->status !== 'pending') { 
            return back()->with('error', 'Jurnal yang sudah diproses tidak dapat dihapus.');
        }

        if ($jurnal->foto_path) {
            Storage::disk('public')->delete($jurnal->foto_path);
        }

        $jurnal->delete();
        return redirect()->route('siswa.jurnal.index')->with('success', 'Jurnal berhasil dihapus.');
    }
}
