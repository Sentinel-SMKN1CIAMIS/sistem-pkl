<?php

namespace Tests\Feature;

use App\Models\Dudi;
use App\Models\Notifikasi;
use App\Models\PembimbingDudi;
use App\Models\PembimbingSekolah;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Pesan;
use App\Models\ProgramKeahlian;
use App\Models\KonsentrasiKeahlian;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesanTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_can_see_and_read_messages_from_pokja_or_other_senders()
    {
        $prog = ProgramKeahlian::create(['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak']);
        $konsentrasi = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $prog->id,
            'kode' => 'RPL',
            'nama' => 'Rekayasa Perangkat Lunak',
            'durasi_pkl_bulan' => 6,
        ]);

        $siswaUser = User::factory()->create([
            'role' => 'siswa',
            'force_password_change' => false,
        ]);

        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'nama_lengkap' => 'Test Siswa',
            'nis' => '123456',
            'kelas' => 'XII RPL 1',
            'konsentrasi_keahlian_id' => $konsentrasi->id,
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2025/2026',
        ]);

        $pokjaUser = User::factory()->create([
            'role' => 'pokja',
            'name' => 'Ketua Pokja',
        ]);

        // Send unread message from Pokja to Siswa
        $pesan = Pesan::create([
            'from_user_id' => $pokjaUser->id,
            'to_user_id' => $siswaUser->id,
            'isi' => 'Pengumuman Penting untuk Siswa',
            'dibaca_at' => null,
        ]);

        // 1. Check student index sees Pokja in contact list
        $response = $this->actingAs($siswaUser)->get(route('pesan.index'));
        $response->assertStatus(200);
        $response->assertSee('Ketua Pokja');
        $response->assertSee('Pengumuman Penting untuk Siswa');

        // 2. Open chat thread with Pokja
        $showResponse = $this->actingAs($siswaUser)->get(route('pesan.show', $pokjaUser));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Pengumuman Penting untuk Siswa');

        // 3. Verify message is marked as read in database
        $pesan->refresh();
        $this->assertNotNull($pesan->dibaca_at);

        // 4. Verify unread count is now 0
        $unreadCount = Pesan::where('to_user_id', $siswaUser->id)->whereNull('dibaca_at')->count();
        $this->assertEquals(0, $unreadCount);
    }

    public function test_pembimbing_sekolah_broadcast_only_reaches_mentored_students_not_super_admin_or_other_roles(): void
    {
        $prog = ProgramKeahlian::create(['kode' => 'MPLB', 'nama' => 'MPLB']);
        $kon = KonsentrasiKeahlian::create(['program_keahlian_id' => $prog->id, 'kode' => 'MP', 'nama' => 'MP']);

        $superAdmin = User::factory()->create(['role' => 'super_admin', 'name' => 'Super Admin', 'is_active' => true]);
        $kaprog = User::factory()->create(['role' => 'kaprog', 'name' => 'Kaprog MP', 'is_active' => true]);

        $guruUser = User::factory()->create(['role' => 'pembimbing_sekolah', 'name' => 'Angga Febrian', 'is_active' => true]);
        $guru = PembimbingSekolah::create(['user_id' => $guruUser->id, 'nama_lengkap' => 'Angga Febrian', 'konsentrasi_keahlian_id' => $kon->id]);

        $siswaKjUser = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa KJ', 'is_active' => true]);
        Siswa::create([
            'user_id' => $siswaKjUser->id,
            'pembimbing_sekolah_id' => $guru->id,
            'konsentrasi_keahlian_id' => $kon->id,
            'nis' => '242510401',
            'nama_lengkap' => 'Siswa KJ',
            'kelas' => 'XII MP 1',
            'jenis_kelamin' => 'P',
            'tahun_ajaran' => '2025/2026',
        ]);

        $siswaUmUser = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa UM', 'is_active' => true]);
        Siswa::create([
            'user_id' => $siswaUmUser->id,
            'pembimbing_sekolah_umum_id' => $guru->id,
            'konsentrasi_keahlian_id' => $kon->id,
            'nis' => '242510402',
            'nama_lengkap' => 'Siswa UM',
            'kelas' => 'XII MP 1',
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2025/2026',
        ]);

        $otherSiswaUser = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Lain', 'is_active' => true]);
        Siswa::create([
            'user_id' => $otherSiswaUser->id,
            'konsentrasi_keahlian_id' => $kon->id,
            'nis' => '242510403',
            'nama_lengkap' => 'Siswa Lain',
            'kelas' => 'XII MP 2',
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2025/2026',
        ]);

        // Simulate previous broadcast/chat history from Super Admin & Kaprog to Angga
        Pesan::create(['from_user_id' => $superAdmin->id, 'to_user_id' => $guruUser->id, 'isi' => 'Halo Bapak/Ibu & Siswa', 'is_broadcast' => true]);
        Pesan::create(['from_user_id' => $kaprog->id, 'to_user_id' => $guruUser->id, 'isi' => 'Koordinasi pembimbing']);

        $mockPush = \Mockery::mock(WebPushService::class);
        $mockPush->shouldReceive('sendToUsers')
            ->once()
            ->withArgs(function (array $recipientIds) use ($siswaKjUser, $siswaUmUser, $superAdmin, $kaprog, $otherSiswaUser) {
                sort($recipientIds);
                $expected = [$siswaKjUser->id, $siswaUmUser->id];
                sort($expected);
                return $recipientIds === $expected
                    && !in_array($superAdmin->id, $recipientIds, true)
                    && !in_array($kaprog->id, $recipientIds, true)
                    && !in_array($otherSiswaUser->id, $recipientIds, true);
            })
            ->andReturn(['sent' => 2, 'failed' => 0, 'expired' => 0]);
        $this->app->instance(WebPushService::class, $mockPush);

        // Modal text for teacher accurately reflects mentored students
        $this->actingAs($guruUser)->get(route('pesan.index'))
            ->assertOk()
            ->assertSee('semua siswa bimbingan Anda', false);

        // Broadcast from Pembimbing Sekolah
        $this->actingAs($guruUser)->post(route('pesan.broadcast'), [
            'isi' => 'Assalamualaikum anak2, mohon jurnal dilengkapi foto dokumentasi.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('pesans', ['from_user_id' => $guruUser->id, 'to_user_id' => $siswaKjUser->id, 'is_broadcast' => true]);
        $this->assertDatabaseHas('pesans', ['from_user_id' => $guruUser->id, 'to_user_id' => $siswaUmUser->id, 'is_broadcast' => true]);
        $this->assertDatabaseMissing('pesans', ['from_user_id' => $guruUser->id, 'to_user_id' => $superAdmin->id, 'is_broadcast' => true]);
        $this->assertDatabaseMissing('pesans', ['from_user_id' => $guruUser->id, 'to_user_id' => $kaprog->id, 'is_broadcast' => true]);
        $this->assertDatabaseMissing('pesans', ['from_user_id' => $guruUser->id, 'to_user_id' => $otherSiswaUser->id, 'is_broadcast' => true]);
    }

    public function test_duplicate_broadcast_within_cooldown_is_ignored_and_dudi_mentor_only_reaches_own_dudi_students(): void
    {
        $prog = ProgramKeahlian::create(['kode' => 'PPLG', 'nama' => 'PPLG']);
        $kon = KonsentrasiKeahlian::create(['program_keahlian_id' => $prog->id, 'kode' => 'RPL', 'nama' => 'RPL']);
        $dudi = Dudi::create(['nama' => 'PT Digital Ciamis', 'alamat' => 'Jl. Sudirman', 'kota' => 'Ciamis', 'konsentrasi_keahlian_id' => $kon->id]);

        $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $mentorUser = User::factory()->create(['role' => 'pembimbing_dudi', 'is_active' => true]);
        PembimbingDudi::create(['user_id' => $mentorUser->id, 'dudi_id' => $dudi->id, 'nama_lengkap' => 'Mentor DUDI']);

        $studentUser = User::factory()->create(['role' => 'siswa', 'is_active' => true]);
        Siswa::create([
            'user_id' => $studentUser->id,
            'dudi_id' => $dudi->id,
            'konsentrasi_keahlian_id' => $kon->id,
            'nis' => '242510500',
            'nama_lengkap' => 'Siswa DUDI',
            'kelas' => 'XII RPL 1',
            'jenis_kelamin' => 'L',
            'tahun_ajaran' => '2025/2026',
        ]);

        // Super Admin chatted mentor previously
        Pesan::create(['from_user_id' => $superAdmin->id, 'to_user_id' => $mentorUser->id, 'isi' => 'Halo mentor', 'is_broadcast' => true]);

        $mockPush = \Mockery::mock(WebPushService::class);
        $mockPush->shouldReceive('sendToUsers')->once()->andReturn(['sent' => 1, 'failed' => 0, 'expired' => 0]);
        $this->app->instance(WebPushService::class, $mockPush);

        // Submit twice rapidly (simulating double-click)
        $this->actingAs($mentorUser)->post(route('pesan.broadcast'), ['isi' => 'Besok masuk jam 08.00'])->assertSessionHas('success');
        $this->actingAs($mentorUser)->post(route('pesan.broadcast'), ['isi' => 'Besok masuk jam 08.00'])->assertSessionHas('success');

        // Only 1 broadcast message sent to student, and 0 to Super Admin
        $this->assertEquals(1, Pesan::where('from_user_id', $mentorUser->id)->where('to_user_id', $studentUser->id)->where('is_broadcast', true)->count());
        $this->assertEquals(0, Pesan::where('from_user_id', $mentorUser->id)->where('to_user_id', $superAdmin->id)->where('is_broadcast', true)->count());

        // Student cannot send broadcast directly
        $this->actingAs($studentUser)->post(route('pesan.broadcast'), ['isi' => 'Spam'])->assertStatus(403);
    }
}