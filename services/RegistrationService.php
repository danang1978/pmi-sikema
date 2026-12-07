<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;

class RegistrationService
{
    public static function registerParticipant(
        int $kegiatanId,
        array $input,
        string $jalur = 'mandiri',
        ?int $pendaftaranKolektifId = null,
        ?array $fotoFile = null,
        ?array $suratTugasFile = null
    ): array {
        $kegiatan = Database::fetchOne(
            "SELECT k.*, kp.*
             FROM kegiatan k
             LEFT JOIN kegiatan_pengaturan kp ON kp.kegiatan_id = k.id
             WHERE k.id = ?",
            [$kegiatanId]
        );
        if (!$kegiatan) {
            throw new \RuntimeException('Kegiatan tidak ditemukan.');
        }

        // Validasi kuota kegiatan
        $kuota = (int) ($kegiatan['kuota_peserta'] ?? 0);
        if ($kuota > 0) {
            $terdaftar = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM peserta WHERE kegiatan_id = ? AND status_pendaftaran NOT IN ('ditolak','batal')",
                [$kegiatanId]
            );
            if ($terdaftar >= $kuota) {
                throw new \RuntimeException("Kuota peserta kegiatan ({$kuota} orang) sudah penuh.");
            }
        }

        $maxPhotoMb = (int) App::setting('upload_max_photo_mb', App::config('upload.max_photo_mb', 2));
        $maxPdfMb = (int) App::setting('upload_max_pdf_mb', App::config('upload.max_pdf_mb', 5));

