<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\KonsentrasiKeahlian;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomCalendarAndLocaleTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $siswaUser;

    protected function setUp(): void
    {
        parent::setUp();

        $program = ProgramKeahlian::create([
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
        ]);

        $konsentrasi = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'durasi_pkl_bulan' => 4,
        ]);

        $dudi = Dudi::create([
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'nama' => 'PT Uji Kalender',
            'alamat' => 'Jl. Ciamis No. 1',
            'kota' => 'Ciamis',
            'is_active' => true,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin_cal',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $this->siswaUser = User::create([
            'name' => 'Siswa Uji',
            'username' => 'siswa_cal',
            'password' => bcrypt('password123'),
            'role' => 'siswa',
            'force_password_change' => false,
        ]);

        Siswa::create([
            'user_id' => $this->siswaUser->id,
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'dudi_id' => $dudi->id,
            'nis' => '99887766',
            'nama_lengkap' => 'Siswa Uji',
            'kelas' => 'XII RPL 1',
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2026/2027',
            'status_pkl' => 'sedang_pkl',
        ]);
    }

    public function test_carbon_locale_is_indonesian(): void
    {
        $this->assertSame('id', Carbon::getLocale());
        $date = Carbon::parse('2026-12-11');
        $this->assertSame('Jumat, 11 Desember 2026', $date->isoFormat('dddd, D MMMM YYYY'));
    }

    public function test_custom_indonesian_calendar_assets_and_jurnal_view_render_properly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00'));

        $jurnalRes = $this->actingAs($this->siswaUser)
            ->get(route('siswa.jurnal.index', ['month' => '12', 'year' => '2026']));

        $jurnalRes->assertOk()
            ->assertSee('Desember 2026', false)
            ->assertSee('Bulan Ini', false)
            ->assertSee('Hari Ini', false)
            ->assertSee('window.MasPklCalendar', false)
            ->assertSee('Januari', false);

        $hariLiburRes = $this->actingAs($this->superAdmin)
            ->get(route('pokja.hari_libur.index'));

        $hariLiburRes->assertOk()
            ->assertSee('window.MasPklCalendar', false)
            ->assertSee('mas-cal-popover', false);

        $logsRes = $this->actingAs($this->superAdmin)
            ->get(route('admin.logs.index'));

        $logsRes->assertOk()
            ->assertSee('window.MasPklCalendar', false)
            ->assertSee('Des 2026', false);
    }
}
