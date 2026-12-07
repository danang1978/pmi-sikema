<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Sertifikat Elektronik & Verifikasi QR</h4>
</div>

<?php if (!$kegiatanId): ?>
  <div class="alert alert-warning">Pilih kegiatan aktif terlebih dahulu.</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Konfigurasi Template Sertifikat</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/sertifikat/template')) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-md-7"><label class="form-label small fw-semibold">Nama Template</label><input type="text" name="nama_template" class="form-control form-control-sm" value="<?= e($template['nama_template'] ?? 'Template Sertifikat Standar') ?>"></div>
            <div class="col-md-5"><label class="form-label small fw-semibold">Orientasi</label><select name="orientasi" class="form-select form-select-sm"><option value="landscape" <?= ($template['orientasi'] ?? 'landscape') === 'landscape' ? 'selected' : '' ?>>Landscape</option><option value="portrait" <?= ($template['orientasi'] ?? '') === 'portrait' ? 'selected' : '' ?>>Portrait</option></select></div>
            <div class="col-12"><label class="form-label small fw-semibold">Format Nomor</label><input type="text" name="format_nomor" class="form-control form-control-sm" value="<?= e($template['format_nomor'] ?? 'PMI-JTG/{KODE}/{TAHUN}/{SEQ}') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Teks Pembuka</label><input type="text" name="teks_pembuka" class="form-control form-control-sm" value="<?= e($template['teks_pembuka'] ?? 'Diberikan kepada:') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Teks Peran</label><input type="text" name="teks_peran" class="form-control form-control-sm" value="<?= e($template['teks_peran'] ?? 'Atas partisipasinya sebagai {KATEGORI} dalam kegiatan:') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Penandatangan</label><input type="text" name="penandatangan_nama" class="form-control form-control-sm" value="<?= e($template['penandatangan_nama'] ?? 'Ketua Pengurus PMI Provinsi Jawa Tengah') ?>"></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Jabatan Penandatangan</label><input type="text" name="penandatangan_jabatan" class="form-control form-control-sm" value="<?= e($template['penandatangan_jabatan'] ?? 'Ketua PMI Provinsi Jawa Tengah') ?>"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Upload Background Template (Opsional JPG/PNG)</label><input type="file" name="background_file" accept="image/png,image/jpeg" class="form-control form-control-sm"></div>
          </div>
          <button type="submit" class="btn btn-outline-pmi btn-sm mt-3">Simpan Template</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Terbitkan Sertifikat (Individual / Massal)</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/sertifikat/generate')) ?>" class="mb-3">
          <?= csrf_field() ?>
          <label class="form-label small fw-semibold">Pilih Peserta (atau kosongkan untuk Generate Massal <?= count($eligiblePeserta) ?> peserta)</label>
          <select name="peserta_id" class="form-select form-select-sm mb-3">
            <option value="">-- Generate Massal Semua Peserta Belum Punya Sertifikat (<?= count($eligiblePeserta) ?>) --</option>
            <?php foreach ($eligiblePeserta as $ep): ?>
              <option value="<?= (int) $ep['id'] ?>"><?= e($ep['no_registrasi']) ?> — <?= e($ep['snapshot_nama']) ?> (<?= e($ep['pmi_nama'] ?? '-') ?>)</option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-pmi btn-sm w-100"><i class="bi bi-award me-1"></i>Generate Sertifikat Sekarang</button>
        </form>
        <div class="alert alert-light border small mb-0">
          Validasi keaslian sertifikat tersedia untuk publik di <a href="<?= e(url('/verifikasi-sertifikat')) ?>" target="_blank">/verifikasi-sertifikat</a>.
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Daftar Sertifikat Diterbitkan (<?= (int) ($totalCerts ?? 0) ?>)</div>
  <div class="card-body table-responsive">
    <table id="tblSertifikat" class="table table-hover table-sm align-middle w-100">
      <thead><tr><th>Nomor Sertifikat</th><th>Peserta</th><th>Asal PMI &amp; Kategori</th><th>Tanggal Terbit</th><th>Aksi</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
$certDtUrl = url('/api/sertifikat/datatables');
$certPdfBase = url('/sertifikat/');
$certVerifyBase = url('/verifikasi-sertifikat?token=');
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  SimPmi.serverTable("#tblSertifikat", {
    url: ' . json_encode($certDtUrl) . ',
    columns: [
      { data: "nomor_sertifikat", render: v => `<code>${SimPmi.esc(v)}</code>` },
      { data: "snapshot_nama", render: (v, t, r) => `<div class="fw-semibold">${SimPmi.esc(v)}</div><small class="text-muted">${SimPmi.esc(r.no_registrasi)}</small>` },
      { data: "pmi_nama", render: (v, t, r) => `<span class="small">${SimPmi.esc(v || "-")} — ${SimPmi.esc(r.kategori_nama || "-")}</span>` },
      { data: "tanggal_terbit", render: v => `<span class="small">${SimPmi.esc(v)}</span>` },
      { data: null, orderable: false, render: r => `<a href="' . e($certPdfBase) . '${Number(r.id)}/pdf" target="_blank" class="btn btn-sm btn-outline-danger py-0 px-2">PDF</a> <a href="' . e($certVerifyBase) . '${encodeURIComponent(r.verify_token || "")}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">Cek</a>` }
    ]
  });
});
</script>';
?>