        $storedFoto = null;
        if ($fotoFile && ($fotoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $storedFoto = FileStorageService::store(
                $fotoFile,
                'peserta-foto',
                FileStorageService::IMAGE_MIMES,
                FileStorageService::IMAGE_EXTS,
                $maxPhotoMb,
                'private'
            );
        }

        $storedSurat = null;
        if ($suratTugasFile && ($suratTugasFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $storedSurat = FileStorageService::store(
                $suratTugasFile,
                'surat-tugas',
                FileStorageService::PDF_MIMES,
                FileStorageService::PDF_EXTS,
                $maxPdfMb,
                'private'
            );
        }

        $res = Database::transaction(function () use ($kegiatanId, $kegiatan, $input, $jalur, $pendaftaranKolektifId, $storedFoto, $storedSurat) {
            $orangId = !empty($input['orang_id']) ? (int) $input['orang_id'] : null;

            if ($orangId) {
                $orang = Database::fetchOne("SELECT * FROM orang WHERE id = ? AND status_data != 'merged'", [$orangId]);
                if (!$orang) {
                    throw new \RuntimeException('Data induk peserta tidak ditemukan.');
                }
                if (empty($orang['foto_file_id']) && $storedFoto) {
                    Database::execute("UPDATE orang SET foto_file_id = ? WHERE id = ?", [$storedFoto['id'], $orangId]);
                    $orang['foto_file_id'] = $storedFoto['id'];
                }
            } else {
                $nikInput = OrangService::normalizeNik((string) ($input['nik'] ?? ''));
                if ($nikInput === '') {
                    throw new \RuntimeException('NIK wajib diisi untuk mendaftarkan peserta.');
                }
                $existingOrang = Database::fetchOne("SELECT * FROM orang WHERE nik = ? AND status_data != 'merged'", [$nikInput]);
                if ($existingOrang) {
                    if ($jalur === 'kolektif' || !empty($input['reuse_existing_nik'])) {
                        $orang = $existingOrang;
                        $orangId = (int) $orang['id'];
                        if (empty($orang['foto_file_id']) && $storedFoto) {
                            Database::execute("UPDATE orang SET foto_file_id = ? WHERE id = ?", [$storedFoto['id'], $orangId]);
                            $orang['foto_file_id'] = $storedFoto['id'];
                        }
                    } else {
                        throw new \RuntimeException("NIK {$nikInput} sudah terdaftar di Database Induk atas nama {$existingOrang['nama_lengkap']}. Klik tombol CARI DATABASE PESERTA lalu pilih GUNAKAN DATA INI.");
                    }
                } else {
                    $orang = OrangService::createOrang($input, $storedFoto['id'] ?? null);
                    $orangId = (int) $orang['id'];
                }
            }

            // Cegah pendaftaran ganda orang yang sama pada kegiatan yang sama
            $existingPeserta = Database::fetchOne(
                "SELECT id, no_registrasi FROM peserta WHERE kegiatan_id = ? AND orang_id = ? AND status_pendaftaran != 'batal'",
                [$kegiatanId, $orangId]
            );
            if ($existingPeserta) {
                throw new \RuntimeException("Peserta {$orang['nama_lengkap']} (NIK: {$orang['nik']}) sudah terdaftar pada kegiatan ini dengan No. Registrasi {$existingPeserta['no_registrasi']}.");
            }

            // Snapshot identitas dari tabel orang (agar riwayat kegiatan historis tidak berubah saat profil induk diperbarui nanti)
            $snapKabId = !empty($input['pmi_kabupaten_id']) ? (int) $input['pmi_kabupaten_id'] : ($orang['pmi_kabupaten_id'] ? (int) $orang['pmi_kabupaten_id'] : null);
            $snapJabatan = !empty($input['jabatan_teks']) ? trim((string) $input['jabatan_teks']) : ($orang['jabatan_teks'] ?? null);
            $snapFotoId = $storedFoto['id'] ?? ($orang['foto_file_id'] ? (int) $orang['foto_file_id'] : null);

            $kategoriId = !empty($input['kategori_peserta_id'])
                ? (int) $input['kategori_peserta_id']
                : (int) Database::fetchColumn("SELECT id FROM master_kategori_peserta WHERE kode = 'PESERTA' LIMIT 1");

            $noReg = self::generateNoRegistrasi($kegiatanId, $kegiatan['kode_kegiatan']);
            $qrToken = QrCodeService::generateToken(20);

            $fotoWajib = (int) ($kegiatan['foto_wajib'] ?? 1) === 1;
            $suratWajib = (int) ($kegiatan['surat_tugas_wajib'] ?? 1) === 1;
            $hasFoto = $snapFotoId !== null;
            $hasSurat = $storedSurat !== null;

            if (($fotoWajib && !$hasFoto) || ($suratWajib && !$hasSurat)) {
                $statusDoc = 'belum_lengkap';
            } elseif ($hasFoto || $hasSurat) {
                $statusDoc = 'menunggu_verifikasi';
            } else {
                $statusDoc = 'terverifikasi';
            }

            $wajibVerif = (int) ($kegiatan['wajib_verifikasi_sebelum_setujui'] ?? 1) === 1;
            $statusDaftar = (!$wajibVerif && $statusDoc === 'terverifikasi') ? 'disetujui' : 'menunggu';

            // Buat atau tautkan akun portal peserta agar peserta bisa login dengan no_registrasi
            $pesertaUserId = self::ensureParticipantUser($orang, $noReg);

            Database::execute(
                "INSERT INTO peserta (
                    kegiatan_id, orang_id, user_id, no_registrasi, qr_token,
                    snapshot_nama, snapshot_pmi_kabupaten_id, snapshot_jenis_kelamin,
                    snapshot_jabatan, snapshot_no_hp, snapshot_email, snapshot_foto_file_id,
                    jenis_peserta_id, kategori_peserta_id, jabatan_kegiatan, ukuran_kaos_id,
                    butuh_kamar, tanggal_datang, tanggal_pulang, catatan,
                    jalur_pendaftaran, pendaftaran_kolektif_id, status_pendaftaran,
                    status_verifikasi_dokumen, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $kegiatanId,
                    $orangId,
                    $pesertaUserId,
                    $noReg,
                    $qrToken,
                    $orang['nama_lengkap'],
                    $snapKabId,
                    $orang['jenis_kelamin'],
                    $snapJabatan,
                    $orang['no_hp'],
                    $orang['email'],
                    $snapFotoId,
                    !empty($input['jenis_peserta_id']) ? (int) $input['jenis_peserta_id'] : null,
                    $kategoriId,
                    !empty($input['jabatan_kegiatan']) ? trim((string) $input['jabatan_kegiatan']) : null,
                    !empty($input['ukuran_kaos_id']) ? (int) $input['ukuran_kaos_id'] : null,
                    !empty($input['butuh_kamar']) ? 1 : 0,
                    !empty($input['tanggal_datang']) ? $input['tanggal_datang'] : null,
                    !empty($input['tanggal_pulang']) ? $input['tanggal_pulang'] : null,
                    !empty($input['catatan']) ? trim((string) $input['catatan']) : null,
                    $jalur,
                    $pendaftaranKolektifId,
                    $statusDaftar,
                    $statusDoc,
                    Auth::id(),
                ]
            );
            $pesertaId = Database::lastInsertId();

            // Simpan transaksi pendaftaran
            $kodePendaftaran = 'PDF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            Database::execute(
                "INSERT INTO pendaftaran (kegiatan_id, peserta_id, pendaftaran_kolektif_id, kode_pendaftaran, jalur, ip_address, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$kegiatanId, $pesertaId, $pendaftaranKolektifId, $kodePendaftaran, $jalur, client_ip(), Auth::id()]
            );

            // Simpan dokumen upload ke peserta_dokumen
            if ($storedFoto) {
                Database::execute(
                    "INSERT INTO peserta_dokumen (kegiatan_id, peserta_id, jenis_dokumen, file_id, status_verifikasi)
                     VALUES (?, ?, 'foto', ?, 'menunggu_verifikasi')",
                    [$kegiatanId, $pesertaId, $storedFoto['id']]
                );
            }
            if ($storedSurat) {
                Database::execute(
                    "INSERT INTO peserta_dokumen (kegiatan_id, peserta_id, jenis_dokumen, file_id, status_verifikasi)
                     VALUES (?, ?, 'surat_tugas', ?, 'menunggu_verifikasi')",
                    [$kegiatanId, $pesertaId, $storedSurat['id']]
                );
            }

            // Inisialisasi baris registrasi_ulang (belum_hadir)
            Database::execute(
                "INSERT IGNORE INTO registrasi_ulang (kegiatan_id, peserta_id, status_checkin) VALUES (?, ?, 'belum_hadir')",
                [$kegiatanId, $pesertaId]
            );

            // Hitung otomatis hak penerimaan barang berdasarkan paket meeting kategori peserta
            self::syncHakPenerimaan($kegiatanId, $pesertaId, $kategoriId);

            AuditLogger::log('pendaftaran', 'register_' . $jalur, 'peserta', $pesertaId, null, [
                'orang_id' => $orangId,
                'nik' => $orang['nik'],
                'no_registrasi' => $noReg,
            ], 'Pendaftaran peserta berhasil', $kegiatanId);

            return [
                'peserta_id' => $pesertaId,
                'orang_id' => $orangId,
                'nik' => $orang['nik'],
                'no_registrasi' => $noReg,
                'qr_token' => $qrToken,
                'kode_pendaftaran' => $kodePendaftaran,
                'status_pendaftaran' => $statusDaftar,
                'status_verifikasi_dokumen' => $statusDoc,
                'portal_username' => $orang['nik'],
                '_orang' => $orang,
            ];
        });

