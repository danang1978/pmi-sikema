# DATABASE_DESIGN.md
## Desain Basis Data Relasional — SIM-KEGIATAN PMI

Engine: **InnoDB** | Charset: **utf8mb4** | Collation: **utf8mb4_unicode_ci**

---

### 1. Kelompok Tabel Master & RBAC

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `pmi_kabupaten` | Master PMI Provinsi Jawa Tengah (1) + 35 PMI Kab/Kota | `UNIQUE(kode)`, `INDEX(tipe, is_active)` |
| `users` | Akun pengguna (Admin, Panitia, Kab/Kota, Pimpinan, Peserta) | `UNIQUE(username)`, `UNIQUE(email)`, `FK pmi_kabupaten_id` |
| `roles` | 12 Role sistem (Super Admin s/d Peserta) | `UNIQUE(slug)` |
| `permissions` | Permission granular (`modul.aksi`: view, create, edit, delete, verify, approve, export, print, merge) | `UNIQUE(slug)` |
| `role_permissions` | Relasi M:N `roles` ↔ `permissions` | `PK(role_id, permission_id)` |
| `user_roles` | Relasi M:N `users` ↔ `roles` | `PK(user_id, role_id)` |
| `master_jenis_peserta` | Jenis peserta (Pengurus, Pegawai, Relawan KSR/TSR, PMR, Undangan) | `UNIQUE(kode)` |
| `master_jabatan` | Master jabatan organisasi PMI | `UNIQUE(kode)` |
| `master_kategori_peserta` | Kategori kepesertaan (Peserta, Panitia, Narasumber, VIP, Peninjau) | `UNIQUE(kode)` |
| `master_ukuran_kaos` | Ukuran kaos (S, M, L, XL, XXL, XXXL, dst) | `UNIQUE(kode)` |
| `master_kategori_barang` | Kategori perlengkapan/barang | `UNIQUE(kode)` |
| `master_satuan_barang` | Satuan barang (Pcs, Paket, Buah, Stel, Rim) | `UNIQUE(kode)` |
| `master_jenis_kamar` | Tipe kamar (Standard, Twin, Deluxe, Suite, Barak/Asrama) | `UNIQUE(kode)` |
| `master_jenis_agenda` | Jenis agenda (Pleno, Komisi, Materi, Apel, Rapat, Praktik) | `UNIQUE(kode)` |
| `master_narasumber` | Master data narasumber/fasilitator | `INDEX(nama_lengkap)` |

---

### 2. Kelompok Tabel Multi-Event Kegiatan

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `kegiatan` | Data utama kegiatan multi-event | `UNIQUE(kode_kegiatan)`, `UNIQUE(slug)`, `INDEX(status, tanggal_mulai)` |
| `kegiatan_pengaturan` | Pengaturan registrasi, kuota, batas ubah data, wajib foto/surat tugas, auto-approve | `UNIQUE(kegiatan_id)` FK `kegiatan` |
| `kegiatan_panitia` | Penugasan panitia/petugas per kegiatan (`user_id`, `peran_panitia`) | `UNIQUE(kegiatan_id, user_id)`, FK `kegiatan`, `users` |
| `kegiatan_pengumuman` | Pengumuman per kegiatan (publik & peserta) | `INDEX(kegiatan_id, is_published, published_at)` |

---

