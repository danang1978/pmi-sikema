<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Penggabungan Data Ganda Peserta (Merge Database Induk)</h4>
  <a href="<?= e(url('/orang')) ?>" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="alert alert-warning small">
  <i class="bi bi-exclamation-triangle me-1"></i>
  <strong>Perhatian:</strong> Penggabungan memindahkan seluruh riwayat kepesertaan, presensi, dokumen, dan sertifikat dari <em>Profil Sekunder (Duplikat)</em> ke <em>Profil Utama</em>. NIK lama ditandai nonaktif permanen dan tidak akan digunakan kembali.
</div>

<div class="card mb-4">
  <div class="card-header">Bandingkan & Gabungkan Profil</div>
  <div class="card-body">
    <form method="POST" action="<?= e(url('/orang/merge')) ?>" onsubmit="return SimPmi.confirmAction(this, 'Yakin menggabungkan kedua profil ini? Tindakan ini tidak dapat dibatalkan.')">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold text-success">1. Profil Utama (Dipertahankan) *</label>
          <select name="primary_orang_id" class="form-select" required>
            <option value="">-- Pilih Profil Utama --</option>
            <?php foreach ($allOrang as $o): ?>
              <option value="<?= (int) $o['id'] ?>">
                <?= e($o['nik']) ?> — <?= e($o['nama_lengkap']) ?> (<?= e($o['pmi_nama'] ?? '-') ?> | <?= (int) $o['total_event'] ?> event)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold text-danger">2. Profil Duplikat (Akan Digabungkan & Dinonaktifkan) *</label>
          <select name="secondary_orang_id" class="form-select" required>
            <option value="">-- Pilih Profil Duplikat --</option>
            <?php foreach ($allOrang as $o): ?>
              <option value="<?= (int) $o['id'] ?>">
                <?= e($o['nik']) ?> — <?= e($o['nama_lengkap']) ?> (<?= e($o['pmi_nama'] ?? '-') ?> | <?= (int) $o['total_event'] ?> event)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Alasan Penggabungan *</label>
          <input type="text" name="reason" class="form-control" placeholder="Contoh: Orang yang sama terdaftar dua kali saat pendaftaran kolektif" required>
        </div>
      </div>
      <button type="submit" class="btn btn-pmi mt-3"><i class="bi bi-diagram-2 me-1"></i>Gabungkan Profil Sekarang</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Riwayat Penggabungan Data Ganda</div>
  <div class="card-body table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Waktu</th><th>Profil Utama</th><th>NIK Lama (Nonaktif)</th><th>Alasan</th><th>Petugas</th></tr></thead>
      <tbody>
        <?php if (empty($mergeLogs)): ?>
          <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat penggabungan.</td></tr>
        <?php else: foreach ($mergeLogs as $ml): ?>
          <tr>
            <td class="small"><?= e($ml['created_at']) ?></td>
            <td><strong><?= e($ml['primary_nik']) ?></strong> — <?= e($ml['primary_nama']) ?></td>
            <td><code class="text-danger"><?= e($ml['old_nik']) ?></code></td>
            <td class="small"><?= e($ml['reason']) ?></td>
            <td class="small"><?= e($ml['petugas_nama'] ?? '-') ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
