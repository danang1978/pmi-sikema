<?php
$fotoUrl = !empty($p['foto_uuid']) ? url('/file/orang-foto/' . $p['foto_uuid']) : url('/assets/images/default-avatar.svg');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h4 class="fw-bold mb-0"><?= e($p['snapshot_nama']) ?></h4>
    <small class="text-muted">No. Registrasi: <strong><?= e($p['no_registrasi']) ?></strong> | NIK: <a href="<?= e(url('/orang/' . (int) $p['orang_id'])) ?>"><?= e($p['nik']) ?></a></small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/peserta/' . (int) $p['id'] . '/bukti-pdf')) ?>" target="_blank" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Bukti PDF</a>
    <a href="<?= e(url('/dokumen-verifikasi/' . (int) $p['id'])) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-check me-1"></i>Verifikasi Dokumen</a>
    <a href="<?= e(url('/peserta')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card p-3 text-center mb-3">
      <img src="<?= e($fotoUrl) ?>" class="rounded mx-auto mb-2 border object-fit-cover" width="130" height="160">
      <div class="fw-bold"><?= e($p['snapshot_nama']) ?></div>
      <div class="small text-muted mb-2"><?= e($p['pmi_nama'] ?? '-') ?></div>
      <div class="mb-2">
        <span class="badge <?= status_badge_class($p['status_pendaftaran']) ?>"><?= e($p['status_pendaftaran']) ?></span>
        <span class="badge <?= status_badge_class($p['status_verifikasi_dokumen']) ?>">Dok: <?= e($p['status_verifikasi_dokumen']) ?></span>
      </div>
      <div class="border rounded p-2 bg-light mt-2">
        <img src="<?= e($qrDataUri) ?>" alt="QR Peserta" style="width:150px;height:150px;">
        <div class="small text-muted mt-1">QR Token Individual Kegiatan</div>
      </div>
    </div>

    <?php if (\App\Core\Rbac::can('peserta.approve')): ?>
    <div class="card">
      <div class="card-header">Persetujuan Kepesertaan</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/peserta/' . (int) $p['id'] . '/approve')) ?>" class="d-flex gap-2">
          <?= csrf_field() ?>
          <select name="status_pendaftaran" class="form-select form-select-sm">
            <option value="disetujui" <?= $p['status_pendaftaran'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
            <option value="terverifikasi" <?= $p['status_pendaftaran'] === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
            <option value="perlu_perbaikan" <?= $p['status_pendaftaran'] === 'perlu_perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan</option>
            <option value="ditolak" <?= $p['status_pendaftaran'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
          </select>
          <button type="submit" class="btn btn-pmi btn-sm">Simpan</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-md-8">
    <div class="card mb-3">
      <div class="card-header">Data Khusus Kegiatan (Snapshot Induk Terlindungi)</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/peserta/' . (int) $p['id'] . '/update')) ?>">
          <?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Kategori Peserta</label>
              <select name="kategori_peserta_id" class="form-select form-select-sm">
                <?php foreach ($kategoriList as $k): ?><option value="<?= (int) $k['id'] ?>" <?= (int) $p['kategori_peserta_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Jabatan dalam Kegiatan</label><input type="text" name="jabatan_kegiatan" class="form-control form-control-sm" value="<?= e($p['jabatan_kegiatan'] ?? '') ?>"></div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Ukuran Kaos</label>
              <select name="ukuran_kaos_id" class="form-select form-select-sm">
                <option value="">-- Pilih --</option>
                <?php foreach ($kaosList as $uk): ?><option value="<?= (int) $uk['id'] ?>" <?= (int) $p['ukuran_kaos_id'] === (int) $uk['id'] ? 'selected' : '' ?>><?= e($uk['nama']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal Datang</label><input type="date" name="tanggal_datang" class="form-control form-control-sm" value="<?= e($p['tanggal_datang'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal Pulang</label><input type="date" name="tanggal_pulang" class="form-control form-control-sm" value="<?= e($p['tanggal_pulang'] ?? '') ?>"></div>
            <div class="col-12 mt-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="butuh_kamar" value="1" <?= (int) $p['butuh_kamar'] === 1 ? 'checked' : '' ?>> <label class="form-check-label small">Membutuhkan Kamar Akomodasi</label></div></div>
            <div class="col-12"><label class="form-label small fw-semibold">Catatan</label><textarea name="catatan" class="form-control form-control-sm" rows="2"><?= e($p['catatan'] ?? '') ?></textarea></div>
          </div>
          <?php if (\App\Core\Rbac::can('peserta.edit')): ?>
            <button type="submit" class="btn btn-pmi btn-sm mt-3">Simpan Data Kegiatan</button>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Dokumen Pendaftaran</div>
      <div class="card-body table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Jenis</th><th>File</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php if (empty($dokumen)): ?><tr><td colspan="4" class="text-muted text-center py-3">Belum ada dokumen diunggah.</td></tr>
            <?php else: foreach ($dokumen as $d): ?>
              <tr>
                <td class="text-uppercase small fw-bold"><?= e($d['jenis_dokumen']) ?></td>
                <td class="small"><?= e($d['original_name']) ?></td>
                <td><span class="badge <?= status_badge_class($d['status_verifikasi']) ?>"><?= e($d['status_verifikasi']) ?></span></td>
                <td><a href="<?= e(url('/file/dokumen/' . $d['uuid'])) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0">Lihat</a></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