### 3. Kelompok Tabel Database Induk Peserta (`orang`) & Kepesertaan (`peserta`)

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `orang` | **Master Identitas Orang** (Database Induk Peserta). Menyimpan `no_mis` permanen unik | `UNIQUE(no_mis)`, `INDEX(nama_lengkap)`, `INDEX(no_hp)`, `INDEX(pmi_kabupaten_id, status_data)`, `FK merged_into_id -> orang.id` |
| `orang_riwayat_perubahan` | Audit perubahan field identitas induk (`orang`) dengan nilai lama & baru | `INDEX(orang_id, created_at)` |
| `orang_merge_log` | Log penggabungan data ganda (primary, merged, old_no_mis, snapshot) | `UNIQUE(old_no_mis)`, `INDEX(primary_orang_id)` |
| `peserta` | **Data Kepesertaan Kegiatan** + snapshot identitas saat mendaftar | `UNIQUE(kegiatan_id, no_registrasi)`, `UNIQUE(qr_token)`, `UNIQUE(kegiatan_id, orang_id)`, `INDEX(kegiatan_id, pmi_kabupaten_id, status_pendaftaran)` |
| `peserta_dokumen` | Dokumen peserta per kegiatan (`foto`, `surat_tugas`, `lainnya`) | `INDEX(kegiatan_id, peserta_id, jenis_dokumen)` |
| `verifikasi_dokumen` | Riwayat pemeriksaan dokumen & catatan koreksi oleh petugas | `INDEX(kegiatan_id, peserta_id, created_at)` |

> **Catatan Snapshot**: Tabel `peserta` menyimpan `snapshot_nama`, `snapshot_pmi_kabupaten_id`, `snapshot_jabatan`, `snapshot_no_hp`, `snapshot_email`, `snapshot_jenis_kelamin`, `snapshot_foto_file_id` sehingga laporan historis kegiatan tidak terpengaruh pembaruan profil `orang`.

---

### 4. Kelompok Tabel Pendaftaran

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `pendaftaran` | Transaksi pendaftaran individu (jalur mandiri, kolektif, manual) | `UNIQUE(kode_pendaftaran)`, `INDEX(kegiatan_id, jalur)` |
| `pendaftaran_kolektif` | Header pendaftaran kolektif oleh Admin PMI Kab/Kota | `UNIQUE(kode_kolektif)`, `INDEX(kegiatan_id, pmi_kabupaten_id)` |
| `pendaftaran_import_log` | Log import Excel pendaftaran kolektif (total, sukses, gagal, detail error JSON) | `INDEX(kegiatan_id, pmi_kabupaten_id)` |

---

### 5. Kelompok Tabel Operasional: Check-in, Agenda, Presensi

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `registrasi_ulang` | Check-in kedatangan peserta (1 row per peserta per kegiatan) | `UNIQUE(kegiatan_id, peserta_id)`, `INDEX(status_checkin)` |
| `registrasi_ulang_log` | Log pembatalan/override check-in | `INDEX(registrasi_ulang_id)` |
| `agenda` | Jadwal/sesi agenda kegiatan + `qr_token` agenda | `UNIQUE(qr_token)`, `INDEX(kegiatan_id, tanggal, jam_mulai)` |
| `agenda_narasumber` | Relasi M:N agenda ↔ narasumber & peran (`narasumber`/`moderator`) | `PK(agenda_id, narasumber_id, peran)` |
| `presensi` | **Tabel Tunggal Presensi** (metode QR & Manual) | `UNIQUE(kegiatan_id, agenda_id, peserta_id)`, `INDEX(kegiatan_id, status_presensi)` |
| `presensi_log` | Audit perubahan / input manual presensi wajib alasan | `INDEX(presensi_id, created_at)` |

---

### 6. Kelompok Tabel Akomodasi & Kamar

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `hotel` | Master hotel/penginapan (bisa terkait per kegiatan atau reusable) | `INDEX(nama_hotel)` |
| `kamar` | Daftar kamar per kegiatan di hotel tertentu (`kapasitas`, `gender_rule`, `status`) | `UNIQUE(kegiatan_id, hotel_id, nomor_kamar)`, `INDEX(kegiatan_id, status)` |
| `kamar_penghuni` | Penempatan peserta di kamar (`tanggal_checkin`, `tanggal_checkout`, `status_huni`) | `INDEX(kegiatan_id, kamar_id, status_huni)`, `INDEX(kegiatan_id, peserta_id)` |
| `kamar_riwayat` | Riwayat penempatan, pemindahan, check-in, check-out kamar | `INDEX(kegiatan_id, peserta_id, created_at)` |

