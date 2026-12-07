<?php
declare(strict_types=1);

use App\Controllers\FileController;
use App\Core\Router;
use App\Modules\Agenda\AgendaController;
use App\Modules\Akomodasi\AkomodasiController;
use App\Modules\Dashboard\DashboardController;
use App\Modules\Dokumen\DokumenController;
use App\Modules\Idcard\IdCardController;
use App\Modules\Kegiatan\KegiatanController;
use App\Modules\Laporan\LaporanController;
use App\Modules\Master\MasterController;
use App\Modules\Materi\MateriController;
use App\Modules\Pendaftaran\PendaftaranController;
use App\Modules\Pengaturan\SettingsController;
use App\Modules\Pengguna\AuthController;
use App\Modules\Pengguna\UserController;
use App\Modules\Pengumuman\PengumumanController;
use App\Modules\Pengumuman\PublicController;
use App\Modules\Perlengkapan\PerlengkapanController;
use App\Modules\Peserta\OrangController;
use App\Modules\Peserta\PesertaController;
use App\Modules\Peserta\PortalController;
use App\Modules\Presensi\PresensiController;
use App\Modules\Registrasi\RegistrasiController;
use App\Modules\Sertifikat\SertifikatController;

return function (Router $router): void {
    // Public & Setup & Auth
    $router->get('/', [PublicController::class, 'home']);
    $router->get('/event/{slug}', [PublicController::class, 'eventDetail']);
    $router->get('/event/{slug}/daftar', [PublicController::class, 'showRegister']);
    $router->post('/event/{slug}/daftar', [PublicController::class, 'storeRegister'], ['rate:public_reg,25,60']);
    $router->get('/event/{slug}/bukti/{noRegistrasi}', [PublicController::class, 'registrationReceipt']);
    $router->get('/cek-pendaftaran', [PublicController::class, 'checkRegistration']);
    $router->get('/verifikasi-sertifikat', [SertifikatController::class, 'publicVerify'], ['rate:cert_verify,40,60']);
    $router->get('/captcha/image', [PublicController::class, 'captchaImage'], ['rate:captcha,60,60']);

    $router->get('/setup', [AuthController::class, 'showSetup']);
    $router->post('/setup', [AuthController::class, 'storeSetup']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login'], ['rate:login,15,60']);
    $router->get('/lupa-password-peserta', [AuthController::class, 'showParticipantReset']);
    $router->post('/lupa-password-peserta', [AuthController::class, 'resetParticipantPassword'], ['rate:reset_peserta,15,60']);
    $router->post('/logout', [AuthController::class, 'logout'], ['auth']);
    $router->get('/profil-saya', [AuthController::class, 'showProfile'], ['auth']);
    $router->post('/profil-saya', [AuthController::class, 'updatePassword'], ['auth']);

    // Secure Private File Serving
    $router->get('/file/orang-foto/{uuid}', [FileController::class, 'serveOrangFoto'], ['auth']);
    $router->get('/file/dokumen/{uuid}', [FileController::class, 'serveDokumen'], ['auth']);
    $router->get('/file/materi/{uuid}', [FileController::class, 'serveMateri']);

    // Shared Database Induk Search & Duplicate API
    $router->get('/api/orang/search', [OrangController::class, 'apiSearch'], ['rate:orang_search,60,60']);
    $router->get('/api/orang/check-duplicate', [OrangController::class, 'apiCheckDuplicate'], ['rate:orang_dup,60,60']);

    // Dashboard
    $router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);

    // Master Data
    $router->get('/master', [MasterController::class, 'index'], ['auth']);
    $router->get('/api/master/datatables', [MasterController::class, 'datatables'], ['auth']);
    $router->post('/master/{entity}/store', [MasterController::class, 'store'], ['auth']);
    $router->post('/master/{entity}/{id}/update', [MasterController::class, 'update'], ['auth']);
    $router->post('/master/{entity}/{id}/delete', [MasterController::class, 'delete'], ['auth']);

    // Kegiatan (Multi-Event)
    $router->get('/kegiatan', [KegiatanController::class, 'index'], ['auth']);
    $router->get('/api/kegiatan/datatables', [KegiatanController::class, 'datatables'], ['auth']);
    $router->get('/kegiatan/create', [KegiatanController::class, 'create'], ['auth']);
    $router->post('/kegiatan/store', [KegiatanController::class, 'store'], ['auth']);
    $router->get('/kegiatan/{id}/edit', [KegiatanController::class, 'edit'], ['auth']);
    $router->post('/kegiatan/{id}/update', [KegiatanController::class, 'update'], ['auth']);
    $router->post('/kegiatan/{id}/status', [KegiatanController::class, 'updateStatus'], ['auth']);
    $router->post('/kegiatan/{id}/delete', [KegiatanController::class, 'delete'], ['auth']);

    // Database Induk Peserta (Orang / NIK)
    $router->get('/orang', [OrangController::class, 'index'], ['auth']);
    $router->get('/api/orang/datatables', [OrangController::class, 'datatables'], ['auth']);
    $router->post('/orang/store', [OrangController::class, 'store'], ['auth']);
    $router->get('/orang/merge', [OrangController::class, 'showMerge'], ['auth']);
    $router->post('/orang/merge', [OrangController::class, 'processMerge'], ['auth']);
    $router->get('/orang/{id}', [OrangController::class, 'show'], ['auth']);
    $router->post('/orang/{id}/update', [OrangController::class, 'update'], ['auth']);

    // Peserta Kegiatan
    $router->get('/peserta', [PesertaController::class, 'index'], ['auth']);
    $router->get('/api/peserta/datatables', [PesertaController::class, 'datatables'], ['auth']);
    $router->post('/peserta/store', [PesertaController::class, 'storeManual'], ['auth']);
    $router->get('/peserta/{id}', [PesertaController::class, 'show'], ['auth']);
    $router->post('/peserta/{id}/update', [PesertaController::class, 'updateEventFields'], ['auth']);
    $router->post('/peserta/{id}/approve', [PesertaController::class, 'approve'], ['auth']);
    $router->get('/peserta/{id}/bukti-pdf', [PesertaController::class, 'downloadBuktiPdf']);

    // Pendaftaran Kolektif & Import Excel
    $router->get('/pendaftaran-kolektif', [PendaftaranController::class, 'index'], ['auth']);
    $router->get('/api/pendaftaran-kolektif/datatables', [PendaftaranController::class, 'datatables'], ['auth']);
    $router->post('/pendaftaran-kolektif/store', [PendaftaranController::class, 'storeSingle'], ['auth']);
    $router->get('/pendaftaran-kolektif/template', [PendaftaranController::class, 'downloadTemplate'], ['auth']);
    $router->post('/pendaftaran-kolektif/import', [PendaftaranController::class, 'importExcel'], ['auth']);
    $router->post('/pendaftaran-kolektif/{pesertaId}/upload-dokumen', [PendaftaranController::class, 'uploadDokumenPeserta'], ['auth']);
    $router->get('/pendaftaran-kolektif/export', [PendaftaranController::class, 'exportInstansiExcel'], ['auth']);

    // Verifikasi Dokumen
    $router->get('/dokumen-verifikasi', [DokumenController::class, 'index'], ['auth']);
    $router->get('/api/dokumen/datatables', [DokumenController::class, 'datatables'], ['auth']);
    $router->get('/dokumen-verifikasi/{pesertaId}', [DokumenController::class, 'review'], ['auth']);
    $router->post('/dokumen-verifikasi/{pesertaId}/verify', [DokumenController::class, 'verify'], ['auth']);

    // Registrasi Ulang / Check-In
    $router->get('/registrasi-ulang', [RegistrasiController::class, 'index'], ['auth']);
    $router->get('/api/registrasi/datatables', [RegistrasiController::class, 'datatables'], ['auth']);
    $router->get('/registrasi-ulang/lookup', [RegistrasiController::class, 'lookup'], ['auth']);
    $router->post('/registrasi-ulang/checkin', [RegistrasiController::class, 'checkin'], ['auth']);
    $router->post('/registrasi-ulang/{pesertaId}/cancel', [RegistrasiController::class, 'cancelCheckin'], ['auth']);

    // Agenda & Presensi
    $router->get('/agenda', [AgendaController::class, 'index'], ['auth']);
    $router->post('/agenda/store', [AgendaController::class, 'store'], ['auth']);
    $router->post('/agenda/generate-rundown', [AgendaController::class, 'generateRundown'], ['auth']);
    $router->post('/agenda/{id}/update', [AgendaController::class, 'update'], ['auth']);
    $router->post('/agenda/{id}/status', [AgendaController::class, 'updateStatus'], ['auth']);
    $router->post('/agenda/{id}/delete', [AgendaController::class, 'delete'], ['auth']);

    $router->get('/presensi', [PresensiController::class, 'index'], ['auth']);
    $router->get('/api/presensi/datatables', [PresensiController::class, 'datatables'], ['auth']);
    $router->get('/presensi/lookup', [PresensiController::class, 'lookup'], ['auth']);
    $router->post('/presensi/record', [PresensiController::class, 'record'], ['auth']);

    // Akomodasi & Kamar
    $router->get('/akomodasi', [AkomodasiController::class, 'index'], ['auth']);
    $router->get('/api/akomodasi/datatables', [AkomodasiController::class, 'datatables'], ['auth']);
    $router->get('/akomodasi/lookup', [AkomodasiController::class, 'lookupPeserta'], ['auth']);
    $router->post('/akomodasi/kamar/store', [AkomodasiController::class, 'storeKamar'], ['auth']);
    $router->post('/akomodasi/assign', [AkomodasiController::class, 'assign'], ['auth']);
    $router->post('/akomodasi/penghuni/{id}', [AkomodasiController::class, 'actionPenghuni'], ['auth']);
    $router->get('/akomodasi/rooming-list-pdf', [AkomodasiController::class, 'roomingListPdf'], ['auth']);

    // Paket Meeting & Perlengkapan
    $router->get('/perlengkapan', [PerlengkapanController::class, 'index'], ['auth']);
    $router->get('/api/perlengkapan/datatables', [PerlengkapanController::class, 'datatables'], ['auth']);
    $router->post('/perlengkapan/barang/store', [PerlengkapanController::class, 'storeBarang'], ['auth']);
    $router->post('/perlengkapan/stok/add', [PerlengkapanController::class, 'updateStok'], ['auth']);
    $router->post('/perlengkapan/paket/store', [PerlengkapanController::class, 'storePaket'], ['auth']);
    $router->get('/perlengkapan/lookup', [PerlengkapanController::class, 'lookupPesertaHak'], ['auth']);
    $router->post('/perlengkapan/distribute', [PerlengkapanController::class, 'distribute'], ['auth']);

    // Desain & Cetak ID Card
    $router->get('/idcard', [IdCardController::class, 'index'], ['auth']);
    $router->post('/idcard/template/store', [IdCardController::class, 'storeTemplate'], ['auth']);
    $router->post('/idcard/template/{templateId}/update', [IdCardController::class, 'updateTemplate'], ['auth']);
    $router->post('/idcard/template/{templateId}/elements', [IdCardController::class, 'saveElements'], ['auth']);
    $router->get('/idcard/print', [IdCardController::class, 'printPdf'], ['auth']);

    // Materi Kegiatan
    $router->get('/materi', [MateriController::class, 'index'], ['auth']);
    $router->get('/api/materi/datatables', [MateriController::class, 'datatables'], ['auth']);
    $router->post('/materi/store', [MateriController::class, 'store'], ['auth']);
    $router->post('/materi/{id}/update', [MateriController::class, 'update'], ['auth']);
    $router->post('/materi/{id}/replace', [MateriController::class, 'replaceFile'], ['auth']);
    $router->post('/materi/{id}/delete', [MateriController::class, 'delete'], ['auth']);

    // Pengumuman
    $router->get('/pengumuman', [PengumumanController::class, 'index'], ['auth']);
    $router->post('/pengumuman/store', [PengumumanController::class, 'store'], ['auth']);
    $router->post('/pengumuman/{id}/delete', [PengumumanController::class, 'delete'], ['auth']);

    // Sertifikat
    $router->get('/sertifikat', [SertifikatController::class, 'index'], ['auth']);
    $router->get('/api/sertifikat/datatables', [SertifikatController::class, 'datatables'], ['auth']);
    $router->post('/sertifikat/template', [SertifikatController::class, 'saveTemplate'], ['auth']);
    $router->post('/sertifikat/generate', [SertifikatController::class, 'generate'], ['auth']);
    $router->get('/sertifikat/{id}/pdf', [SertifikatController::class, 'downloadPdf'], ['auth']);

    // Laporan
    $router->get('/laporan', [LaporanController::class, 'index'], ['auth']);
    $router->get('/api/laporan/datatables', [LaporanController::class, 'datatables'], ['auth']);

    // Pengguna, RBAC & Pengaturan
    $router->get('/pengguna', [UserController::class, 'index'], ['auth']);
    $router->get('/api/pengguna/datatables', [UserController::class, 'datatables'], ['auth']);
    $router->post('/pengguna/store', [UserController::class, 'store'], ['auth']);
    $router->post('/pengguna/{id}/update', [UserController::class, 'update'], ['auth']);
    $router->post('/pengguna/role-permissions', [UserController::class, 'updateRolePermissions'], ['auth']);

    $router->get('/pengaturan', [SettingsController::class, 'index'], ['auth']);
    $router->get('/api/pengaturan/audit-datatables', [SettingsController::class, 'auditDatatables'], ['auth']);
    $router->post('/pengaturan/save', [SettingsController::class, 'save'], ['auth']);
    $router->post('/pengaturan/test-notif', [SettingsController::class, 'testNotif'], ['auth']);
    $router->post('/pengaturan/backup', [SettingsController::class, 'createBackup'], ['auth']);
    $router->get('/pengaturan/backup/download/{filename}', [SettingsController::class, 'downloadBackup'], ['auth']);
    $router->post('/pengaturan/restore', [SettingsController::class, 'restoreBackup'], ['auth']);

    // Portal Peserta
    $router->get('/portal', [PortalController::class, 'index'], ['auth']);
    $router->post('/portal/upload-perbaikan/{pesertaId}', [PortalController::class, 'uploadPerbaikan'], ['auth']);
    $router->post('/portal/update-data/{pesertaId}', [PortalController::class, 'updatePerbaikanData'], ['auth']);
    $router->get('/portal/qr', [PortalController::class, 'qr'], ['auth']);
    $router->get('/portal/agenda', [PortalController::class, 'agenda'], ['auth']);
    $router->get('/portal/presensi', [PortalController::class, 'presensiMandiri'], ['auth']);
    $router->post('/portal/presensi/scan', [PortalController::class, 'submitPresensiMandiri'], ['auth']);
    $router->get('/portal/materi', [PortalController::class, 'materi'], ['auth']);
    $router->get('/portal/sertifikat', [PortalController::class, 'sertifikat'], ['auth']);
};
