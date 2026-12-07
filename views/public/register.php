<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="card border-0 shadow-sm overflow-hidden">
      <div class="hero-pmi rounded-0 p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <span class="badge bg-white text-pmi mb-1"><?= e($keg['kode_kegiatan']) ?></span>
          <h4 class="fw-bold text-white mb-0">Formulir Pendaftaran Peserta</h4>
          <small class="opacity-90"><?= e($keg['nama_kegiatan']) ?></small>
        </div>
        <button type="button" class="btn btn-light text-pmi fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCariOrang">
          <i class="bi bi-search me-1"></i>CARI DATABASE PESERTA
        </button>
      </div>

      <div class="card-body p-4">
        <div class="d-flex flex-wrap gap-2 mb-4 pb-3 border-bottom small">
          <span class="badge bg-pmi text-white px-3 py-2">1. Identitas Peserta (NIK)</span>
          <span class="badge bg-light text-dark border px-3 py-2">2. Data Kepesertaan</span>
          <span class="badge bg-light text-dark border px-3 py-2">3. Upload Foto &amp; Surat Tugas</span>
        </div>

        <div class="alert alert-light border small d-flex align-items-center gap-2 mb-4">
          <i class="bi bi-lightbulb-fill text-warning fs-5"></i>
          <div>
            Sudah pernah ikut kegiatan PMI Jawa Tengah? Klik <strong>CARI DATABASE PESERTA</strong> di atas untuk mengisi biodata otomatis menggunakan <strong>NIK</strong> atau <strong>Nama Lengkap</strong> Anda.
          </div>
        </div>

        <div id="selectedOrangBanner" class="alert alert-success border-0 shadow-sm small d-none"></div>

        <form id="formPublicRegister" method="POST" action="<?= e(url('/event/' . $keg['slug'] . '/daftar')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="orang_id" value="">

          <h6 class="fw-bold text-pmi border-bottom pb-2 mb-3">1. Identitas Peserta</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Asal PMI Kabupaten/Kota *</label>
              <select name="pmi_kabupaten_id" class="form-select" required>
                <option value="">-- Pilih PMI --</option>
                <?php foreach ($pmiList as $pmi): ?>
                  <option value="<?= (int) $pmi['id'] ?>" <?= (string) old('pmi_kabupaten_id') === (string) $pmi['id'] ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Nama Lengkap *</label>
              <input type="text" name="nama_lengkap" class="form-control" value="<?= e(old('nama_lengkap')) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Jenis Kelamin *</label>
              <select name="jenis_kelamin" class="form-select" required>
                <option value="L" <?= old('jenis_kelamin') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                <option value="P" <?= old('jenis_kelamin') === 'P' ? 'selected' : '' ?>>Perempuan</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">NIK (Identitas Unik) *</label>
              <input type="text" name="nik" class="form-control" value="<?= e(old('nik')) ?>" placeholder="16 digit NIK" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Nomor WhatsApp / HP *</label>
              <input type="text" name="no_hp" class="form-control" value="<?= e(old('no_hp')) ?>" placeholder="0812..." required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Tempat Lahir</label>
              <input type="text" name="tempat_lahir" class="form-control" value="<?= e(old('tempat_lahir')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Tanggal Lahir <?= (int) ($keg['wajib_tgl_lahir'] ?? 0) === 1 ? '*' : '' ?></label>
              <input type="date" name="tanggal_lahir" class="form-control" value="<?= e(old('tanggal_lahir')) ?>" <?= (int) ($keg['wajib_tgl_lahir'] ?? 0) === 1 ? 'required' : '' ?>>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Email</label>
              <input type="email" name="email" class="form-control" value="<?= e(old('email')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Jabatan di PMI</label>
              <select name="jabatan_id" class="form-select">
                <option value="">-- Pilih Jabatan --</option>
                <?php foreach ($jabatanList as $j): ?><option value="<?= (int) $j['id'] ?>"><?= e($j['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Jabatan (Teks Tambahan)</label>
              <input type="text" name="jabatan_teks" class="form-control" value="<?= e(old('jabatan_teks')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Alamat <?= (int) ($keg['wajib_alamat'] ?? 0) === 1 ? '*' : '(Opsional)' ?></label>
              <textarea name="alamat" class="form-control" rows="2" <?= (int) ($keg['wajib_alamat'] ?? 0) === 1 ? 'required' : '' ?>><?= e(old('alamat')) ?></textarea>
            </div>
          </div>

          <h6 class="fw-bold text-pmi border-bottom pb-2 mb-3">2. Data Kepesertaan &amp; Kehadiran</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Kategori Peserta *</label>
              <select name="kategori_peserta_id" class="form-select" required>
                <?php foreach ($kategoriList as $k): ?><option value="<?= (int) $k['id'] ?>"><?= e($k['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Jenis Peserta</label>
              <select name="jenis_peserta_id" class="form-select">
                <option value="">-- Pilih --</option>
                <?php foreach ($jenisList as $jn): ?><option value="<?= (int) $jn['id'] ?>"><?= e($jn['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Ukuran Kaos</label>
              <select name="ukuran_kaos_id" class="form-select">
                <option value="">-- Pilih Ukuran --</option>
                <?php foreach ($kaosList as $uk): ?><option value="<?= (int) $uk['id'] ?>"><?= e($uk['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Tanggal Kedatangan</label>
              <input type="date" name="tanggal_datang" class="form-control" value="<?= e(old('tanggal_datang', $keg['tanggal_mulai'])) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Tanggal Kepulangan</label>
              <input type="date" name="tanggal_pulang" class="form-control" value="<?= e(old('tanggal_pulang', $keg['tanggal_selesai'])) ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="butuh_kamar" value="1" id="pubKamar">
                <label class="form-check-label small fw-semibold" for="pubKamar">Membutuhkan Kamar Penginapan</label>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Catatan Tambahan</label>
              <textarea name="catatan" class="form-control" rows="2"></textarea>
            </div>
          </div>

          <h6 class="fw-bold text-pmi border-bottom pb-2 mb-3">3. Lampiran Dokumen</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <div class="p-3 border rounded-3 bg-light">
                <label class="form-label small fw-semibold">Foto Peserta (JPG/PNG) <?= (int) ($keg['foto_wajib'] ?? 1) === 1 ? '*' : '(Opsional)' ?></label>
                <input type="file" name="foto_peserta" accept="image/jpeg,image/png" class="form-control form-control-sm" <?= (int) ($keg['foto_wajib'] ?? 1) === 1 ? 'required' : '' ?>>
              </div>
            </div>
            <div class="col-md-6">
              <div class="p-3 border rounded-3 bg-light">
                <label class="form-label small fw-semibold">Surat Tugas (PDF) <?= (int) ($keg['surat_tugas_wajib'] ?? 1) === 1 ? '*' : '(Opsional)' ?></label>
                <input type="file" name="surat_tugas" accept="application/pdf" class="form-control form-control-sm" <?= (int) ($keg['surat_tugas_wajib'] ?? 1) === 1 ? 'required' : '' ?>>
              </div>
            </div>
          </div>

          <?php $captchaNs = 'register'; require dirname(__DIR__) . '/components/captcha_field.php'; ?>

          <div class="d-flex justify-content-between pt-2">
            <a href="<?= e(url('/event/' . $keg['slug'])) ?>" class="btn btn-outline-secondary">Kembali</a>
            <button type="submit" class="btn btn-pmi px-4 fw-bold"><i class="bi bi-send me-1"></i>Kirim Pendaftaran</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require dirname(__DIR__) . '/components/modal_cari_orang.php'; ?>
<?php
$extraScripts = '<script src="' . e(url('/assets/js/orang-search.js')) . '"></script><script>
document.addEventListener("DOMContentLoaded", function() {
  OrangSearch.init({
    searchUrl: "' . e(url('/api/orang/search')) . '",
    dupCheckUrl: "' . e(url('/api/orang/check-duplicate')) . '",
    formSelector: "#formPublicRegister",
    onSelect: function() {
      const fotoInput = document.querySelector("#formPublicRegister [name=foto_peserta]");
      if (fotoInput) fotoInput.removeAttribute("required");
    }
  });
});
</script>';
?>
