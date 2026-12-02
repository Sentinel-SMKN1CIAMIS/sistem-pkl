<?php

namespace Tests\Feature;

use App\Http\Controllers\Siswa\JurnalAiAssistantController;
use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\HariLiburNasional;
use App\Models\Jurnal;
use App\Models\Kompetensi;
use App\Models\KonsentrasiKeahlian;
use App\Models\PembimbingSekolah;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\User;
use App\Services\SmartAttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmartAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $targetUser;
    private Siswa $targetSiswa;
    private User $regularUser;
    private Siswa $regularSiswa;
    private Dudi $dudi;
    private Kompetensi $kompetensi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        config([
            'services.groq.key' => 'gsk_test_mock_key',
            'services.groq.model' => 'qwen/qwen3.8-27b',
            'services.groq.whitelist_nis' => '242510648',
        ]);

        $program = ProgramKeahlian::create([
            'kode' => 'RPL',
            'nama' => 'Pengembangan Perangkat Lunak',
        ]);

        $konsentrasi = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'durasi_pkl_bulan' => 6,
        ]);

        $this->dudi = Dudi::create([
            'nama' => 'PT Teknologi Ciamis Mandiri',
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'kota' => 'Ciamis',
            'alamat' => 'Jl. Tentara Pelajar No. 10',
            'latitude' => -7.327500,
            'longitude' => 108.355200,
            'is_active' => true,
        ]);

        $this->kompetensi = Kompetensi::create([
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'nama' => 'Penerapan Hard Skills',
            'tp' => '1. Menerapkan pengujian antarmuka aplikasi',
            'kategori' => 'teknis',
            'cp' => 'Mampu menerapkan kompetensi teknis pada pekerjaan sesuai POS.',
            'deskripsi' => 'Pengujian antarmuka aplikasi',
        ]);

        $guruUser = User::create([
            'name' => 'Guru Pembimbing',
            'username' => '198501012010011003',
            'password' => bcrypt('password'),
            'role' => 'pembimbing_sekolah',
            'is_active' => true,
        ]);

        $guru = PembimbingSekolah::create([
            'user_id' => $guruUser->id,
            'nama_lengkap' => 'Guru Pembimbing',
        ]);

        $allowedNis = JurnalAiAssistantController::getAllowedNis();

        $this->targetUser = User::create([
            'name' => 'Zidny Siswa',
            'username' => $allowedNis,
            'password' => bcrypt('password'),
            'role' => 'siswa',
            'is_active' => true,
            'force_password_change' => false,
        ]);

        $this->targetSiswa = Siswa::create([
            'user_id' => $this->targetUser->id,
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'dudi_id' => $this->dudi->id,
            'pembimbing_sekolah_id' => $guru->id,
            'nis' => $allowedNis,
            'nama_lengkap' => 'Zidny Siswa',
            'kelas' => 'XII RPL 1',
            'tahun_ajaran' => '2024/2025',
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
            'status_pkl' => 'sedang_pkl',
        ]);

        $this->regularUser = User::create([
            'name' => 'Siswa Lain',
            'username' => '242510999',
            'password' => bcrypt('password'),
            'role' => 'siswa',
            'is_active' => true,
            'force_password_change' => false,
        ]);

        $this->regularSiswa = Siswa::create([
            'user_id' => $this->regularUser->id,
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'dudi_id' => $this->dudi->id,
            'pembimbing_sekolah_id' => $guru->id,
            'nis' => '242510999',
            'nama_lengkap' => 'Siswa Lain',
            'kelas' => 'XII RPL 2',
            'tahun_ajaran' => '2024/2025',
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567892',
            'status_pkl' => 'sedang_pkl',
        ]);
    }

    public function test_clock_in_creates_attendance_for_whitelisted_student(): void
    {
        $service = app(SmartAttendanceService::class);
        $mondayMorning = Carbon::parse('2026-11-23 08:00:00'); // Monday

        $result = $service->clockIn($this->targetSiswa, $mondayMorning);

        $this->assertEquals('success', $result['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-23',
            'status' => 'hadir',
            'approval_status' => 'approved',
            'waktu_datang' => '08:00:00',
        ]);

        $absensi = Absensi::where('siswa_id', $this->targetSiswa->id)->first();
        $this->assertNotNull($absensi->latitude);
        $this->assertNotNull($absensi->longitude);
        $this->assertNotNull($absensi->ttd_siswa_path);
        Storage::disk('public')->assertExists($absensi->ttd_siswa_path);
    }

    public function test_weekend_automatically_marks_approved_libur_and_skips_attendance_unless_forced(): void
    {
        $service = app(SmartAttendanceService::class);
        $sundayMorning = Carbon::parse('2026-11-22 08:00:00'); // Sunday
        $saturdayAfternoon = Carbon::parse('2026-11-28 17:00:00'); // Saturday

        // Sunday morning via processAuto -> creates ONE approved 'libur' record, zero journals
        $result = $service->processAuto($this->targetSiswa, $sundayMorning, force: false);
        $this->assertEquals('success', $result['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-22',
            'status' => 'libur',
            'approval_status' => 'approved',
            'waktu_datang' => null,
            'waktu_pulang' => null,
        ]);
        $this->assertSame(0, Jurnal::where('siswa_id', $this->targetSiswa->id)->count());

        // Subsequent cron run on the same Sunday skips cleanly without duplicating
        $secondRun = $service->clockIn($this->targetSiswa, $sundayMorning->copy()->addMinutes(15), force: false);
        $this->assertEquals('skipped', $secondRun['status']);
        $this->assertSame(1, Absensi::where('siswa_id', $this->targetSiswa->id)->whereDate('tanggal', '2026-11-22')->count());

        // Saturday via clockOut -> also marks 'libur', does not clock out or generate AI journal
        $satResult = $service->clockOut($this->targetSiswa, $saturdayAfternoon, withAutoJournal: true, force: false);
        $this->assertEquals('success', $satResult['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-28',
            'status' => 'libur',
            'approval_status' => 'approved',
        ]);
        $this->assertSame(0, Jurnal::where('siswa_id', $this->targetSiswa->id)->count());

        // When forced on an unrecorded weekend date, explicit manual clockIn still works
        $otherSunday = Carbon::parse('2026-11-29 08:00:00');
        $resultForced = $service->clockIn($this->targetSiswa, $otherSunday, force: true);
        $this->assertEquals('success', $resultForced['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-29',
            'status' => 'hadir',
        ]);
    }

    public function test_national_holiday_on_weekday_automatically_marks_approved_libur(): void
    {
        $holidayDate = Carbon::parse('2026-11-25 08:00:00'); // Wednesday
        HariLiburNasional::create([
            'tanggal' => '2026-11-25',
            'nama' => 'Hari Guru Nasional',
            'keterangan' => 'Libur nasional',
        ]);

        $service = app(SmartAttendanceService::class);
        $result = $service->processAuto($this->targetSiswa, $holidayDate, force: false);

        $this->assertEquals('success', $result['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-25',
            'status' => 'libur',
            'approval_status' => 'approved',
            'alasan' => 'Libur Nasional: Hari Guru Nasional',
        ]);
        $this->assertSame(0, Jurnal::where('siswa_id', $this->targetSiswa->id)->count());
    }

    public function test_clock_out_updates_time_and_creates_ai_journal(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'kegiatan' => 'Implementasi API dan Uji Coba Form',
                                'catatan' => 'Sore ini berhasil menyelesaikan integrasi API dan melakukan uji coba pada form input data.',
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(SmartAttendanceService::class);
        $workDay = Carbon::parse('2026-11-23 08:02:00');

        // Clock in first
        $service->clockIn($this->targetSiswa, $workDay);

        // Clock out at 17:00
        $evening = Carbon::parse('2026-11-23 17:00:00');
        $result = $service->clockOut($this->targetSiswa, $evening, withAutoJournal: true);

        $this->assertEquals('success', $result['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-23',
            'waktu_pulang' => '17:00:00',
        ]);

        $this->assertDatabaseHas('jurnals', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => '2026-11-23',
            'deskripsi_pekerjaan' => 'Implementasi API dan Uji Coba Form',
            'status' => 'pending',
        ]);
    }

    public function test_clock_out_skips_if_student_did_not_clock_in(): void
    {
        $service = app(SmartAttendanceService::class);
        $workDay = Carbon::parse('2026-11-23 17:00:00');

        $result = $service->clockOut($this->targetSiswa, $workDay);

        $this->assertEquals('skipped', $result['status']);
        $this->assertStringContainsString('belum melakukan absen masuk', $result['message']);
    }

    public function test_artisan_command_pkl_smart_attendance(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'kegiatan' => 'Otomasi Pengujian Aplikasi',
                                'catatan' => 'Mengerjakan script otomasi untuk pengujian fungsional modul absensi.',
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('pkl:smart-attendance', [
            '--action' => 'in',
            '--force' => true,
        ])->assertExitCode(0);

        $today = Carbon::today()->toDateString();
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => $today,
            'status' => 'hadir',
        ]);

        $this->artisan('pkl:smart-attendance', [
            '--action' => 'out',
            '--force' => true,
        ])->assertExitCode(0);

        $absensi = Absensi::where('siswa_id', $this->targetSiswa->id)->where('tanggal', $today)->first();
        $this->assertNotNull($absensi->waktu_pulang);
    }

    public function test_web_smart_trigger_forbidden_for_regular_student(): void
    {
        $response = $this->actingAs($this->regularUser)
            ->postJson(route('siswa.absensi.smart-trigger'), [
                'action' => 'in',
            ]);

        $response->assertStatus(403);
    }

    public function test_web_smart_trigger_allowed_for_target_student(): void
    {
        $response = $this->actingAs($this->targetUser)
            ->postJson(route('siswa.absensi.smart-trigger'), [
                'action' => 'in',
                'force' => true,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }

    public function test_process_auto_uses_randomized_morning_window_and_exact_17_00_checkout(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'kegiatan' => 'Pengembangan Modul Aplikasi',
                            'catatan' => 'Menyelesaikan implementasi fitur harian dengan baik.',
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $service = app(SmartAttendanceService::class);

        // Verify randomized times across 10 weekdays stay within 07:45..08:05 and vary
        $times = [];
        for ($d = 1; $d <= 10; $d++) {
            $date = Carbon::parse('2026-12-01')->addDays($d);
            $t = $service->resolveDailyClockInTime($this->targetSiswa, $date);
            $this->assertGreaterThanOrEqual('07:45', $t);
            $this->assertLessThanOrEqual('08:05', $t);
            $times[] = $t;
        }
        $this->assertGreaterThan(1, count(array_unique($times)));

        // Pick a weekday whose target is > 07:45 to verify waiting before target and clocking in at target
        $workDate = Carbon::parse('2026-12-02');
        $targetTime = $service->resolveDailyClockInTime($this->targetSiswa, $workDate);
        if ($targetTime > '07:45') {
            $beforeTarget = Carbon::parse($workDate->toDateString() . ' ' . $targetTime)->subMinute();
            $waitRes = $service->processAuto($this->targetSiswa, $beforeTarget, force: false);
            $this->assertEquals('skipped', $waitRes['status']);
            $this->assertDatabaseMissing('absensis', [
                'siswa_id' => $this->targetSiswa->id,
                'tanggal' => $workDate->toDateString(),
            ]);
        }

        // At target time -> clocks in
        $atTarget = Carbon::parse($workDate->toDateString() . ' ' . $targetTime);
        $inRes = $service->processAuto($this->targetSiswa, $atTarget, force: false);
        $this->assertEquals('success', $inRes['status']);

        // At 16:55 -> must NOT clock out yet (exact 17:00 start)
        $beforeFive = Carbon::parse($workDate->toDateString() . ' 16:55:00');
        $earlyOut = $service->processAuto($this->targetSiswa, $beforeFive, force: false);
        $this->assertEquals('skipped', $earlyOut['status']);

        // At 17:00 -> clocks out cleanly
        $atFive = Carbon::parse($workDate->toDateString() . ' 17:00:00');
        $outRes = $service->processAuto($this->targetSiswa, $atFive, force: false);
        $this->assertEquals('success', $outRes['status']);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->targetSiswa->id,
            'tanggal' => $workDate->toDateString(),
            'waktu_pulang' => '17:00:00',
        ]);
    }
}
