<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\KonsentrasiKeahlian;
use App\Models\PembimbingDudi;
use App\Models\PembimbingSekolah;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PokjaPemetaanSearchTest extends TestCase
{
    use RefreshDatabase;

    private function seedPemetaanDataset(): array
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin_pemetaan',
            'email' => 'admin_pemetaan@test.local',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $programMplb = ProgramKeahlian::create(['nama' => 'Manajemen Perkantoran dan Layanan Bisnis', 'kode' => 'MPLB']);
        $programAkl = ProgramKeahlian::create(['nama' => 'Akuntansi dan Keuangan Lembaga', 'kode' => 'AKL']);

        $konMplb = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $programMplb->id,
            'nama' => 'Manajemen Perkantoran',
            'kode' => 'MP',
        ]);
        $konAkl = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $programAkl->id,
            'nama' => 'Akuntansi',
            'kode' => 'AKL',
        ]);

        $dudiDishub = Dudi::create([
            'nama' => 'Dinas Perhubungan Kabupaten Ciamis',
            'alamat' => 'Jl. R.A.A. Kusumahsubrata',
            'kota' => 'Ciamis',
            'konsentrasi_keahlian_id' => $konMplb->id,
        ]);
        $dudiBpr = Dudi::create([
            'nama' => 'BPR Artha Galunggung',
            'alamat' => 'Jl. Ahmad Yani',
            'kota' => 'Tasikmalaya',
            'konsentrasi_keahlian_id' => $konAkl->id,
        ]);

        $psKjUser = User::create([
            'name' => 'Angga Febrian Pratama',
            'username' => 'angga_kj',
            'email' => 'angga@test.local',
            'password' => bcrypt('password123'),
            'role' => 'pembimbing_sekolah',
            'is_active' => true,
        ]);
        $psKj = PembimbingSekolah::create([
            'user_id' => $psKjUser->id,
            'nama_lengkap' => 'Angga Febrian Pratama',
            'konsentrasi_keahlian_id' => $konMplb->id,
            'tipe' => 'kejuruan',
        ]);

        $psUmUser = User::create([
            'name' => 'Nanang Aziz Supriadi',
            'username' => 'nanang_um',
            'email' => 'nanang@test.local',
            'password' => bcrypt('password123'),
            'role' => 'pembimbing_sekolah',
            'is_active' => true,
        ]);
        $psUm = PembimbingSekolah::create([
            'user_id' => $psUmUser->id,
            'nama_lengkap' => 'Nanang Aziz Supriadi',
            'konsentrasi_keahlian_id' => $konMplb->id,
            'tipe' => 'umum',
        ]);

        $psOtherUser = User::create([
            'name' => 'Tita Puspita',
            'username' => 'tita_kj',
            'email' => 'tita@test.local',
            'password' => bcrypt('password123'),
            'role' => 'pembimbing_sekolah',
            'is_active' => true,
        ]);
        $psOther = PembimbingSekolah::create([
            'user_id' => $psOtherUser->id,
            'nama_lengkap' => 'Tita Puspita',
            'konsentrasi_keahlian_id' => $konAkl->id,
            'tipe' => 'kejuruan',
        ]);

        $pdDishubUser = User::create([
            'name' => 'Ee Suhendra',
            'username' => 'ee_suhendra',
            'email' => 'ee@test.local',
            'password' => bcrypt('password123'),
            'role' => 'pembimbing_dudi',
            'is_active' => true,
        ]);
        $pdDishub = PembimbingDudi::create([
            'user_id' => $pdDishubUser->id,
            'dudi_id' => $dudiDishub->id,
            'nama_lengkap' => 'Ee Suhendra',
        ]);

        $pdBprUser = User::create([
            'name' => 'Agus Ismail',
            'username' => 'agus_ismail',
            'email' => 'agus@test.local',
            'password' => bcrypt('password123'),
            'role' => 'pembimbing_dudi',
            'is_active' => true,
        ]);
        $pdBpr = PembimbingDudi::create([
            'user_id' => $pdBprUser->id,
            'dudi_id' => $dudiBpr->id,
            'nama_lengkap' => 'Agus Ismail',
        ]);

        $s1User = User::create([
            'name' => 'Armia Hanifa',
            'username' => '242510400',
            'email' => 'armia@test.local',
            'password' => bcrypt('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $siswa1 = Siswa::create([
            'user_id' => $s1User->id,
            'konsentrasi_keahlian_id' => $konMplb->id,
            'dudi_id' => $dudiDishub->id,
            'pembimbing_sekolah_id' => $psKj->id,
            'pembimbing_sekolah_umum_id' => $psUm->id,
            'pembimbing_dudi_id' => $pdDishub->id,
            'nis' => '242510400',
            'nama_lengkap' => 'Armia Hanifa',
            'kelas' => 'XII MP 1',
            'jenis_kelamin' => 'P',
            'tahun_ajaran' => '2025/2026',
            'status_pkl' => 'sedang_pkl',
        ]);

        $s2User = User::create([
            'name' => 'Budi Santoso',
            'username' => '242510999',
            'email' => 'budi@test.local',
            'password' => bcrypt('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $siswa2 = Siswa::create([
            'user_id' => $s2User->id,
            'konsentrasi_keahlian_id' => $konAkl->id,
            'dudi_id' => $dudiBpr->id,
            'pembimbing_sekolah_id' => $psOther->id,
            'pembimbing_sekolah_umum_id' => null,
            'pembimbing_dudi_id' => $pdBpr->id,
            'nis' => '242510999',
            'nama_lengkap' => 'Budi Santoso',
            'kelas' => 'XII AKL 1',
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2025/2026',
            'status_pkl' => 'sedang_pkl',
        ]);

        return compact('admin', 'konMplb', 'konAkl', 'siswa1', 'siswa2');
    }

    public function test_pemetaan_search_matches_siswa_dudi_and_all_mentors(): void
    {
        $data = $this->seedPemetaanDataset();
        $admin = $data['admin'];

        // 1. Search by Nama Siswa
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', ['search' => 'armia']))
            ->assertOk()
            ->assertSee('Armia Hanifa')
            ->assertDontSee('Budi Santoso');

        // 2. Search by NIS Siswa
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', ['search' => '242510999']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Armia Hanifa');

        // 3. Search by Tempat PKL (DUDI)
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', ['search' => 'dinas perhubungan']))
            ->assertOk()
            ->assertSee('Armia Hanifa')
            ->assertDontSee('Budi Santoso');

        // 4. Search by Pembimbing Sekolah Kejuruan (KJ)
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', ['search' => 'angga febrian']))
            ->assertOk()
            ->assertSee('Armia Hanifa')
            ->assertDontSee('Budi Santoso');

        // 5. Search by Pembimbing Sekolah Umum (UM)
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', ['search' => 'nanang aziz']))
            ->assertOk()
            ->assertSee('Armia Hanifa')
            ->assertDontSee('Budi Santoso');

        // 6. Search by Pembimbing DUDI
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', ['search' => 'agus ismail']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Armia Hanifa');
    }

    public function test_pemetaan_search_respects_status_and_program_filters(): void
    {
        $data = $this->seedPemetaanDataset();
        $admin = $data['admin'];

        // Search DUDI "BPR" + status "lengkap" -> should return empty (Budi has null UM mentor)
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', [
                'search' => 'bpr artha',
                'status' => 'lengkap',
            ]))
            ->assertOk()
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Armia Hanifa');

        // Search DUDI "Dinas Perhubungan" + wrong program -> should return empty
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', [
                'search' => 'dinas perhubungan',
                'konsentrasi_id' => $data['konAkl']->id,
            ]))
            ->assertOk()
            ->assertDontSee('Armia Hanifa');

        // Search DUDI "Dinas Perhubungan" + matching status & program -> returns Armia Hanifa
        $this->actingAs($admin)
            ->get(route('pokja.pemetaan.index', [
                'search' => 'dinas perhubungan',
                'status' => 'lengkap',
                'konsentrasi_id' => $data['konMplb']->id,
            ]))
            ->assertOk()
            ->assertSee('Armia Hanifa')
            ->assertDontSee('Budi Santoso');
    }
}
