<?php
$fotoUrl = !empty($orang['foto_uuid']) ? url('/file/orang-foto/' . $orang['foto_uuid']) : url('/assets/images/default-avatar.svg');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0"><?= e($orang['nama_lengkap']) ?> <span class="badge bg-pmi fs-6"><?= e($orang['nik']) ?></span></h4>
    <small class="text-muted"><?= e($orang['pmi_nama'] ?? '-') ?> | Status Data: <strong><?= e($orang['status_data']) ?></strong></small>
  </div>
  <a href="<?= e(url('/orang')) ?>" class="btn btn-outline-secondary btn-sm">Kembali ke Database Induk</a>
</div>

<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-profil">Profil Induk</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-kegiatan">Riwayat Kegiatan (<?= count($riwayatKegiatan) ?>)</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-presensi">Riwayat Presensi (<?= count($riwayatPresensi) ?>)</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-dokumen">Riwayat Dokumen (<?= count($riwayatDokumen) ?>)</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-sertifikat">Riwayat Sertifikat (<?= count($riwayatSertifikat) ?>)</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-perubahan">Riwayat Perubahan Data (<?= count($riwayatPerubahan) ?>)</a></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="tab-profil">
    <div class="row g-3">
      <div class="col-md-4">
        <div class="card text-center p-3">
          <img src="<?= e($fotoUrl) ?>" class="rounded mx-auto mb-3 object-fit-cover border" width="150" height="180" alt="Foto Profil">
          <div class="fw-bold"><?= e($orang['nama_lengkap']) ?></div>
          <div class="text-pmi fw-bold small">NIK: <?= e($canViewPhone ? $orang['nik'] : mask_nik($orang['nik'])) ?></div>
          <div class="small text-muted mt-1"><?= e($orang['pmi_nama'] ?? '-') ?></div>
          <hr>
          <div class="small text-start">
            <div><strong>JK:</strong> <?= $orang['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
            <div><strong>TTL:</strong> <?= e($orang['tempat_lahir'] ?? '-') ?>, <?= format_tanggal($orang['tanggal_lahir'] ?? null) ?></div>
            <div><strong>Jabatan:</strong> <?= e($orang['jabatan_teks'] ?: ($orang['jabatan_nama'] ?? '-')) ?></div>
            <div><strong>No. HP:</strong> <?= $canViewPhone ? e($orang['no_hp'] ?? '-') : e(mask_phone($orang['no_hp'] ?? '')) ?></div>
            <div><strong>Email:</strong> <?= e($orang['email'] ?? '-') ?></div>
          </div>
        </div>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header">Perbarui Data Identitas Induk (Mutasi / Pembaruan Profil)</div>
          <div class="card-body">
            <div class="alert alert-info small">
              <i class="bi bi-info-circle me-1"></i> NIK menjadi identitas unik induk peserta. Pembaruan identitas di sini <strong>tidak menimpa snapshot data</strong> pada riwayat kegiatan terdahulu, dan setiap perubahan dicatat pada tab Riwayat Perubahan Data.
            </div>
            <form method="POST" action="<?= e(url('/orang/' . (int) $orang['id'] . '/update')) ?>" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <div class="row g-2">
                <div class="col-md-4"><label class="form-label small fw-semibold">NIK *</label><input type="text" name="nik" class="form-control form-control-sm" value="<?= e($orang['nik']) ?>" required></div>
                <div class="col-md-5"><label class="form-label small fw-semibold">Nama Lengkap *</label><input type="text" name="nama_lengkap" class="form-control form-control-sm" value="<?= e($orang['nama_lengkap']) ?>" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Jenis Kelamin</label><select name="jenis_kelamin" class="form-select form-select-sm"><option value="L" <?= $orang['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $orang['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Asal PMI Kabupaten/Kota</label>
                  <select name="pmi_kabupaten_id" class="form-select form-select-sm">
                    <?php foreach ($pmiList as $pmi): ?>
                      <option value="<?= (int) $pmi['id'] ?>" <?= (int) $orang['pmi_kabupaten_id'] === (int) $pmi['id'] ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Jabatan</label>
                  <select name="jabatan_id" class="form-select form-select-sm">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($jabatanList as $j): ?><option value="<?= (int) $j['id'] ?>" <?= (int) $orang['jabatan_id'] === (int) $j['id'] ? 'selected' : '' ?>><?= e($j['nama']) ?></option><?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Jabatan (Teks)</label><input type="text" name="jabatan_teks" class="form-control form-control-sm" value="<?= e($orang['jabatan_teks'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">No. HP / WhatsApp</label><input type="text" name="no_hp" class="form-control form-control-sm" value="<?= e($orang['no_hp'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control form-control-sm" value="<?= e($orang['tempat_lahir'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control form-control-sm" value="<?= e($orang['tanggal_lahir'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm" value="<?= e($orang['email'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Ganti Foto Profil</label><input type="file" name="foto_profil" accept="image/jpeg,image/png" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label small fw-semibold">Alamat</label><textarea name="alamat" class="form-control form-control-sm" rows="2"><?= e($orang['alamat'] ?? '') ?></textarea></div>
                <div class="col-12"><label class="form-label small fw-semibold">Alasan Perubahan</label><input type="text" name="reason" class="form-control form-control-sm" placeholder="Contoh: Mutasi jabatan atau pembaruan kontak"></div>
              </div>
              <?php if (\App\Core\Rbac::can('orang.edit')): ?>
                <button type="submit" class="btn btn-pmi btn-sm mt-3"><i class="bi bi-save me-1"></i>Simpan Perubahan Profil</button>
              <?php endif; ?>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-kegiatan">
    <div class="card">
      <div class="card-body table-responsive">
        <table class="table table-sm table-hover align-middle">
          <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>No. Registrasi</th><th>Kategori & Snapshot Asal PMI</th><th>Status Daftar & Check-In</th><th>Agenda Hadir</th><th>Sertifikat</th></tr></thead>
          <tbody>
            <?php if (empty($riwayatKegiatan)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Belum mengikuti kegiatan.</td></tr>
            <?php else: foreach ($riwayatKegiatan as $rk): ?>
              <tr>
                <td><a href="<?= e(url('/peserta/' . (int) $rk['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($rk['nama_kegiatan']) ?></a><br><small class="text-muted"><?= e($rk['lokasi']) ?></small></td>
                <td class="small"><?= format_tanggal($rk['tanggal_mulai']) ?></td>
                <td><code><?= e($rk['no_registrasi']) ?></code></td>
                <td class="small"><span class="badge" style="background:<?= e($rk['warna_badge'] ?? '#C8102E') ?>"><?= e($rk['kategori_nama']) ?></span><br><?= e($rk['snapshot_pmi_nama'] ?? '-') ?></td>
                <td><span class="badge <?= status_badge_class($rk['status_pendaftaran']) ?>"><?= e($rk['status_pendaftaran']) ?></span> <span class="badge <?= status_badge_class($rk['status_checkin'] ?? 'belum_hadir') ?>"><?= e($rk['status_checkin'] ?? 'belum_hadir') ?></span></td>
                <td><span class="badge bg-info text-dark"><?= (int) $rk['jumlah_agenda_hadir'] ?> agenda</span></td>
                <td class="small"><?= !empty($rk['nomor_sertifikat']) ? '<span class="badge bg-success">' . e($rk['nomor_sertifikat']) . '</span>' : '-' ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="tab-presensi">
    <div class="card"><div class="card-body table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Kegiatan</th><th>Agenda</th><th>Tanggal</th><th>Status</th><th>Metode</th><th>Waktu</th></tr></thead>
        <tbody>
          <?php if (empty($riwayatPresensi)): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat presensi.</td></tr>
          <?php else: foreach ($riwayatPresensi as $rp): ?>
            <tr><td><?= e($rp['nama_kegiatan']) ?></td><td><?= e($rp['nama_agenda']) ?></td><td><?= format_tanggal($rp['tanggal']) ?></td><td><span class="badge <?= status_badge_class($rp['status_presensi']) ?>"><?= e($rp['status_presensi']) ?></span></td><td><?= e($rp['metode']) ?></td><td class="small"><?= e($rp['waktu_presensi']) ?></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>

  <div class="tab-pane fade" id="tab-dokumen">
    <div class="card"><div class="card-body table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Kegiatan</th><th>Jenis Dokumen</th><th>Nama File</th><th>Status Verifikasi</th><th>Tanggal</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($riwayatDokumen)): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada dokumen.</td></tr>
          <?php else: foreach ($riwayatDokumen as $rd): ?>
            <tr><td><?= e($rd['nama_kegiatan']) ?></td><td class="text-uppercase small"><?= e($rd['jenis_dokumen']) ?></td><td class="small"><?= e($rd['original_name']) ?></td><td><span class="badge <?= status_badge_class($rd['status_verifikasi']) ?>"><?= e($rd['status_verifikasi']) ?></span></td><td class="small"><?= e($rd['created_at']) ?></td><td><a href="<?= e(url('/file/dokumen/' . $rd['uuid'])) ?>" target="_blank" class="btn btn-xs btn-sm btn-outline-primary py-0">Lihat</a></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>

  <div class="tab-pane fade" id="tab-sertifikat">
    <div class="card"><div class="card-body table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Kegiatan</th><th>Nomor Sertifikat</th><th>Tanggal Terbit</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php if (empty($riwayatSertifikat)): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada sertifikat.</td></tr>
          <?php else: foreach ($riwayatSertifikat as $rs): ?>
            <tr><td><?= e($rs['nama_kegiatan']) ?></td><td><code><?= e($rs['nomor_sertifikat']) ?></code></td><td><?= format_tanggal($rs['tanggal_terbit']) ?></td><td><span class="badge <?= status_badge_class($rs['status']) ?>"><?= e($rs['status']) ?></span></td><td><a href="<?= e(url('/sertifikat/' . (int) $rs['id'] . '/pdf')) ?>" target="_blank" class="btn btn-sm btn-outline-danger py-0">Unduh PDF</a></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>

  <div class="tab-pane fade" id="tab-perubahan">
    <div class="card"><div class="card-body table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Waktu</th><th>Field</th><th>Nilai Lama</th><th>Nilai Baru</th><th>Alasan</th><th>Petugas</th></tr></thead>
        <tbody>
          <?php if (empty($riwayatPerubahan)): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat perubahan data.</td></tr>
          <?php else: foreach ($riwayatPerubahan as $rc): ?>
            <tr><td class="small"><?= e($rc['created_at']) ?></td><td><code><?= e($rc['field_name']) ?></code></td><td class="small text-muted"><?= e($rc['old_value'] ?? '-') ?></td><td class="small fw-semibold"><?= e($rc['new_value'] ?? '-') ?></td><td class="small"><?= e($rc['reason'] ?? '-') ?></td><td class="small"><?= e($rc['petugas_nama'] ?? 'Sistem') ?></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div></div>
  </div>
</div>
