<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Rbac;
use App\Services\FileStorageService;

class FileController extends Controller
{
    public function serveOrangFoto(string $uuid): void
    {
        if (!Auth::check()) {
            http_response_code(403);
            die('Akses ditolak.');
        }
        $file = FileStorageService::findByUuid($uuid);
        if (!$file) {
            http_response_code(404);
            die('File tidak ditemukan.');
        }

        // Scope check for admin_kabkota
        if (Rbac::isKabKotaScoped()) {
            $orang = Database::fetchOne("SELECT pmi_kabupaten_id FROM orang WHERE foto_file_id = ?", [$file['id']]);
            if ($orang) {
                Rbac::assertKabupatenAccess((int) $orang['pmi_kabupaten_id']);
            }
        } elseif (Rbac::hasRole('peserta') && !Rbac::canAny(['orang.view', 'peserta.view', 'dokumen.view'])) {
            $own = Database::fetchOne(
                "SELECT p.id FROM peserta p JOIN orang o ON o.id = p.orang_id WHERE p.user_id = ? AND (o.foto_file_id = ? OR p.snapshot_foto_file_id = ?)",
                [Auth::id(), $file['id'], $file['id']]
            );
            if (!$own) {
                Rbac::deny('Anda hanya dapat melihat foto Anda sendiri.');
            }
        }

        FileStorageService::streamFile($file, false);
    }

    public function serveDokumen(string $uuid): void
    {
        if (!Auth::check()) {
            http_response_code(403);
            die('Akses ditolak.');
        }
        $file = FileStorageService::findByUuid($uuid);
        if (!$file) {
            http_response_code(404);
            die('File dokumen tidak ditemukan.');
        }

        $doc = Database::fetchOne(
            "SELECT pd.*, p.snapshot_pmi_kabupaten_id, p.user_id AS peserta_user_id
             FROM peserta_dokumen pd
             JOIN peserta p ON p.id = pd.peserta_id
             WHERE pd.file_id = ?",
            [$file['id']]
        );
        if (!$doc) {
            http_response_code(404);
            die('Dokumen tidak ditemukan.');
        }

        if (Rbac::isKabKotaScoped()) {
            Rbac::assertKabupatenAccess((int) $doc['snapshot_pmi_kabupaten_id']);
        } elseif (!Rbac::canAny(['dokumen.view', 'peserta.view', 'dokumen.verify'])) {
            if ((int) $doc['peserta_user_id'] !== (int) Auth::id()) {
                Rbac::deny('Anda tidak berwenang mengakses dokumen ini.');
            }
        }

        $download = isset($_GET['download']) && $_GET['download'] === '1';
        FileStorageService::streamFile($file, $download);
    }

    public function serveMateri(string $uuid): void
    {
        $file = FileStorageService::findByUuid($uuid);
        if (!$file) {
            http_response_code(404);
            die('File materi tidak ditemukan.');
        }

        $mf = Database::fetchOne(
            "SELECT mf.*, mk.id AS materi_id, mk.kegiatan_id, mk.status_publikasi, mk.boleh_dilihat, mk.boleh_diunduh, mk.mode_akses
             FROM materi_file mf
             JOIN materi_kegiatan mk ON mk.id = mf.materi_id
             WHERE mf.file_id = ?",
            [$file['id']]
        );
        if (!$mf) {
            http_response_code(404);
            die('Materi tidak ditemukan.');
        }

        $download = isset($_GET['download']) && $_GET['download'] === '1';

        // Jika materi bersifat publik & sudah terbit, izinkan akses dari frontend publik (dengan tetap menghormati boleh_dilihat / boleh_diunduh)
        if ($mf['mode_akses'] === 'publik' && $mf['status_publikasi'] === 'terbit') {
            if ($download && (int) $mf['boleh_diunduh'] !== 1) {
                Rbac::deny('Unduhan tidak diizinkan untuk materi ini.');
            }
            if (!$download && (int) $mf['boleh_dilihat'] !== 1) {
                Rbac::deny('Preview tidak diizinkan untuk materi ini.');
            }
            Database::execute(
                "INSERT INTO materi_log (kegiatan_id, materi_id, user_id, peserta_id, action_type, ip_address)
                 VALUES (?, ?, ?, NULL, ?, ?)",
                [$mf['kegiatan_id'], $mf['materi_id'], Auth::id(), $download ? 'download' : 'view', client_ip()]
            );
            FileStorageService::streamFile($file, $download);
        }

        if (!Auth::check()) {
            http_response_code(403);
            die('Silakan login untuk mengakses materi privat ini.');
        }

        $isStaff = Rbac::canAny(['materi.create', 'materi.edit', 'kegiatan.edit', 'pimpinan']) || Rbac::hasRole(['super_admin', 'admin_provinsi', 'admin_kegiatan', 'panitia_materi', 'pimpinan']);

        $pesertaId = null;
        if (!$isStaff) {
            if ($mf['status_publikasi'] !== 'terbit') {
                Rbac::deny('Materi ini belum dipublikasikan.');
            }
            $peserta = Database::fetchOne(
                "SELECT id, kategori_peserta_id FROM peserta WHERE kegiatan_id = ? AND user_id = ? AND status_pendaftaran != 'ditolak' LIMIT 1",
                [$mf['kegiatan_id'], Auth::id()]
            );
            if (!$peserta) {
                Rbac::deny('Anda tidak terdaftar sebagai peserta pada kegiatan materi ini.');
            }
            $pesertaId = (int) $peserta['id'];

            if ($mf['mode_akses'] === 'kategori_tertentu') {
                $allowed = Database::fetchColumn(
                    "SELECT COUNT(*) FROM materi_akses WHERE materi_id = ? AND tipe_akses = 'kategori_peserta' AND target_id = ?",
                    [$mf['materi_id'], $peserta['kategori_peserta_id']]
                );
                if ((int) $allowed === 0) {
                    Rbac::deny('Materi ini dibatasi untuk kategori peserta tertentu.');
                }
            } elseif ($mf['mode_akses'] === 'peserta_tertentu') {
                $allowed = Database::fetchColumn(
                    "SELECT COUNT(*) FROM materi_akses WHERE materi_id = ? AND tipe_akses = 'peserta' AND target_id = ?",
                    [$mf['materi_id'], $peserta['id']]
                );
                if ((int) $allowed === 0) {
                    Rbac::deny('Materi ini dibatasi untuk peserta tertentu.');
                }
            }

            if ($download && (int) $mf['boleh_diunduh'] !== 1) {
                Rbac::deny('Unduhan tidak diizinkan untuk materi ini.');
            }
            if (!$download && (int) $mf['boleh_dilihat'] !== 1) {
                Rbac::deny('Preview tidak diizinkan untuk materi ini.');
            }
        }

        Database::execute(
            "INSERT INTO materi_log (kegiatan_id, materi_id, user_id, peserta_id, action_type, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$mf['kegiatan_id'], $mf['materi_id'], Auth::id(), $pesertaId, $download ? 'download' : 'view', client_ip()]
        );

        FileStorageService::streamFile($file, $download);
    }
}