---

### 7. Kelompok Tabel Perlengkapan & Paket Meeting

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `barang` | Master barang perlengkapan & stok dasar | `UNIQUE(kode_barang)` |
| `paket_meeting` | Paket penerimaan per kegiatan & kategori peserta | `INDEX(kegiatan_id, kategori_peserta_id)` |
| `paket_detail` | Rincian barang & qty per paket | `UNIQUE(paket_id, barang_id)` |
| `hak_penerimaan` | Hak penerimaan perlengkapan per peserta per kegiatan | `UNIQUE(kegiatan_id, peserta_id, barang_id)` |
| `stok_barang` | Stok barang per kegiatan | `UNIQUE(kegiatan_id, barang_id)` |
| `stok_mutasi` | Mutasi stok masuk/keluar/penyesuaian | `INDEX(kegiatan_id, barang_id, created_at)` |
| `distribusi_barang` | Header transaksi penyerahan perlengkapan (QR/Manual) | `UNIQUE(kode_distribusi)`, `INDEX(kegiatan_id, peserta_id)` |
| `distribusi_detail` | Detail barang diserahkan, qty, status override | `INDEX(distribusi_id, barang_id)` |

---

### 8. Kelompok Tabel ID Card, Materi, Sertifikat, Sistem

| Tabel | Fungsi | Constraint & Index Kunci |
|---|---|---|
| `template_idcard` | Template ID Card per kegiatan & kategori (portrait/landscape, ukuran mm, background depan/belakang) | `INDEX(kegiatan_id, kategori_peserta_id)` |
| `template_idcard_element` | Posisi X/Y, lebar, tinggi, font, warna, sisi (`depan`/`belakang`) tiap elemen | `INDEX(template_idcard_id)` |
| `idcard_log` | Log cetak & cetak ulang ID Card | `INDEX(kegiatan_id, peserta_id, created_at)` |
| `materi_kategori` | Kategori materi (Kebijakan, Teknis, Panduan, Presentasi) | `UNIQUE(kode)` |
| `materi_kegiatan` | Metadata materi per kegiatan, agenda, narasumber, publikasi, izin lihat/unduh | `INDEX(kegiatan_id, status_publikasi)` |
| `materi_file` | File versi materi terkait `file_storage` | `INDEX(materi_id, versi)` |
| `materi_akses` | Pembatasan hak akses materi per kategori peserta atau peserta tertentu | `INDEX(materi_id, tipe_akses, target_id)` |
| `materi_log` | Log lihat & unduh materi oleh peserta/pengguna | `INDEX(materi_id, action_type, created_at)` |
| `template_sertifikat` | Template sertifikat per kegiatan (background, konfigurasi koordinat, format nomor) | `INDEX(kegiatan_id)` |
| `sertifikat` | Sertifikat terbit per peserta dengan nomor unik & `verify_token` QR | `UNIQUE(nomor_sertifikat)`, `UNIQUE(verify_token)`, `UNIQUE(kegiatan_id, peserta_id)` |
| `file_storage` | Registry seluruh file private/public (UUID, original_name, stored_path, mime_type, size_bytes) | `UNIQUE(uuid)` |
| `audit_log` | Audit trail sistem lintas seluruh modul | `INDEX(modul, aksi, created_at)`, `INDEX(kegiatan_id)` |
| `notifikasi` | Notifikasi dalam aplikasi untuk pengguna | `INDEX(user_id, is_read)` |
| `pengaturan` | Konfigurasi aplikasi (`mis_prefix`, `mis_digits`, `mis_separator`, `max_upload_mb`, dll) | `UNIQUE(setting_key)` |
| `rate_limits` | Pencatatan rate limiting endpoint | `UNIQUE(rate_key)` |
