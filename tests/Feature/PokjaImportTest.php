<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\KonsentrasiKeahlian;
use App\Models\PembimbingDudi;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PokjaImportTest extends TestCase
{
    use RefreshDatabase;

    private function createPokjaUser(): User
    {
        return User::create([
            'name' => 'Admin Pokja',
            'username' => 'pokja_import_test',
            'email' => 'pokja_import@test.local',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    private function makeXlsxUpload(array $rows, string $filename = 'test.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $colIndex => $value) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValue($colLetter . ($rowIndex + 1), $value);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'pkl_import_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile(
            $tempPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_import_pembimbing_dudi_reads_username_column_and_links_siswa(): void
    {
        $pokja = $this->createPokjaUser();
        $program = ProgramKeahlian::create(['nama' => 'Pengembangan Perangkat Lunak dan Gim', 'kode' => 'PPLG']);
        $kon = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'nama' => 'Rekayasa Perangkat Lunak',
            'kode' => 'RPL',
        ]);
        $dudi = Dudi::create([
            'nama' => 'PT Solusi Digital',
            'alamat' => 'Jl. Merdeka No. 1',
            'kota' => 'Ciamis',
            'konsentrasi_keahlian_id' => $kon->id,
        ]);
        $siswaUser = User::create([
            'name' => 'Siswa Satu',
            'username' => '242510001',
            'email' => 'siswa1@test.local',
            'password' => bcrypt('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'konsentrasi_keahlian_id' => $kon->id,
            'dudi_id' => $dudi->id,
            'nis' => '242510001',
            'nama_lengkap' => 'Siswa Satu',
            'kelas' => 'XII RPL 1',
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2025/2026',
            'status_pkl' => 'sedang_pkl',
        ]);

        $file = $this->makeXlsxUpload([
            ['nama_lengkap', 'username', 'email', 'password', 'jabatan', 'no_hp', 'nama_perusahaan'],
            ['Eko Prasetyo', 'eko.prasetyo', 'eko@dudi.pkl.id', 'pembimbing123', 'Senior Dev', '085712345678', 'PT  Solusi Digital'],
            ['Drs. Budi, M.Pd.', '=IF(A3="","",LOWER(SUBSTITUTE(SUBSTITUTE(SUBSTITUTE(A3," ",""),".",""),",","")))', '=IF(B3="","",B3&"@dudi.pkl.id")', 'pembimbing123', '', '', 'pt solusi digital'],
        ], 'pembimbing_dudi.xlsx');

        $response = $this->actingAs($pokja)
            ->post(route('pokja.pembimbing_dudi.import'), ['file' => $file]);

        $response->assertSessionHas('success');
        $response->assertSessionMissing('import_errors');

        $this->assertDatabaseHas('users', [
            'username' => 'eko.prasetyo',
            'email' => 'eko@dudi.pkl.id',
            'role' => 'pembimbing_dudi',
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'drsbudimpd',
            'email' => 'drsbudimpd@dudi.pkl.id',
            'role' => 'pembimbing_dudi',
        ]);

        $mentor = PembimbingDudi::where('nama_lengkap', 'Eko Prasetyo')->first();
        $this->assertNotNull($mentor);
        $this->assertEquals($dudi->id, $mentor->dudi_id);

        $siswa->refresh();
        $this->assertEquals($mentor->id, $siswa->pembimbing_dudi_id);
    }

    public function test_import_pembimbing_dudi_rejects_in_file_duplicate_username(): void
    {
        $pokja = $this->createPokjaUser();
        $program = ProgramKeahlian::create(['nama' => 'Akuntansi', 'kode' => 'AKL']);
        $kon = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'nama' => 'Akuntansi',
            'kode' => 'AKL',
        ]);
        Dudi::create([
            'nama' => 'BPR Galuh',
            'alamat' => 'Jl. Sudirman',
            'kota' => 'Ciamis',
            'konsentrasi_keahlian_id' => $kon->id,
        ]);

        $file = $this->makeXlsxUpload([
            ['nama_lengkap', 'username', 'email', 'password', 'nama_perusahaan'],
            ['Mentor A', 'mentorsama', 'a@dudi.pkl.id', 'pembimbing123', 'BPR Galuh'],
            ['Mentor B', 'mentorsama', 'b@dudi.pkl.id', 'pembimbing123', 'BPR Galuh'],
        ]);

        $response = $this->actingAs($pokja)
            ->post(route('pokja.pembimbing_dudi.import'), ['file' => $file]);

        $response->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('users', ['username' => 'mentorsama']);
    }

    public function test_import_dudi_preserves_nama_and_no_telepon_headers(): void
    {
        $pokja = $this->createPokjaUser();
        $program = ProgramKeahlian::create(['nama' => 'PPLG', 'kode' => 'PPLG']);
        KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'nama' => 'Rekayasa Perangkat Lunak',
            'kode' => 'RPL',
        ]);

        $file = $this->makeXlsxUpload([
            ['nama', 'bidang_usaha', 'jenis_industri', 'alamat', 'kota', 'no_telepon', 'konsentrasi_keahlian'],
            ['PT Karya Mandiri', 'IT', 'teknologi', 'Jl. Raya Ciamis No. 5', 'Ciamis', '0265123456', 'Rekayasa Perangkat Lunak'],
        ], 'dudi.xlsx');

        $response = $this->actingAs($pokja)
            ->post(route('pokja.dudi.import'), ['file' => $file]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('dudis', [
            'nama' => 'PT Karya Mandiri',
            'no_telepon' => '0265123456',
            'kota' => 'Ciamis',
        ]);
    }

    public function test_import_kaprog_preserves_username_header(): void
    {
        $pokja = $this->createPokjaUser();
        ProgramKeahlian::create(['nama' => 'Pengembangan Perangkat Lunak dan Gim', 'kode' => 'PPLG']);

        $file = $this->makeXlsxUpload([
            ['nama_lengkap', 'username', 'email', 'password', 'program_keahlian'],
            ['Drs. Ahmad Yusuf', 'ahmadyusuf', 'ahmad@smk.sch.id', 'kaprog123', 'Pengembangan Perangkat Lunak dan Gim'],
        ], 'kaprog.xlsx');

        $response = $this->actingAs($pokja)
            ->post(route('pokja.kaprog.import'), ['file' => $file]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'username' => 'ahmadyusuf',
            'role' => 'kaprog',
        ]);
    }

    public function test_import_siswa_still_aliases_username_to_nis(): void
    {
        $pokja = $this->createPokjaUser();
        $program = ProgramKeahlian::create(['nama' => 'PPLG', 'kode' => 'PPLG']);
        $kon = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'nama' => 'Rekayasa Perangkat Lunak',
            'kode' => 'RPL',
        ]);

        $file = $this->makeXlsxUpload([
            ['username', 'nama_lengkap', 'kelas', 'jenis_kelamin', 'konsentrasi_keahlian'],
            ['242599999', 'Budi Siswa', 'XII RPL 1', 'L', 'Rekayasa Perangkat Lunak'],
        ], 'siswa.xlsx');

        $response = $this->actingAs($pokja)
            ->post(route('pokja.siswa.import'), [
                'file' => $file,
                'selected_jurusan' => [$kon->id],
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('siswas', [
            'nis' => '242599999',
            'nama_lengkap' => 'Budi Siswa',
        ]);
    }
}
