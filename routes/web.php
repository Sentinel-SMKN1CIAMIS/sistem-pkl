<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/sitemap.xml', function () {
    $path = public_path('sitemap.xml');
    if (!file_exists($path)) {
        abort(404);
    }
    return response()->file($path, ['Content-Type' => 'text/xml']);
});

Route::get('/maintenance', [\App\Http\Controllers\Admin\MaintenanceController::class, 'showMaintenancePage'])->name('maintenance');

// Secret-protected HTTP Cron endpoint (for cron-job.org / ISPConfig URL Cron)
Route::get('/cron/run', [\App\Http\Controllers\CronController::class, 'run'])
    ->middleware('throttle:10,1')
    ->name('cron.run');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    // [SECURITY FIX CRIT-02] Rate limit: max 5 percobaan login per menit per IP
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
    
    // Register Pembimbing DUDI Routes
    Route::get('/register-pembimbing-dudi', [\App\Http\Controllers\Auth\RegisterPembimbingDudiController::class, 'showRegistrationForm'])->name('register.pembimbing_dudi.show');
    // [SECURITY] Rate limit registrasi publik: max 3 percobaan per menit
    Route::post('/register-pembimbing-dudi', [\App\Http\Controllers\Auth\RegisterPembimbingDudiController::class, 'register'])->middleware('throttle:3,1')->name('register.pembimbing_dudi.store');
});

// Force Change Password Routes - Available during auth but guest on this specific route
Route::get('/auth/change-password', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'show'])
    ->middleware('auth')
    ->name('auth.change-password.show');
Route::patch('/auth/change-password', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'update'])
    ->middleware('auth')
    ->name('auth.change-password.update');