        try {
            NotificationService::notifyRegistration($res['_orang'], $kegiatan, $res['no_registrasi']);
        } catch (\Throwable) {
        }
        unset($res['_orang']);
        return $res;
    }

    public static function syncHakPenerimaan(int $kegiatanId, int $pesertaId, int $kategoriPesertaId): void
    {
        $items = Database::fetchAll(
            "SELECT pd.barang_id, pd.jumlah
             FROM paket_meeting pm
             JOIN paket_detail pd ON pd.paket_id = pm.id
             WHERE pm.kegiatan_id = ? AND pm.kategori_peserta_id = ? AND pm.is_active = 1",
            [$kegiatanId, $kategoriPesertaId]
        );
        foreach ($items as $it) {
            Database::execute(
                "INSERT INTO hak_penerimaan (kegiatan_id, peserta_id, barang_id, qty_hak, qty_diterima, status)
                 VALUES (?, ?, ?, ?, 0, 'belum')
                 ON DUPLICATE KEY UPDATE qty_hak = VALUES(qty_hak)",
                [$kegiatanId, $pesertaId, $it['barang_id'], $it['jumlah']]
            );
        }
    }

    public static function generateNoRegistrasi(int $kegiatanId, string $kodeKegiatan): string
    {
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($kodeKegiatan));
        $prefix = substr($prefix, 0, 10) ?: 'EV' . $kegiatanId;
        $count = (int) Database::fetchColumn("SELECT COUNT(*) FROM peserta WHERE kegiatan_id = ?", [$kegiatanId]);
        $seq = $count + 1;
        do {
            $candidate = $prefix . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM peserta WHERE kegiatan_id = ? AND no_registrasi = ?",
                [$kegiatanId, $candidate]
            );
            if ($exists === 0) {
                return $candidate;
            }
            $seq++;
        } while (true);
    }

    private static function ensureParticipantUser(array $orang, string $noReg): ?int
    {
        // Cari berdasarkan username = nik atau email
        $existing = Database::fetchOne("SELECT id FROM users WHERE username = ?", [$orang['nik']]);
        if ($existing) {
            return (int) $existing['id'];
        }
        if (!empty($orang['email'])) {
            $byEmail = Database::fetchOne("SELECT id FROM users WHERE email = ?", [$orang['email']]);
            if ($byEmail) {
                return (int) $byEmail['id'];
            }
        }

        // Buat akun portal peserta (password awal = tanggal_lahir YYYYMMDD atau 6 digit terakhir NIK)
        $defaultPass = !empty($orang['tanggal_lahir']) ? str_replace('-', '', $orang['tanggal_lahir']) : substr($orang['nik'], -6);
        $email = !empty($orang['email']) ? $orang['email'] : strtolower($orang['nik']) . '@peserta.pmi-jateng.local';
        if (Database::fetchOne("SELECT id FROM users WHERE email = ?", [$email])) {
            $email = strtolower($orang['nik']) . '.' . bin2hex(random_bytes(2)) . '@peserta.pmi-jateng.local';
        }
        $hash = password_hash($defaultPass, PASSWORD_BCRYPT, ['cost' => 10]);

        Database::execute(
            "INSERT INTO users (pmi_kabupaten_id, username, email, password_hash, nama_lengkap, no_hp, is_active, must_change_password)
             VALUES (?, ?, ?, ?, ?, ?, 1, 1)",
            [
                $orang['pmi_kabupaten_id'] ?: null,
                $orang['nik'],
                $email,
                $hash,
                $orang['nama_lengkap'],
                $orang['no_hp'] ?? null,
            ]
        );
        $uid = Database::lastInsertId();
        $roleId = Database::fetchColumn("SELECT id FROM roles WHERE slug = 'peserta'");
        if ($roleId) {
            Database::execute("INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)", [$uid, $roleId]);
        }
        return $uid;
    }
}
