<?php
$isEdit = !empty($kegiatan);
$action = $isEdit ? url('/kegiatan/' . (int) $kegiatan['id'] . '/update') : url('/kegiatan/store');
$val = fn(string $key, mixed $default = '') => $isEdit ? ($kegiatan[$key] ?? $default) : old($key, $default);
$cfg = fn(string $key, mixed $default = 1) => $isEdit ? ($pengaturan[$key] ?? $default) : $default;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><?= e($pageTitle) ?></h4>
  <a href="<?= e(url('/kegiatan')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header">Informasi Utama Kegiatan</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Kode Kegiatan *</label>
              <input type="text" name="kode_kegiatan" class="form-control form-control-sm" value="<?= e($val('kode_kegiatan')) ?>" placeholder="RAKORWIL2026" required>
            </div>
            <div class="col-md-8">
              <label class="form-label small fw-semibold">Nama Kegiatan *</label>
              <input type="text" name="nama_kegiatan" class="form-control form-control-sm" value="<?= e($val('nama_kegiatan')) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Jenis Kegiatan *</label>
              <input type="text" name="jenis_kegiatan" class="form-control form-control-sm" value="<?= e($val('jenis_kegiatan')) ?>" placeholder="Rapat Koordinasi Wilayah / Pelatihan / Musprov" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Slug URL Publik (Opsional)</label>
              <input type="text" name="slug" class="form-control form-control-sm" value="<?= e($val('slug')) ?>" placeholder="rakorwil-2026">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Penyelenggara</label>
              <input type="text" name="penyelenggara" class="form-control form-control-sm" value="<?= e($val('penyelenggara', 'PMI Provinsi Jawa Tengah')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Status Kegiatan</label>
              <select name="status" class="form-select form-select-sm">
                <?php foreach ($statusList as $sKey => $sLabel): ?>
                  <option value="<?= e($sKey) ?>" <?= $val('status', 'draft') === $sKey ? 'selected' : '' ?>><?= e($sLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Tanggal Mulai *</label>
              <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= e($val('tanggal_mulai')) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Tanggal Selesai *</label>
              <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?= e($val('tanggal_selesai')) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Kuota Peserta (0 = Tanpa Batas)</label>
              <input type="number" name="kuota_peserta" class="form-control form-control-sm" value="<?= e($val('kuota_peserta', 0)) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Periode Daftar Mulai</label>
              <input type="datetime-local" name="pendaftaran_mulai" class="form-control form-control-sm" value="<?= !empty($val('pendaftaran_mulai')) ? date('Y-m-d\TH:i', strtotime($val('pendaftaran_mulai'))) : '' ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Periode Daftar Selesai</label>
              <input type="datetime-local" name="pendaftaran_selesai" class="form-control form-control-sm" value="<?= !empty($val('pendaftaran_selesai')) ? date('Y-m-d\TH:i', strtotime($val('pendaftaran_selesai'))) : '' ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Lokasi / Gedung *</label>
              <input type="text" name="lokasi" class="form-control form-control-sm" value="<?= e($val('lokasi')) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Kontak Panitia (Nama / Info)</label>
              <input type="text" name="kontak_panitia" class="form-control form-control-sm" value="<?= e($val('kontak_panitia')) ?>" placeholder="Sekretariat Panitia PMI Jateng">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">No. WhatsApp Panitia</label>
              <input type="text" name="kontak_panitia_wa" class="form-control form-control-sm" value="<?= e($val('kontak_panitia_wa')) ?>" placeholder="6281234567890">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Email Panitia</label>
              <input type="email" name="kontak_panitia_email" class="form-control form-control-sm" value="<?= e($val('kontak_panitia_email')) ?>" placeholder="panitia@pmi-jateng.or.id">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Alamat Lengkap</label>
              <textarea name="alamat" class="form-control form-control-sm" rows="2"><?= e($val('alamat')) ?></textarea>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Latitude Peta (Opsional)</label>
              <input type="text" name="latitude" class="form-control form-control-sm" value="<?= e($val('latitude')) ?>" placeholder="-7.005145">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Longitude Peta (Opsional)</label>
              <input type="text" name="longitude" class="form-control form-control-sm" value="<?= e($val('longitude')) ?>" placeholder="110.438125">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Link Google Maps / Embed URL (Opsional)</label>
              <input type="url" name="map_url" class="form-control form-control-sm" value="<?= e($val('map_url')) ?>" placeholder="https://maps.google.com/...">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Deskripsi Kegiatan</label>
              <textarea name="deskripsi" class="form-control form-control-sm" rows="3"><?= e($val('deskripsi')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Informasi Hotel & Akomodasi (Publik)</label>
              <textarea name="info_hotel" class="form-control form-control-sm" rows="2"><?= e($val('info_hotel')) ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Tata Tertib Kegiatan</label>
              <textarea name="tata_tertib" class="form-control form-control-sm" rows="2"><?= e($val('tata_tertib')) ?></textarea>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Logo Kegiatan (PNG/JPG/WEBP, maks. 10 MB)</label>
              <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Banner / Carousel (PNG/JPG/WEBP, maks. 10 MB)</label>
              <input type="file" name="banner_file" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Foto Tempat / Venue (PNG/JPG/WEBP, maks. 10 MB)</label>
              <input type="file" name="foto_lokasi_file" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-3">
        <div class="card-header">Pengaturan Pendaftaran, Dokumen & Modul</div>
        <div class="card-body small">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="izin_daftar_mandiri" value="1" <?= (int) $cfg('izin_daftar_mandiri', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Aktifkan Pendaftaran Mandiri (Publik)</label>
          </div>
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="izin_daftar_kolektif" value="1" <?= (int) $cfg('izin_daftar_kolektif', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Aktifkan Pendaftaran Kolektif Kab/Kota</label>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Batas Waktu Perubahan Data</label>
            <input type="datetime-local" name="batas_ubah_data" class="form-control form-control-sm" value="<?= !empty($cfg('batas_ubah_data', '')) ? date('Y-m-d\TH:i', strtotime((string) $cfg('batas_ubah_data', ''))) : '' ?>">
          </div>
          <hr>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="foto_wajib" value="1" <?= (int) $cfg('foto_wajib', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Foto Peserta Wajib</label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="surat_tugas_wajib" value="1" <?= (int) $cfg('surat_tugas_wajib', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Surat Tugas PDF Wajib</label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="wajib_verifikasi_sebelum_setujui" value="1" <?= (int) $cfg('wajib_verifikasi_sebelum_setujui', 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Wajib Dokumen Terverifikasi sebelum Disetujui</label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="wajib_nik" value="1" <?= (int) $cfg('wajib_nik', 0) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">NIK Wajib diisi</label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="wajib_tgl_lahir" value="1" <?= (int) $cfg('wajib_tgl_lahir', 0) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Tanggal Lahir Wajib diisi</label>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="wajib_alamat" value="1" <?= (int) $cfg('wajib_alamat', 0) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label">Alamat Wajib diisi</label>
          </div>
          <hr>
          <div class="mb-2">
            <label class="form-label fw-semibold">Aturan Gender Kamar</label>
            <select name="aturan_gender_kamar" class="form-select form-select-sm">
              <option value="pisah" <?= $cfg('aturan_gender_kamar', 'pisah') === 'pisah' ? 'selected' : '' ?>>Pisah Laki-laki & Perempuan</option>
              <option value="bebas" <?= $cfg('aturan_gender_kamar', 'pisah') === 'bebas' ? 'selected' : '' ?>>Bebas / Keluarga</option>
            </select>
          </div>
          <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="aktifkan_akomodasi" value="1" <?= (int) $cfg('aktifkan_akomodasi', 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label">Aktifkan Akomodasi</label></div>
          <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="aktifkan_paket_meeting" value="1" <?= (int) $cfg('aktifkan_paket_meeting', 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label">Aktifkan Paket Meeting</label></div>
          <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="aktifkan_idcard" value="1" <?= (int) $cfg('aktifkan_idcard', 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label">Aktifkan ID Card</label></div>
          <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="aktifkan_materi" value="1" <?= (int) $cfg('aktifkan_materi', 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label">Aktifkan Materi</label></div>
          <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="aktifkan_sertifikat" value="1" <?= (int) $cfg('aktifkan_sertifikat', 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label">Aktifkan Sertifikat</label></div>
          <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="akses_peserta_portal" value="1" <?= (int) $cfg('akses_peserta_portal', 1) === 1 ? 'checked' : '' ?>> <label class="form-check-label">Izinkan Akses Portal Peserta</label></div>

          <button type="submit" class="btn btn-pmi w-100 fw-semibold"><i class="bi bi-save me-1"></i>Simpan Kegiatan</button>
        </div>
      </div>
    </div>
  </div>
</form>
