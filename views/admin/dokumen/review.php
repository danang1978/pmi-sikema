<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Pemeriksaan Dokumen: <?= e($p['snapshot_nama']) ?></h4>
    <small class="text-muted"><?= e($p['no_registrasi']) ?> | NIK: <?= e($p['nik']) ?> | <?= e($p['pmi_nama'] ?? '-') ?></small>
  </div>
  <a href="<?= e(url('/dokumen-verifikasi')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<!-- Ringkasan Identitas & Asal Jabatan Peserta untuk Pencocokan Dokumen -->
<div class="card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-person-vcard text-pmi me-1"></i>Identitas, Asal PMI &amp; Jabatan Peserta</span>
    <div class="d-flex gap-2">
      <span class="badge <?= status_badge_class($p['status_verifikasi_dokumen']) ?>">Dokumen: <?= e($p['status_verifikasi_dokumen']) ?></span>
      <span class="badge <?= status_badge_class($p['status_pendaftaran']) ?>">Pendaftaran: <?= e($p['status_pendaftaran']) ?></span>
    </div>
  </div>
  <div class="card-body">
    <div class="row g-3 align-items-start small">
      <div class="col-md-4">
        <table class="table table-sm table-borderless mb-0">
          <tr><td class="text-muted" width="125">Nama Lengkap</td><td class="fw-bold"><?= e($p['snapshot_nama']) ?></td></tr>
          <tr><td class="text-muted">NIK</td><td><code><?= e($p['nik']) ?></code></td></tr>
          <tr><td class="text-muted">No. Registrasi</td><td><code><?= e($p['no_registrasi']) ?></code></td></tr>
          <tr><td class="text-muted">Jenis Kelamin</td><td><?= ($p['snapshot_jenis_kelamin'] ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' ?></td></tr>
          <tr><td class="text-muted">Tempat / Tgl Lahir</td><td><?= e($p['tempat_lahir'] ?: '-') ?>, <?= e($p['tanggal_lahir'] ? format_tanggal($p['tanggal_lahir']) : '-') ?></td></tr>
        </table>
      </div>
      <div class="col-md-4">
        <table class="table table-sm table-borderless mb-0">
          <tr><td class="text-muted" width="130">Asal PMI</td><td class="fw-semibold text-pmi"><?= e($p['pmi_nama'] ?? '-') ?></td></tr>
          <tr><td class="text-muted">Jabatan Asal</td><td class="fw-semibold"><?= e($p['snapshot_jabatan'] ?: '-') ?></td></tr>
          <tr><td class="text-muted">Jabatan Kegiatan</td><td><?= e($p['jabatan_kegiatan'] ?: '-') ?></td></tr>
          <tr><td class="text-muted">Kategori / Jenis</td><td><?= e($p['kategori_nama'] ?? '-') ?><?= !empty($p['jenis_nama']) ? ' &bull; ' . e($p['jenis_nama']) : '' ?></td></tr>
          <tr><td class="text-muted">No. HP / Email</td><td><?= e($p['snapshot_no_hp'] ?: ($p['orang_no_hp'] ?: '-')) ?><br><span class="text-muted"><?= e($p['snapshot_email'] ?: ($p['orang_email'] ?: '-')) ?></span></td></tr>
        </table>
      </div>
      <div class="col-md-4">
        <table class="table table-sm table-borderless mb-0">
          <tr><td class="text-muted" width="125">Kegiatan</td><td class="fw-semibold"><?= e($p['nama_kegiatan'] ?? '-') ?></td></tr>
          <tr><td class="text-muted">Jalur Daftar</td><td><?= e($p['jalur_pendaftaran'] ?? '-') ?></td></tr>
          <tr><td class="text-muted">Ukuran Kaos / Kamar</td><td><?= e($p['kaos_kode'] ?: '-') ?> / <?= !empty($p['butuh_kamar']) ? 'Butuh Kamar' : 'Tidak' ?></td></tr>
          <tr><td class="text-muted">Jadwal Datang-Pulang</td><td><?= e(($p['tanggal_datang'] ? format_tanggal($p['tanggal_datang']) : '-') . ' s.d. ' . ($p['tanggal_pulang'] ? format_tanggal($p['tanggal_pulang']) : '-')) ?></td></tr>
          <tr><td class="text-muted">Alamat</td><td><?= e($p['alamat'] ?: '-') ?></td></tr>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header">Preview Dokumen Foto & Surat Tugas PDF</div>
      <div class="card-body">
        <?php if (empty($dokumen)): ?>
          <div class="empty-state"><i class="bi bi-file-earmark-x"></i>Belum ada dokumen yang diunggah peserta.</div>
        <?php else: foreach ($dokumen as $d): ?>
          <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <div>
                <span class="badge bg-dark text-uppercase"><?= e($d['jenis_dokumen']) ?></span>
                <strong class="ms-1 small"><?= e($d['original_name']) ?></strong>
              </div>
              <div class="d-flex gap-2 align-items-center">
                <span class="badge <?= status_badge_class($d['status_verifikasi']) ?>"><?= e($d['status_verifikasi']) ?></span>
                <a href="<?= e(url('/file/dokumen/' . $d['uuid'] . '?download=1')) ?>" class="btn btn-sm btn-outline-secondary py-0">Unduh</a>
              </div>
            </div>
            <?php if (str_starts_with($d['mime_type'], 'image/')): ?>
              <img src="<?= e(url('/file/dokumen/' . $d['uuid'])) ?>" class="img-fluid rounded border" style="max-height:320px;">
            <?php elseif ($d['mime_type'] === 'application/pdf'): ?>
              <div class="ratio ratio-4x3 border rounded overflow-hidden">
                <iframe src="<?= e(url('/file/dokumen/' . $d['uuid'])) ?>" title="Preview Surat Tugas PDF"></iframe>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if (\App\Core\Rbac::can('dokumen.verify')): ?>
    <div class="card mb-3">
      <div class="card-header">Keputusan Verifikasi</div>
      <div class="card-body">
        <form method="POST" action="<?= e(url('/dokumen-verifikasi/' . (int) $p['id'] . '/verify')) ?>">
          <?= csrf_field() ?>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Status Verifikasi</label>
            <select name="status_verifikasi" class="form-select form-select-sm" required>
              <option value="terverifikasi">Terverifikasi (Lengkap & Sah)</option>
              <option value="perlu_perbaikan">Perlu Perbaikan</option>
              <option value="ditolak">Ditolak</option>
              <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Catatan Koreksi / Pemeriksaan</label>
            <textarea name="catatan" class="form-control form-control-sm" rows="3" placeholder="Tuliskan catatan bila ada perbaikan..."></textarea>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="auto_approve" value="1" id="chkApprove" checked>
            <label class="form-check-label small" for="chkApprove">Sekaligus setujui kepesertaan jika Terverifikasi</label>
          </div>
          <button type="submit" class="btn btn-pmi btn-sm w-100"><i class="bi bi-check-circle me-1"></i>Simpan Keputusan Verifikasi</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-header">Riwayat Pemeriksaan</div>
      <div class="card-body">
        <?php if (empty($riwayat)): ?>
          <div class="small text-muted">Belum ada riwayat verifikasi.</div>
        <?php else: foreach ($riwayat as $rw): ?>
          <div class="border-bottom pb-2 mb-2 small">
            <div class="fw-semibold"><?= e($rw['status_sebelum']) ?> &rarr; <span class="text-pmi"><?= e($rw['status_sesudah']) ?></span></div>
            <div><?= e($rw['catatan'] ?: '-') ?></div>
            <div class="text-muted" style="font-size:0.75rem;">Oleh: <?= e($rw['nama_petugas']) ?> | <?= e($rw['created_at']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>
