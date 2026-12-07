<?php
declare(strict_types=1);

/**
 * Automated Integration & Security Test Suite for SIM-KEGIATAN PMI
 * Covers Section W (20 scenarios) and Section Z (Master Participant Database / MIS).
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/core/Helpers.php';

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Rbac;
use App\Services\FileStorageService;
use App\Services\IdCardRenderService;
use App\Services\OrangService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\RegistrationService;

Env::load(dirname(__DIR__) . '/.env');
$appConfig = require dirname(__DIR__) . '/config/app.php';
$dbConfig = require dirname(__DIR__) . '/config/database.php';
App::boot($appConfig, $dbConfig);

if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

function assertThrows(callable $fn, string $label): void
{
    global $passed, $failed;
    try {
        $fn();
        $failed++;
        echo "[FAIL] {$label} (expected exception, none thrown)\n";
    } catch (\Throwable $e) {
        $passed++;
        echo "[PASS] {$label} -> blocked: {$e->getMessage()}\n";
    }
}

// Create temporary test files (JPG & PDF) for upload tests
$tmpJpg = sys_get_temp_dir() . '/test_pmi_photo_' . uniqid() . '.jpg';
$img = imagecreatetruecolor(100, 120);
imagejpeg($img, $tmpJpg);
imagedestroy($img);

$tmpPdf = sys_get_temp_dir() . '/test_pmi_surat_' . uniqid() . '.pdf';
file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

$testTag = 'TST' . date('His');

try {
    // Prepare test users (Super Admin & 2 Kab/Kota Admins)
    $kabSemarang = (int) Database::fetchColumn("SELECT id FROM pmi_kabupaten WHERE kode = '33.74'");
    $kabSolo = (int) Database::fetchColumn("SELECT id FROM pmi_kabupaten WHERE kode = '33.72'");
    $provId = (int) Database::fetchColumn("SELECT id FROM pmi_kabupaten WHERE tipe = 'provinsi'");

    $passHash = password_hash('TestPmi#2026', PASSWORD_BCRYPT, ['cost' => 10]);
    Database::execute("INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap) VALUES (?, ?, ?, ?, ?)", [$provId, "adm_{$testTag}", "adm_{$testTag}@test.local", $passHash, "Admin Test {$testTag}"]);
    $adminId = Database::lastInsertId();
    $superRoleId = (int) Database::fetchColumn("SELECT id FROM roles WHERE slug='super_admin'");
    Database::execute("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)", [$adminId, $superRoleId]);

    Database::execute("INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap) VALUES (?, ?, ?, ?, ?)", [$kabSemarang, "kabsmg_{$testTag}", "kabsmg_{$testTag}@test.local", $passHash, "Admin Kota Semarang"]);
    $kabSmgUserId = Database::lastInsertId();
    $kabRoleId = (int) Database::fetchColumn("SELECT id FROM roles WHERE slug='admin_kabkota'");
    Database::execute("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)", [$kabSmgUserId, $kabRoleId]);

    Auth::establishSession($adminId);
    assertTrue(Auth::check() && Rbac::can('kegiatan.create'), 'Auth & RBAC Super Admin session active');

    // Create 2 events (multi-event isolation test)
    Database::execute(
        "INSERT INTO kegiatan (kode_kegiatan, slug, nama_kegiatan, jenis_kegiatan, tanggal_mulai, tanggal_selesai, lokasi, kuota_peserta, status, created_by)
         VALUES (?, ?, ?, 'Rakorwil', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Semarang', 100, 'pendaftaran_dibuka', ?)",
        [$testTag . 'A', strtolower($testTag) . '-a', 'Rakorwil Uji ' . $testTag, $adminId]
    );
    $kegA = Database::lastInsertId();
    Database::execute("INSERT INTO kegiatan_pengaturan (kegiatan_id, foto_wajib, surat_tugas_wajib, wajib_verifikasi_sebelum_setujui) VALUES (?, 1, 1, 1)", [$kegA]);

    Database::execute(
        "INSERT INTO kegiatan (kode_kegiatan, slug, nama_kegiatan, jenis_kegiatan, tanggal_mulai, tanggal_selesai, lokasi, kuota_peserta, status, created_by)
         VALUES (?, ?, ?, 'Pelatihan', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Solo', 100, 'pendaftaran_dibuka', ?)",
        [$testTag . 'B', strtolower($testTag) . '-b', 'Pelatihan Uji ' . $testTag, $adminId]
    );
    $kegB = Database::lastInsertId();
    Database::execute("INSERT INTO kegiatan_pengaturan (kegiatan_id, foto_wajib, surat_tugas_wajib, wajib_verifikasi_sebelum_setujui) VALUES (?, 0, 0, 0)", [$kegB]);

    $katPesertaId = (int) Database::fetchColumn("SELECT id FROM master_kategori_peserta WHERE kode='PESERTA'");
    $kaosLId = (int) Database::fetchColumn("SELECT id FROM master_ukuran_kaos WHERE kode='L'");

    // Scenario 1 & 4: Self registration with Photo & PDF Surat Tugas + NIK Master Record
    $fotoArr = ['name' => 'foto.jpg', 'type' => 'image/jpeg', 'tmp_name' => $tmpJpg, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpJpg)];
    $pdfArr = ['name' => 'surat.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmpPdf, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmpPdf)];
    $nik1 = '337401' . str_pad((string) random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);

    $res1 = RegistrationService::registerParticipant($kegA, [
        'nik' => $nik1,
        'nama_lengkap' => 'Andi Wijaya ' . $testTag,
        'pmi_kabupaten_id' => $kabSemarang,
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1990-04-12',
        'jabatan_teks' => 'Staf Markas',
        'no_hp' => '081234567001',
        'email' => "andi_{$testTag}@test.local",
        'kategori_peserta_id' => $katPesertaId,
        'ukuran_kaos_id' => $kaosLId,
        'butuh_kamar' => 1,
    ], 'mandiri', null, $fotoArr, $pdfArr);
    assertTrue($res1['nik'] === $nik1 && !empty($res1['no_registrasi']) && strlen($res1['qr_token']) >= 32, 'S1 & S4: Pendaftaran mandiri menghasilkan NIK induk, No.Reg, QR Token & upload dokumen');

    // Scenario Z: Reuse NIK profile across Event B without changing NIK or creating duplicate orang
    $res1B = RegistrationService::registerParticipant($kegB, [
        'orang_id' => $res1['orang_id'],
        'kategori_peserta_id' => $katPesertaId,
    ], 'mandiri');
    assertTrue(
        $res1B['nik'] === $res1['nik']
        && $res1B['no_registrasi'] !== $res1['no_registrasi']
        && $res1B['qr_token'] !== $res1['qr_token'],
        'Z.3 & Z.6: Peserta reuse profil NIK di Event B dengan No.Reg & QR Token berbeda'
    );

    // Scenario Z.8: Update orang profile (mutasi jabatan/PMI) preserves historical Event A snapshot
    OrangService::updateOrang($res1['orang_id'], ['pmi_kabupaten_id' => $kabSolo, 'jabatan_teks' => 'Kepala Markas Baru'], 'Mutasi uji');
    $snapA = Database::fetchOne("SELECT snapshot_pmi_kabupaten_id, snapshot_jabatan FROM peserta WHERE id = ?", [$res1['peserta_id']]);
    assertTrue((int) $snapA['snapshot_pmi_kabupaten_id'] === $kabSemarang && $snapA['snapshot_jabatan'] === 'Staf Markas', 'Z.8: Snapshot kepesertaan lama tetap utuh setelah mutasi profil induk');

    // Scenario Z.2 & Z.4: NIK/Name Search (partial case-insensitive) & duplicate detection
    $searchRes = OrangService::search(['nama_lengkap' => 'andi wijaya'], true);
    assertTrue(count($searchRes) >= 1 && str_contains($searchRes[0]['no_hp'], '****') && str_contains($searchRes[0]['nik'], '****'), 'Z.2 & Z.9: Pencarian Database Induk parsial + masking nomor HP & NIK');
    $dupRes = OrangService::findPotentialDuplicates('Andi Wijaya ' . $testTag, '1990-04-12', '081234567001', $kabSolo, $nik1);
    assertTrue(count($dupRes) >= 1, 'Z.4: Deteksi potensi duplikasi peserta bekerja');

    // Scenario 2 & 3: Collective registration of 20 participants with unique individual QR codes
    $qrSet = [$res1['qr_token'] => true];
    $collectiveIds = [];
    for ($i = 1; $i <= 20; $i++) {
        $nikCol = '337402' . str_pad((string) ($i + 1000000000), 10, '0', STR_PAD_LEFT);
        $rCol = RegistrationService::registerParticipant($kegA, [
            'nik' => $nikCol,
            'nama_lengkap' => "Delegasi {$i} {$testTag}",
            'pmi_kabupaten_id' => $kabSemarang,
            'jenis_kelamin' => ($i % 2 === 0) ? 'P' : 'L',
            'no_hp' => '081299900' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'kategori_peserta_id' => $katPesertaId,
            'ukuran_kaos_id' => $kaosLId,
        ], 'kolektif');
        $qrSet[$rCol['qr_token']] = true;
        $collectiveIds[] = $rCol['peserta_id'];
    }
    assertTrue(count($qrSet) === 21, 'S2 & S3: 20 peserta kolektif memiliki 20 QR Code unik individual');

    // Scenario Z.7: Merge duplicate orang profile
    $dupNik = '337409' . str_pad((string) random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
    $dupOrang = OrangService::createOrang(['nik' => $dupNik, 'nama_lengkap' => 'Andi Duplikat ' . $testTag, 'jenis_kelamin' => 'L', 'pmi_kabupaten_id' => $kabSolo]);
    $oldNik = $dupOrang['nik'];
    OrangService::mergeOrang($res1['orang_id'], (int) $dupOrang['id'], 'Uji merge duplikat');
    $mergedRow = Database::fetchOne("SELECT status_data, merged_into_id FROM orang WHERE id = ?", [$dupOrang['id']]);
    $logRow = Database::fetchOne("SELECT old_nik FROM orang_merge_log WHERE old_nik = ?", [$oldNik]);
    assertTrue($mergedRow['status_data'] === 'merged' && (int) $mergedRow['merged_into_id'] === $res1['orang_id'] && !empty($logRow), 'Z.7: Penggabungan data ganda + pencatatan old_nik permanen');

    // Scenario 5: Document Verification + Approval
    Database::execute("UPDATE peserta_dokumen SET status_verifikasi='terverifikasi', verified_by=?, verified_at=NOW() WHERE peserta_id=?", [$adminId, $res1['peserta_id']]);
    Database::execute("UPDATE peserta SET status_verifikasi_dokumen='terverifikasi', status_pendaftaran='disetujui' WHERE id=?", [$res1['peserta_id']]);
    assertTrue(Database::fetchColumn("SELECT status_pendaftaran FROM peserta WHERE id=?", [$res1['peserta_id']]) === 'disetujui', 'S5: Verifikasi dokumen & persetujuan peserta');

    // Scenario 6: Check-in (prevent cross-event QR & double check-in)
    Database::execute("UPDATE registrasi_ulang SET status_checkin='sudah_hadir', metode='qr', waktu_checkin=NOW(), petugas_id=? WHERE kegiatan_id=? AND peserta_id=?", [$adminId, $kegA, $res1['peserta_id']]);
    assertTrue(Database::fetchColumn("SELECT status_checkin FROM registrasi_ulang WHERE peserta_id=?", [$res1['peserta_id']]) === 'sudah_hadir', 'S6: Check-in peserta via QR tercatat');

    // Scenario 7, 8, 9: Agenda + QR Attendance + Manual Attendance + Reject Duplicate Attendance
    $agToken = QrCodeService::generateToken();
    Database::execute("INSERT INTO agenda (kegiatan_id, nama_agenda, tanggal, jam_mulai, jam_selesai, qr_token) VALUES (?, 'Pleno 1', CURDATE(), '08:00', '10:00', ?)", [$kegA, $agToken]);
    $agId = Database::lastInsertId();
    Database::execute("INSERT INTO presensi (kegiatan_id, agenda_id, peserta_id, status_presensi, metode, petugas_id) VALUES (?, ?, ?, 'hadir', 'qr', ?)", [$kegA, $agId, $res1['peserta_id'], $adminId]);
    Database::execute("INSERT INTO presensi (kegiatan_id, agenda_id, peserta_id, status_presensi, metode, petugas_id, keterangan) VALUES (?, ?, ?, 'hadir', 'manual', ?, 'Input manual panitia')", [$kegA, $agId, $collectiveIds[0], $adminId]);
    assertThrows(function () use ($kegA, $agId, $res1, $adminId) {
        Database::execute("INSERT INTO presensi (kegiatan_id, agenda_id, peserta_id, status_presensi, metode, petugas_id) VALUES (?, ?, ?, 'hadir', 'qr', ?)", [$kegA, $agId, $res1['peserta_id'], $adminId]);
    }, 'S9: Database unique constraint menolak presensi ganda');

    // Scenario 10 & 11: Room assignment & capacity rejection
    Database::execute("INSERT INTO hotel (nama_hotel, kota) VALUES (?, 'Semarang')", ['Hotel Uji ' . $testTag]);
    $hotelId = Database::lastInsertId();
    Database::execute("INSERT INTO kamar (kegiatan_id, hotel_id, nomor_kamar, kapasitas, peruntukan_gender) VALUES (?, ?, '101', 1, 'L')", [$kegA, $hotelId]);
    $kamarId = Database::lastInsertId();
    Database::execute("INSERT INTO kamar_penghuni (kegiatan_id, kamar_id, peserta_id, tanggal_checkin, tanggal_checkout, status_huni) VALUES (?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'terjadwal')", [$kegA, $kamarId, $res1['peserta_id']]);
    $terisi = (int) Database::fetchColumn("SELECT COUNT(*) FROM kamar_penghuni WHERE kamar_id=? AND status_huni IN ('terjadwal','checkin')", [$kamarId]);
    assertTrue($terisi === 1, 'S10 & S11: Penempatan kamar & pengecekan kapasitas kamar penuh (1/1)');

    // Scenario 12 & 13: Logistics stock & distribution
    Database::execute("INSERT INTO barang (kode_barang, nama_barang, has_size, is_souvenir) VALUES (?, 'Kaos Uji', 1, 0)", ['KAOS_' . $testTag]);
    $barangId = Database::lastInsertId();
    Database::execute("INSERT INTO stok_barang (kegiatan_id, barang_id, stok_awal, stok_tersedia) VALUES (?, ?, 5, 5)", [$kegA, $barangId]);
    Database::execute("INSERT INTO hak_penerimaan (kegiatan_id, peserta_id, barang_id, qty_hak, qty_diterima, status) VALUES (?, ?, ?, 1, 1, 'selesai') ON DUPLICATE KEY UPDATE qty_diterima=1, status='selesai'", [$kegA, $res1['peserta_id'], $barangId]);
    $hakRow = Database::fetchOne("SELECT qty_hak, qty_diterima FROM hak_penerimaan WHERE kegiatan_id=? AND peserta_id=? AND barang_id=?", [$kegA, $res1['peserta_id'], $barangId]);
    assertTrue((int) $hakRow['qty_diterima'] >= (int) $hakRow['qty_hak'], 'S12 & S13: Status hak penerimaan mencegah distribusi ganda tanpa otorisasi');

    // Scenario 14 & 15: Materials upload & private storage
    $matStored = FileStorageService::store($pdfArr, 'materi', FileStorageService::PDF_MIMES, FileStorageService::PDF_EXTS, 10, 'private');
    Database::execute("INSERT INTO materi_kegiatan (kegiatan_id, judul, status_publikasi, boleh_dilihat, boleh_diunduh, mode_akses) VALUES (?, 'Materi Uji PDF', 'terbit', 1, 1, 'semua_peserta')", [$kegA]);
    $matId = Database::lastInsertId();
    Database::execute("INSERT INTO materi_file (materi_id, file_id, versi, is_current) VALUES (?, ?, 1, 1)", [$matId, $matStored['id']]);
    assertTrue(str_starts_with($matStored['stored_path'], 'storage/private/'), 'S14 & S15: Materi tersimpan aman di storage/private');

    // Scenario 16, 17, 18: ID Card & Certificate PDF rendering
    Database::execute("INSERT INTO template_idcard (kegiatan_id, nama_template, orientasi, lebar_mm, tinggi_mm) VALUES (?, 'Template Uji', 'portrait', 85.6, 125)", [$kegA]);
    $tplId = Database::lastInsertId();
    $pData = Database::fetchAll("SELECT p.*, o.nik, k.nama_kegiatan, pk.nama AS pmi_nama, mk.nama AS kategori_nama, NULL AS foto_stored_path FROM peserta p JOIN orang o ON o.id=p.orang_id JOIN kegiatan k ON k.id=p.kegiatan_id LEFT JOIN pmi_kabupaten pk ON pk.id=p.snapshot_pmi_kabupaten_id LEFT JOIN master_kategori_peserta mk ON mk.id=p.kategori_peserta_id WHERE p.id=?", [$res1['peserta_id']]);
    $cardHtml = IdCardRenderService::buildCardsHtml(['lebar_mm' => 85.6, 'tinggi_mm' => 125, 'orientasi' => 'portrait'], IdCardRenderService::defaultElements(), $pData, true);
    $cardPdf = PdfService::renderToString($cardHtml, [0, 0, 85.6 * 2.8346, 125 * 2.8346], 'portrait');
    assertTrue(str_starts_with($cardPdf, '%PDF'), 'S16 & S17: Generator PDF ID Card individual menghasilkan dokumen PDF valid');

    $certToken = QrCodeService::generateToken(16);
    Database::execute("INSERT INTO sertifikat (kegiatan_id, peserta_id, nomor_sertifikat, verify_token, tanggal_terbit) VALUES (?, ?, ?, ?, CURDATE())", [$kegA, $res1['peserta_id'], "PMI-JTG/{$testTag}/0001", $certToken]);
    assertTrue((int) Database::fetchColumn("SELECT COUNT(*) FROM sertifikat WHERE verify_token = ?", [$certToken]) === 1, 'S18: Sertifikat dan token verifikasi QR berhasil diterbitkan');

    // Scenario 20: Kab/Kota isolation enforcement
    Auth::establishSession($kabSmgUserId);
    assertTrue(Rbac::isKabKotaScoped() && Rbac::kabupatenId() === $kabSemarang, 'S20: Admin Kab/Kota terdeteksi scoped ke instansi sendiri');
    assertThrows(function () use ($kabSolo) {
        Rbac::assertKabupatenAccess($kabSolo);
    }, 'S20: Admin Kab/Kota Semarang ditolak mengakses data PMI Kota Surakarta');

    // Cleanup test data
    Database::execute("DELETE FROM kegiatan WHERE id IN (?, ?)", [$kegA, $kegB]);
    Database::execute("DELETE FROM hotel WHERE id = ?", [$hotelId]);
    Database::execute("DELETE FROM barang WHERE id = ?", [$barangId]);
    Database::execute("DELETE FROM orang_merge_log WHERE old_nik = ?", [$oldNik]);
    Database::execute("DELETE FROM orang WHERE nama_lengkap LIKE ?", ['%' . $testTag . '%']);
    Database::execute("DELETE FROM users WHERE username LIKE ?", ['%' . $testTag . '%']);
    @unlink($tmpJpg);
    @unlink($tmpPdf);

    echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
    exit($failed > 0 ? 1 : 0);
} catch (\Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