Route::middleware(['auth', 'force.password.change'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    
    // Redirects to correct dashboard based on role
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/workspace', [\App\Http\Controllers\WorkspaceController::class, 'select'])->name('workspace.select');
    Route::post('/workspace/switch', [\App\Http\Controllers\WorkspaceController::class, 'switch'])->name('workspace.switch');
    Route::get('/pokja/activity-feed', [\App\Http\Controllers\WorkspaceController::class, 'activityFeed'])
        ->middleware('role:pokja,super_admin')
        ->name('pokja.activity-feed');
    
    // Siswa Routes
    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('jurnal/export/preview', [\App\Http\Controllers\Siswa\JurnalExportController::class, 'preview'])->name('jurnal.export-preview');
        Route::get('jurnal/export', [\App\Http\Controllers\Siswa\JurnalExportController::class, 'export'])->name('jurnal.export');
        Route::get('jurnal/portofolio', [\App\Http\Controllers\Siswa\JurnalExportController::class, 'portofolio'])->name('jurnal.portofolio');
        Route::get('jurnal/sertifikat', [\App\Http\Controllers\Siswa\JurnalExportController::class, 'sertifikat'])->name('jurnal.sertifikat');
        Route::get('jurnal/check-attendance', [\App\Http\Controllers\Siswa\JurnalController::class, 'checkAttendance'])->name('jurnal.check-attendance');
        Route::post('jurnal/ai-assist', [\App\Http\Controllers\Siswa\JurnalAiAssistantController::class, 'generate'])->name('jurnal.ai-assist');
        Route::resource('jurnal', \App\Http\Controllers\Siswa\JurnalController::class);
        Route::get('absensi', [\App\Http\Controllers\Siswa\AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('absensi/clock-in', [\App\Http\Controllers\Siswa\AbsensiController::class, 'clockIn'])->name('absensi.clock-in');
        Route::post('absensi/clock-out', [\App\Http\Controllers\Siswa\AbsensiController::class, 'clockOut'])->name('absensi.clock-out');
        Route::post('absensi/request-early-leave', [\App\Http\Controllers\Siswa\AbsensiController::class, 'requestEarlyLeave'])->name('absensi.request-early-leave');
        Route::post('absensi/submit-absence-request', [\App\Http\Controllers\Siswa\AbsensiController::class, 'submitAbsenceRequest'])->name('absensi.submit-absence-request');
        Route::post('absensi/smart-trigger', [\App\Http\Controllers\Siswa\JurnalAiAssistantController::class, 'triggerAttendance'])->name('absensi.smart-trigger');
        Route::get('laporan', [\App\Http\Controllers\Siswa\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/export', [\App\Http\Controllers\Siswa\LaporanController::class, 'export'])->name('laporan.export');
        Route::post('laporan', [\App\Http\Controllers\Siswa\LaporanController::class, 'store'])->name('laporan.store');
        Route::get('panduan', [\App\Http\Controllers\Siswa\PanduanController::class, 'index'])->name('panduan.index');
        Route::get('profile', [\App\Http\Controllers\Siswa\ProfileController::class, 'index'])->name('profile.index');
        Route::patch('profile', [\App\Http\Controllers\Siswa\ProfileController::class, 'update'])->name('profile.update');
        Route::post('profile/update-lokasi-dudi', [\App\Http\Controllers\Siswa\ProfileController::class, 'updateLokasiDudi'])->name('profile.update-lokasi-dudi');
        Route::post('profile/reminder-settings', [\App\Http\Controllers\Siswa\ProfileController::class, 'updateReminderSettings'])->name('profile.reminder-settings');
        Route::get('bantuan', [\App\Http\Controllers\Siswa\BantuanController::class, 'index'])->name('bantuan.index');

        // Pengajuan PKL
        Route::get('pengajuan-pkl', [\App\Http\Controllers\Siswa\PengajuanPklController::class, 'create'])->name('pengajuan_pkl.create');
        Route::post('pengajuan-pkl', [\App\Http\Controllers\Siswa\PengajuanPklController::class, 'store'])->name('pengajuan_pkl.store');
        Route::get('pengajuan-pkl/status', [\App\Http\Controllers\Siswa\PengajuanPklController::class, 'status'])->name('pengajuan_pkl.status');
        Route::get('pengajuan-pkl/print', [\App\Http\Controllers\Siswa\PengajuanPklController::class, 'print'])->name('pengajuan_pkl.print');
        Route::post('pengajuan-pkl/upload-bukti', [\App\Http\Controllers\Siswa\PengajuanPklController::class, 'uploadBukti'])->name('pengajuan_pkl.upload_bukti');
        Route::get('pengajuan-pkl/pembimbing', [\App\Http\Controllers\Siswa\PengajuanPklController::class, 'getPembimbing'])->name('pengajuan_pkl.pembimbing');
    });

    // Verification Routes (Review by Mentors)
    Route::middleware('role:pembimbing_sekolah')->prefix('pembimbing_sekolah')->name('pembimbing_sekolah.')->group(function () {
        Route::post('bulk-acc', [DashboardController::class, 'bulkAcc'])->name('bulk_acc');
        Route::get('siswa', [\App\Http\Controllers\PembimbingSekolah\SiswaController::class, 'index'])->name('siswa.index');
        Route::post('siswa/remind-all', [\App\Http\Controllers\PembimbingSekolah\SiswaController::class, 'remindAll'])->name('siswa.remind_all');
        Route::post('siswa/{siswa}/remind', [\App\Http\Controllers\PembimbingSekolah\SiswaController::class, 'remind'])->name('siswa.remind');
        Route::put('siswa/{siswa}/change-password', [\App\Http\Controllers\PembimbingSekolah\SiswaController::class, 'changePassword'])->name('siswa.change_password');
        Route::get('jurnal', [\App\Http\Controllers\PembimbingSekolah\JurnalController::class, 'index'])->name('jurnal.index');
        Route::patch('jurnal/{jurnal}', [\App\Http\Controllers\PembimbingSekolah\JurnalController::class, 'update'])->name('jurnal.update');
        Route::post('jurnal/{jurnal}/approve', [\App\Http\Controllers\PembimbingSekolah\JurnalController::class, 'approve'])->name('jurnal.approve');
        Route::post('jurnal/{jurnal}/reject', [\App\Http\Controllers\PembimbingSekolah\JurnalController::class, 'reject'])->name('jurnal.reject');
        Route::get('absensi', [\App\Http\Controllers\PembimbingSekolah\AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('absensi/store-manual', [\App\Http\Controllers\PembimbingSekolah\AbsensiController::class, 'storeManual'])->name('absensi.store-manual');
        Route::get('absensi/export', [\App\Http\Controllers\PembimbingSekolah\AbsensiController::class, 'export'])->name('absensi.export');
        Route::get('absensi/approval', [\App\Http\Controllers\PembimbingSekolah\AbsensiApprovalController::class, 'index'])->name('absensi.approval.index');
        Route::patch('absensi/{absensi}/approve', [\App\Http\Controllers\PembimbingSekolah\AbsensiApprovalController::class, 'approve'])->name('absensi.approve');
        Route::patch('absensi/{absensi}/reject', [\App\Http\Controllers\PembimbingSekolah\AbsensiApprovalController::class, 'reject'])->name('absensi.reject');

        Route::get('laporan', [\App\Http\Controllers\PembimbingSekolah\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/{laporan}/export', [\App\Http\Controllers\PembimbingSekolah\LaporanController::class, 'export'])->name('laporan.export');
        Route::patch('laporan/{laporan}', [\App\Http\Controllers\PembimbingSekolah\LaporanController::class, 'update'])->name('laporan.update');
        Route::get('profile', [\App\Http\Controllers\PembimbingSekolah\ProfileController::class, 'index'])->name('profile.index');
        Route::patch('profile', [\App\Http\Controllers\PembimbingSekolah\ProfileController::class, 'update'])->name('profile.update');
        Route::get('dudi-mentor', [\App\Http\Controllers\PembimbingSekolah\DudiMentorController::class, 'index'])->name('dudi_mentor.index');
        Route::post('dudi-mentor', [\App\Http\Controllers\PembimbingSekolah\DudiMentorController::class, 'store'])->name('dudi_mentor.store');
        Route::get('kunjungan', [\App\Http\Controllers\PembimbingSekolah\KunjunganMonitoringController::class, 'index'])->name('kunjungan.index');
        Route::get('kunjungan/export-pdf', [\App\Http\Controllers\PembimbingSekolah\KunjunganMonitoringController::class, 'exportPdf'])->name('kunjungan.export_pdf');
        Route::post('kunjungan', [\App\Http\Controllers\PembimbingSekolah\KunjunganMonitoringController::class, 'store'])->name('kunjungan.store');
        Route::delete('kunjungan/{kunjungan}', [\App\Http\Controllers\PembimbingSekolah\KunjunganMonitoringController::class, 'destroy'])->name('kunjungan.destroy');
    });

    Route::middleware('role:pembimbing_dudi')->prefix('pembimbing_dudi')->name('pembimbing_dudi.')->group(function () {
        Route::get('siswa', [\App\Http\Controllers\PembimbingDudi\SiswaController::class, 'index'])->name('siswa.index');
        Route::get('jurnal', [\App\Http\Controllers\PembimbingDudi\JurnalController::class, 'index'])->name('jurnal.index');
        Route::post('jurnal/bulk-approve', [\App\Http\Controllers\PembimbingDudi\JurnalController::class, 'bulkApprove'])->name('jurnal.bulk-approve');
        Route::patch('jurnal/{jurnal}', [\App\Http\Controllers\PembimbingDudi\JurnalController::class, 'update'])->name('jurnal.update');
        Route::get('absensi', [\App\Http\Controllers\PembimbingDudi\AbsensiController::class, 'index'])->name('absensi.index');
        Route::get('absensi/export-pdf', [\App\Http\Controllers\PembimbingDudi\AbsensiController::class, 'exportPdf'])->name('absensi.export_pdf');
        Route::patch('absensi/{absensi}/approve-early-leave', [\App\Http\Controllers\PembimbingDudi\AbsensiController::class, 'approveEarlyLeave'])->name('absensi.approve-early-leave');
        Route::patch('absensi/{absensi}/reject-early-leave', [\App\Http\Controllers\PembimbingDudi\AbsensiController::class, 'rejectEarlyLeave'])->name('absensi.reject-early-leave');
        Route::get('feedback', [\App\Http\Controllers\PembimbingDudi\FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('feedback/create', [\App\Http\Controllers\PembimbingDudi\FeedbackController::class, 'create'])->name('feedback.create');
        Route::post('feedback', [\App\Http\Controllers\PembimbingDudi\FeedbackController::class, 'store'])->name('feedback.store');
        Route::get('profile', [\App\Http\Controllers\PembimbingDudi\ProfileController::class, 'index'])->name('profile.index');
        Route::patch('profile', [\App\Http\Controllers\PembimbingDudi\ProfileController::class, 'update'])->name('profile.update');
    });
    
    // Kaprog Routes
    Route::middleware('role:kaprog')->prefix('kaprog')->name('kaprog.')->group(function () {
        Route::get('laporan/export', [\App\Http\Controllers\KaprogController::class, 'export'])->name('laporan.export');
        Route::get('laporan', [\App\Http\Controllers\KaprogController::class, 'index'])->name('laporan.index');
        
        // Data DUDI (Read-Only)
        Route::get('dudi', [\App\Http\Controllers\DudiController::class, 'index'])->name('dudi.index');

        // Monitoring Pembimbing & Monitoring Siswa Langsung (View Only)
        Route::get('monitoring', [\App\Http\Controllers\Kaprog\MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('monitoring/export-pdf', [\App\Http\Controllers\Kaprog\MonitoringController::class, 'exportPdf'])->name('monitoring.export_pdf');
        Route::get('monitoring/{pembimbingSekolah}', [\App\Http\Controllers\Kaprog\MonitoringController::class, 'show'])->name('monitoring.show');
        Route::get('monitoring-siswa', [\App\Http\Controllers\Kaprog\MonitoringSiswaController::class, 'index'])->name('monitoring_siswa.index');
        Route::get('monitoring-siswa/export-pdf', [\App\Http\Controllers\Kaprog\MonitoringSiswaController::class, 'exportPdf'])->name('monitoring_siswa.export_pdf');
        Route::get('monitoring-siswa/{siswa}', [\App\Http\Controllers\Kaprog\MonitoringSiswaController::class, 'show'])->name('monitoring_siswa.show');
        Route::get('rekap-kehadiran', [\App\Http\Controllers\Kaprog\RekapKehadiranController::class, 'index'])->name('rekap_kehadiran.index');
        Route::get('rekap-kehadiran/export-pdf', [\App\Http\Controllers\Kaprog\RekapKehadiranController::class, 'exportPdf'])->name('rekap_kehadiran.export_pdf');
        
        // Pengajuan PKL
        Route::get('pengajuan-pkl', [\App\Http\Controllers\Kaprog\PengajuanPklController::class, 'index'])->name('pengajuan_pkl.index');
        Route::patch('pengajuan-pkl/{pengajuanPkl}', [\App\Http\Controllers\Kaprog\PengajuanPklController::class, 'update'])->name('pengajuan_pkl.update');
        Route::delete('pengajuan-pkl/clear-all', [\App\Http\Controllers\Kaprog\PengajuanPklController::class, 'clearAll'])->name('pengajuan_pkl.clear_all');
        Route::delete('pengajuan-pkl/bulk-destroy', [\App\Http\Controllers\Kaprog\PengajuanPklController::class, 'bulkDestroy'])->name('pengajuan_pkl.bulk_destroy');
        Route::delete('pengajuan-pkl/{pengajuanPkl}', [\App\Http\Controllers\Kaprog\PengajuanPklController::class, 'destroy'])->name('pengajuan_pkl.destroy');
    });

    // Shared Map Routes - Accessible by Pokja, Kaprog, Pembimbing Sekolah, Kepala Sekolah
    Route::middleware('role:pokja,kaprog,pembimbing_sekolah,super_admin,kepala_sekolah')->group(function () {
        Route::get('peta-dudi', [\App\Http\Controllers\Pokja\PemetaanController::class, 'maps'])->name('shared.pemetaan.maps');
        Route::get('peta-dudi/data', [\App\Http\Controllers\Pokja\PemetaanController::class, 'mapsData'])->name('shared.pemetaan.maps.data');
    });

    // Rekap Kunjungan Monitoring Lapangan - Pokja, Super Admin, Kepala Sekolah, Kaprog
    Route::middleware('role:pokja,kaprog,super_admin,kepala_sekolah')->group(function () {
        Route::get('pokja/kunjungan-monitoring', [\App\Http\Controllers\Pokja\KunjunganMonitoringController::class, 'index'])->name('pokja.kunjungan.index');
        Route::get('pokja/kunjungan-monitoring/export-pdf', [\App\Http\Controllers\Pokja\KunjunganMonitoringController::class, 'exportPdf'])->name('pokja.kunjungan.export_pdf');
    });

    // Broadcast Pengingat Siswa Berisiko (Early Warning) - Pokja, Super Admin, Kepsek, Kaprog, Pembimbing Sekolah
    Route::middleware('role:pokja,super_admin,kepala_sekolah,kaprog,pembimbing_sekolah')->group(function () {
        Route::post('early-warning/broadcast', [\App\Http\Controllers\EarlyWarningBroadcastController::class, 'send'])->name('early_warning.broadcast');
    });

    // Tanggal Merah Nasional & Broadcast Pengumuman - Pokja, Super Admin, Kepala Sekolah
    Route::middleware('role:pokja,super_admin,kepala_sekolah')->prefix('pokja')->name('pokja.')->group(function () {
        Route::get('hari-libur', [\App\Http\Controllers\Pokja\HariLiburNasionalController::class, 'index'])->name('hari_libur.index');
        Route::post('hari-libur', [\App\Http\Controllers\Pokja\HariLiburNasionalController::class, 'store'])->name('hari_libur.store');
        Route::delete('hari-libur/{hariLibur}', [\App\Http\Controllers\Pokja\HariLiburNasionalController::class, 'destroy'])->name('hari_libur.destroy');

        Route::get('pengumuman', [\App\Http\Controllers\Pokja\PengumumanController::class, 'index'])->name('pengumuman.index');
        Route::post('pengumuman', [\App\Http\Controllers\Pokja\PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::patch('pengumuman/{pengumuman}/toggle', [\App\Http\Controllers\Pokja\PengumumanController::class, 'toggle'])->name('pengumuman.toggle');
        Route::delete('pengumuman/{pengumuman}', [\App\Http\Controllers\Pokja\PengumumanController::class, 'destroy'])->name('pengumuman.destroy');
    });

    // General Auth Routes
    Route::get('notifikasi', [\App\Http\Controllers\NotifikasiController::class, 'index'])->name('notifications.index');
    Route::get('notifikasi/poll', [\App\Http\Controllers\NotifikasiController::class, 'poll'])->name('notifications.poll');
    Route::patch('notifikasi/{notifikasi}/read', [\App\Http\Controllers\NotifikasiController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('notifikasi/read-all', [\App\Http\Controllers\NotifikasiController::class, 'readAll'])->name('notifications.read_all');
    Route::delete('notifikasi/clear-all', [\App\Http\Controllers\NotifikasiController::class, 'clearAll'])->name('notifications.clear_all');
    Route::delete('notifikasi/{notifikasi}', [\App\Http\Controllers\NotifikasiController::class, 'destroy'])->name('notifications.destroy');
    Route::post('push/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
    Route::post('push/unsubscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::get('panduan-interaktif', [\App\Http\Controllers\PanduanInteraktifController::class, 'index'])->name('panduan.interaktif');

    // Pesan (Chat) Routes
    Route::get('pesan', [\App\Http\Controllers\PesanController::class, 'index'])->name('pesan.index');
    Route::get('pesan/search', [\App\Http\Controllers\PesanController::class, 'search'])->name('pesan.search');
    Route::get('pesan/broadcast', [\App\Http\Controllers\PesanController::class, 'index'])->name('pesan.broadcast.form');
    Route::post('pesan/broadcast', [\App\Http\Controllers\PesanController::class, 'broadcast'])->name('pesan.broadcast');
    Route::get('pesan/{user}', [\App\Http\Controllers\PesanController::class, 'show'])->name('pesan.show');
    Route::post('pesan/{user}', [\App\Http\Controllers\PesanController::class, 'store'])->name('pesan.store');
    Route::get('pesan/{user}/poll', [\App\Http\Controllers\PesanController::class, 'poll'])->name('pesan.poll');

    // Shared Admin Routes (Super Admin, Pokja, Kepala Sekolah)
    Route::middleware(['role:super_admin,pokja,kepala_sekolah', 'view-only'])->prefix('admin')->name('admin.')->group(function () {
        Route::post('program_keahlian/bulk-destroy', [\App\Http\Controllers\ProgramKeahlianController::class, 'bulkDestroy'])->name('program_keahlian.bulk-destroy');
        Route::post('program_keahlian/reorder', [\App\Http\Controllers\ProgramKeahlianController::class, 'reorder'])->name('program_keahlian.reorder');
        Route::resource('program_keahlian', \App\Http\Controllers\ProgramKeahlianController::class);
        Route::post('konsentrasi_keahlian/bulk-destroy', [\App\Http\Controllers\KonsentrasiKeahlianController::class, 'bulkDestroy'])->name('konsentrasi_keahlian.bulk-destroy');
        Route::post('konsentrasi_keahlian/reorder', [\App\Http\Controllers\KonsentrasiKeahlianController::class, 'reorder'])->name('konsentrasi_keahlian.reorder');
        Route::resource('konsentrasi_keahlian', \App\Http\Controllers\KonsentrasiKeahlianController::class);
    });

    // Super Admin Routes
    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::post('kompetensi/bulk-destroy', [\App\Http\Controllers\KompetensiController::class, 'bulkDestroy'])->name('kompetensi.bulk-destroy');
        Route::resource('kompetensi', \App\Http\Controllers\KompetensiController::class);
        Route::post('panduan/bulk-destroy', [\App\Http\Controllers\Admin\BukuPanduanController::class, 'bulkDestroy'])->name('panduan.bulk-destroy');
        Route::resource('panduan', \App\Http\Controllers\Admin\BukuPanduanController::class);
        Route::post('users/bulk-destroy', [\App\Http\Controllers\Admin\UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        Route::put('pembimbing-dudi/{pembimbing_dudi}/password', [\App\Http\Controllers\PembimbingDudiController::class, 'updatePassword'])
            ->name('pembimbing_dudi.password.update');
        Route::post('pokja-groups/bulk-destroy', [\App\Http\Controllers\Admin\PokjaGroupController::class, 'bulkDestroy'])->name('pokja-groups.bulk-destroy');
        Route::resource('pokja-groups', \App\Http\Controllers\Admin\PokjaGroupController::class);
        Route::post('pokja-groups/{pokjaGroup}/add-member', [\App\Http\Controllers\Admin\PokjaGroupController::class, 'addMember'])->name('pokja-groups.add-member');
        Route::post('pokja-groups/{pokjaGroup}/remove-member', [\App\Http\Controllers\Admin\PokjaGroupController::class, 'removeMember'])->name('pokja-groups.remove-member');
        Route::get('maintenance', [\App\Http\Controllers\Admin\MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::post('maintenance', [\App\Http\Controllers\Admin\MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::get('logs', [\App\Http\Controllers\Admin\AuditController::class, 'index'])->name('logs.index');
        Route::get('config', [\App\Http\Controllers\Admin\ConfigController::class, 'index'])->name('config.index');
        Route::post('config', [\App\Http\Controllers\Admin\ConfigController::class, 'update'])->name('config.update');
        Route::get('config/backup', [\App\Http\Controllers\Admin\ConfigController::class, 'backup'])->name('config.backup');
        Route::get('config/download-backup/{filename}', [\App\Http\Controllers\Admin\ConfigController::class, 'downloadBackup'])->name('config.download-backup');
        Route::delete('config/delete-backup/{filename}', [\App\Http\Controllers\Admin\ConfigController::class, 'deleteBackup'])->name('config.delete-backup');
        Route::post('config/wipe', [\App\Http\Controllers\Admin\ConfigController::class, 'wipe'])->name('config.wipe');
        Route::post('config/import-pemetaan', [\App\Http\Controllers\Admin\ConfigController::class, 'importPemetaan'])->name('config.import-pemetaan');
        Route::get('custom-report', [\App\Http\Controllers\Report\CustomReportController::class, 'index'])->name('custom_report.index');
        Route::post('custom-report/export', [\App\Http\Controllers\Report\CustomReportController::class, 'export'])->name('custom_report.export');
    });

    // Pokja Routes - with group membership check
    Route::middleware(['role:pokja,super_admin,kepala_sekolah', 'pokja-group', 'view-only'])->prefix('pokja')->name('pokja.')->group(function () {
        Route::get('kompetensi/import-pdf', [\App\Http\Controllers\Pokja\KompetensiController::class, 'showImportPdfForm'])->name('kompetensi.import-pdf.form');
        Route::post('kompetensi/import-pdf/parse', [\App\Http\Controllers\Pokja\KompetensiController::class, 'parseImportPdf'])->name('kompetensi.import-pdf.parse');
        Route::get('kompetensi/import-pdf/parse', function() {
            return redirect()->route('pokja.kompetensi.import-pdf.form');
        });
        Route::get('kompetensi/import-pdf/preview', [\App\Http\Controllers\Pokja\KompetensiController::class, 'showImportPdfPreview'])->name('kompetensi.import-pdf.preview');
        Route::post('kompetensi/import-pdf/store', [\App\Http\Controllers\Pokja\KompetensiController::class, 'storeImportPdf'])->name('kompetensi.import-pdf.store');
        Route::post('kompetensi/reorder', [\App\Http\Controllers\Pokja\KompetensiController::class, 'reorder'])->name('kompetensi.reorder');
        Route::post('kompetensi/bulk-destroy', [\App\Http\Controllers\Pokja\KompetensiController::class, 'bulkDestroy'])->name('kompetensi.bulk_destroy');
        Route::resource('kompetensi', \App\Http\Controllers\Pokja\KompetensiController::class);
        Route::post('siswa/bulk-destroy', [\App\Http\Controllers\SiswaController::class, 'bulkDestroy'])->name('siswa.bulk_destroy');
        Route::post('siswa/reset-passwords', [\App\Http\Controllers\SiswaController::class, 'resetAllPasswords'])->name('siswa.reset-passwords');
        Route::post('siswa/{siswa}/reset-password', [\App\Http\Controllers\SiswaController::class, 'resetPassword'])->name('siswa.reset-password');
        Route::resource('siswa', \App\Http\Controllers\SiswaController::class);
        
        // Pengajuan PKL validation by Pokja
        Route::get('pengajuan-pkl', [\App\Http\Controllers\Pokja\PengajuanPklController::class, 'index'])->name('pengajuan_pkl.index');
        Route::post('pengajuan-pkl/{pengajuanPkl}/validasi', [\App\Http\Controllers\Pokja\PengajuanPklController::class, 'validasi'])->name('pengajuan_pkl.validasi');
        Route::delete('pengajuan-pkl/clear-all', [\App\Http\Controllers\Pokja\PengajuanPklController::class, 'clearAll'])->name('pengajuan_pkl.clear_all');
        Route::delete('pengajuan-pkl/bulk-destroy', [\App\Http\Controllers\Pokja\PengajuanPklController::class, 'bulkDestroy'])->name('pengajuan_pkl.bulk_destroy');
        Route::delete('pengajuan-pkl/{pengajuanPkl}', [\App\Http\Controllers\Pokja\PengajuanPklController::class, 'destroy'])->name('pengajuan_pkl.destroy');
        Route::post('dudi/bulk-destroy', [\App\Http\Controllers\DudiController::class, 'bulkDestroy'])->name('dudi.bulk_destroy');
        Route::resource('dudi', \App\Http\Controllers\DudiController::class);
        Route::post('pembimbing_sekolah/bulk-destroy', [\App\Http\Controllers\PembimbingSekolahController::class, 'bulkDestroy'])->name('pembimbing_sekolah.bulk_destroy');
        Route::post('pembimbing_sekolah/reset-password-massal', [\App\Http\Controllers\PembimbingSekolahController::class, 'resetPasswordMassal'])->name('pembimbing_sekolah.reset_password_massal');
        Route::post('pembimbing_sekolah/{pembimbing_sekolah}/reset-password', [\App\Http\Controllers\PembimbingSekolahController::class, 'resetPassword'])->name('pembimbing_sekolah.reset_password');
        Route::resource('pembimbing_sekolah', \App\Http\Controllers\PembimbingSekolahController::class);
        Route::get('pembimbing_dudi/export-pdf', [\App\Http\Controllers\PembimbingDudiController::class, 'exportPdf'])->name('pembimbing_dudi.export-pdf');
        Route::get('pembimbing_dudi/export-excel', [\App\Http\Controllers\PembimbingDudiController::class, 'exportExcel'])->name('pembimbing_dudi.export-excel');
        Route::post('pembimbing_dudi/bulk-destroy', [\App\Http\Controllers\PembimbingDudiController::class, 'bulkDestroy'])->name('pembimbing_dudi.bulk_destroy');
        Route::resource('pembimbing_dudi', \App\Http\Controllers\PembimbingDudiController::class);
        Route::post('kaprog/bulk-destroy', [\App\Http\Controllers\Pokja\KaprogController::class, 'bulkDestroy'])->name('kaprog.bulk_destroy');
        Route::resource('kaprog', \App\Http\Controllers\Pokja\KaprogController::class);
        Route::get('pemetaan', [\App\Http\Controllers\Pokja\PemetaanController::class, 'index'])->name('pemetaan.index');
        Route::post('pemetaan/bulk-destroy', [\App\Http\Controllers\Pokja\PemetaanController::class, 'bulkDestroy'])->name('pemetaan.bulk_destroy');
        Route::get('pemetaan/maps', [\App\Http\Controllers\Pokja\PemetaanController::class, 'maps'])->name('pemetaan.maps');
        Route::get('pemetaan/maps/data', [\App\Http\Controllers\Pokja\PemetaanController::class, 'mapsData'])->name('pemetaan.maps.data');

        // Zona CRUD
        Route::get('zona', [\App\Http\Controllers\Pokja\ZonaController::class, 'index'])->name('zona.index');
        Route::post('zona/bulk-destroy', [\App\Http\Controllers\Pokja\ZonaController::class, 'bulkDestroy'])->name('zona.bulk_destroy');
        Route::post('zona', [\App\Http\Controllers\Pokja\ZonaController::class, 'store'])->name('zona.store');
        Route::put('zona/{zona}', [\App\Http\Controllers\Pokja\ZonaController::class, 'update'])->name('zona.update');
        Route::delete('zona/{zona}', [\App\Http\Controllers\Pokja\ZonaController::class, 'destroy'])->name('zona.destroy');
        Route::get('zona/geojson', [\App\Http\Controllers\Pokja\ZonaController::class, 'geojson'])->name('zona.geojson');

        Route::get('monitoring', [\App\Http\Controllers\Pokja\MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('monitoring/export-pdf', [\App\Http\Controllers\Pokja\MonitoringController::class, 'exportPdf'])->name('monitoring.export_pdf');
        Route::get('monitoring/{pembimbingSekolah}', [\App\Http\Controllers\Pokja\MonitoringController::class, 'show'])->name('monitoring.show');
        Route::post('monitoring/{pembimbingSekolah}/note', [\App\Http\Controllers\Pokja\MonitoringController::class, 'storeNote'])->name('monitoring.storeNote');
        Route::get('evaluasi', [\App\Http\Controllers\Pokja\EvaluasiController::class, 'index'])->name('evaluasi.index');
        Route::get('evaluasi/export-pdf', [\App\Http\Controllers\Pokja\EvaluasiController::class, 'exportPdf'])->name('evaluasi.export_pdf');
        Route::get('evaluasi/{siswa}/rapor', [\App\Http\Controllers\Pokja\EvaluasiController::class, 'rapor'])->name('evaluasi.rapor');
        Route::get('feedback', [\App\Http\Controllers\Pokja\FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('feedback/{feedback}/print', [\App\Http\Controllers\Pokja\FeedbackController::class, 'print'])->name('feedback.print');

        // Pengaturan Pokja
        Route::get('pengaturan/import-pemetaan', [\App\Http\Controllers\Pokja\PengaturanController::class, 'importPemetaan'])->name('pengaturan.import_pemetaan');
        Route::post('pengaturan/import-pemetaan', [\App\Http\Controllers\Admin\ConfigController::class, 'importPemetaan'])->name('pengaturan.import_pemetaan.process');
        Route::get('pengaturan/sertifikat', [\App\Http\Controllers\Pokja\PengaturanController::class, 'sertifikat'])->name('pengaturan.sertifikat');
        Route::post('pengaturan/sertifikat', [\App\Http\Controllers\Pokja\PengaturanController::class, 'updateSertifikat'])->name('pengaturan.sertifikat.update');
        Route::get('pengaturan/surat-pengantar', [\App\Http\Controllers\Pokja\PengaturanController::class, 'suratPengantar'])->name('pengaturan.surat_pengantar');
        Route::post('pengaturan/surat-pengantar', [\App\Http\Controllers\Pokja\PengaturanController::class, 'updateSuratPengantar'])->name('pengaturan.surat_pengantar.update');
        Route::get('pengaturan/kop-laporan', [\App\Http\Controllers\Pokja\PengaturanController::class, 'kopLaporan'])->name('pengaturan.kop_laporan');
        Route::post('pengaturan/kop-laporan', [\App\Http\Controllers\Pokja\PengaturanController::class, 'updateKopLaporan'])->name('pengaturan.kop_laporan.update');
        Route::get('custom-report', [\App\Http\Controllers\Report\CustomReportController::class, 'index'])->name('custom_report.index');
        Route::post('custom-report/export', [\App\Http\Controllers\Report\CustomReportController::class, 'export'])->name('custom_report.export');

        // Import & Template Routes
        Route::get('import/panduan', [\App\Http\Controllers\Pokja\ImportController::class, 'showPanduan'])->name('import.panduan');
        Route::get('import/template/{type}', [\App\Http\Controllers\Pokja\ImportController::class, 'downloadTemplate'])->name('import.template');
        Route::post('siswa/import', [\App\Http\Controllers\Pokja\ImportController::class, 'importSiswa'])->name('siswa.import');
        Route::post('dudi/import', [\App\Http\Controllers\Pokja\ImportController::class, 'importDudi'])->name('dudi.import');
        Route::post('pembimbing-sekolah/import', [\App\Http\Controllers\Pokja\ImportController::class, 'importPembimbingSekolah'])->name('pembimbing_sekolah.import');
        Route::post('pembimbing-dudi/import', [\App\Http\Controllers\Pokja\ImportController::class, 'importPembimbingDudi'])->name('pembimbing_dudi.import');
        Route::post('kaprog/import', [\App\Http\Controllers\Pokja\ImportController::class, 'importKaprog'])->name('kaprog.import');
    });
});




