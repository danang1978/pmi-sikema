<?php if (!$p): ?>
  <div class="card portal-card-clean p-5 text-center text-muted">
    <div class="empty-state"><i class="bi bi-calendar-x"></i>Belum ada kepesertaan kegiatan terdaftar pada akun Anda.</div>
  </div>
<?php else: ?>
  <?php
    $pid = (int) $p['id'];
    $stDoc = (string) ($p['status_verifikasi_dokumen'] ?? 'belum_lengkap');
    $needsFix = in_array($stDoc, ['perlu_perbaikan', 'belum_lengkap', 'ditolak'], true);
    $canEditDocs = $stDoc !== 'terverifikasi';
    $lastVerifNote = $riwayatVerifikasi[0]['catatan'] ?? '';
    $lastVerifBy = $riwayatVerifikasi[0]['nama_petugas'] ?? '';
    $userInitials = mb_strtoupper(mb_substr(trim((string) $p['snapshot_nama']), 0, 2));
    $presTotal = (int) ($presensiSummary['total'] ?? 0);
    $presHadir = (int) ($presensiSummary['hadir'] ?? 0);
    $presPct = $presTotal > 0 ? (int) round(($presHadir / $presTotal) * 100) : 0;
    $hakSelesai = 0;
    foreach ($hak as $hkRow) {
        if (($hkRow['status'] ?? '') === 'selesai') {
            $hakSelesai++;
        }
    }
    $isCheckedIn = ($p['status_checkin'] ?? '') === 'sudah_hadir';
  ?>

  <?php if (count($participations) > 1): ?>
    <form method="GET" action="<?= e(url('/portal')) ?>" class="mb-3">
      <div class="input-group shadow-xs rounded-4 overflow-hidden bg-white border">
        <span class="input-group-text bg-white border-0 text-pmi"><i class="bi bi-arrow-left-right"></i></span>
        <select name="peserta_id" class="form-select border-0 fw-semibold small" onchange="this.form.submit()" aria-label="Pilih Kegiatan">
          <?php foreach ($participations as $pt): ?>
            <option value="<?= (int) $pt['id'] ?>" <?= (int) $pt['id'] === $pid ? 'selected' : '' ?>>
              <?= e($pt['nama_kegiatan']) ?> (<?= e($pt['no_registrasi']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  <?php endif; ?>

  <!-- Digital E-Pass Card -->
  <section class="portal-epass-card mb-3" aria-label="Kartu Digital Peserta">
    <div class="d-flex justify-content-between align-items-center mb-3 position-relative" style="z-index:1;">
      <span class="badge rounded-pill bg-white bg-opacity-25 text-white fw-semibold px-3 py-1">
        <i class="bi bi-shield-check me-1"></i><?= e($p['kategori_nama'] ?? 'Peserta') ?>
      </span>
      <span class="badge rounded-pill bg-white text-pmi fw-bold px-3 py-1 font-monospace">
        <?= e($p['no_registrasi']) ?>
      </span>
    </div>

    <div class="d-flex align-items-center gap-3 mb-3 position-relative" style="z-index:1;">
      <?php if (!empty($p['foto_uuid'])): ?>
        <img src="<?= e(url('/file/orang-foto/' . $p['foto_uuid'])) ?>" alt="Foto <?= e($p['snapshot_nama']) ?>" class="portal-hero-photo">
      <?php else: ?>
        <div class="portal-hero-initials"><?= e($userInitials) ?></div>
      <?php endif; ?>
      <div class="min-w-0 flex-grow-1">
        <h5 class="fw-bold text-white mb-1" style="text-wrap:balance;"><?= e($p['snapshot_nama']) ?></h5>
        <div class="small text-white text-opacity-90 d-flex align-items-center gap-1">
          <i class="bi bi-building-fill opacity-75"></i>
          <span class="text-truncate"><?= e($p['pmi_nama'] ?? '-') ?></span>
        </div>
        <div class="text-white text-opacity-75" style="font-size:0.74rem;">
          NIK: <?= e(mask_nik($p['nik'])) ?> &bull; <?= e($p['snapshot_jabatan'] ?: '-') ?>
        </div>
      </div>
    </div>

    <div class="portal-glass-strip mb-3 position-relative" style="z-index:1;">
      <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div>
          <div class="fw-bold small text-white"><?= e($p['nama_kegiatan']) ?></div>
          <div class="text-white text-opacity-75" style="font-size:0.72rem;">
            <i class="bi bi-calendar3 me-1"></i><?= format_tanggal($p['tanggal_mulai']) ?> &ndash; <?= format_tanggal($p['tanggal_selesai']) ?>
            <?php if (!empty($p['lokasi'])): ?> &bull; <?= e($p['lokasi']) ?><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="d-flex justify-content-between align-items-center text-white text-opacity-90 mb-1" style="font-size:0.72rem;">
        <span>Kehadiran Sesi Agenda</span>
        <span class="fw-bold"><?= $presHadir ?> / <?= $presTotal ?> Sesi (<?= $presPct ?>%)</span>
      </div>
      <div class="portal-epass-progress" role="progressbar" aria-valuenow="<?= $presPct ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="portal-epass-progress-bar" style="width:<?= $presPct ?>%;"></div>
      </div>
    </div>

    <div class="portal-epass-actions position-relative" style="z-index:1;">
      <a href="<?= e(url('/portal/presensi?peserta_id=' . $pid)) ?>" class="btn btn-light text-pmi fw-bold rounded-pill d-inline-flex align-items-center justify-content-center gap-2 shadow-sm">
        <i class="bi bi-qr-code-scan" aria-hidden="true"></i><span>Scan Presensi</span>
      </a>
      <button type="button" class="btn btn-outline-light fw-semibold rounded-pill d-inline-flex align-items-center justify-content-center gap-2"
              data-bs-toggle="modal" data-bs-target="#modalQuickQr">
        <i class="bi bi-qr-code" aria-hidden="true"></i><span>Tampilkan QR</span>
      </button>
    </div>
  </section>

  <?php if ($needsFix): ?>
    <div class="alert <?= $stDoc === 'ditolak' ? 'alert-danger' : 'alert-warning' ?> border-0 shadow-sm rounded-4 mb-3">
      <div class="d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
        <div>
          <div class="fw-bold">Perlu Perbaikan Berkas (<code><?= e($stDoc) ?></code>)</div>
          <?php if ($lastVerifNote !== ''): ?>
            <div class="small mt-1"><strong>Catatan<?= $lastVerifBy ? ' (' . e($lastVerifBy) . ')' : '' ?>:</strong> <?= nl2br(e($lastVerifNote)) ?></div>
          <?php endif; ?>
          <a href="#portalAccountHub" class="btn btn-sm btn-dark rounded-pill mt-2 px-3">Perbaiki Sekarang</a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Bento Status Ringkas -->
  <section class="portal-status-wrap mb-3" aria-label="Status Kepesertaan">
    <div class="portal-bento-grid">
      <div class="portal-bento-tile">
        <span class="portal-bento-icon <?= $stDoc === 'terverifikasi' ? 'is-green' : ($needsFix ? 'is-amber' : 'is-red') ?>">
          <i class="bi <?= $stDoc === 'terverifikasi' ? 'bi-patch-check-fill' : 'bi-file-earmark-medical' ?>"></i>
        </span>
        <div class="min-w-0">
          <div class="tile-label">Dokumen</div>
          <div class="tile-val text-truncate"><?= e(ucwords(str_replace('_', ' ', $stDoc))) ?></div>
        </div>
      </div>
      <div class="portal-bento-tile">
        <span class="portal-bento-icon <?= $isCheckedIn ? 'is-green' : 'is-blue' ?>">
          <i class="bi <?= $isCheckedIn ? 'bi-check-circle-fill' : 'bi-door-open-fill' ?>"></i>
        </span>
        <div class="min-w-0">
          <div class="tile-label">Check-In</div>
          <div class="tile-val text-truncate"><?= $isCheckedIn ? 'Sudah Hadir' : 'Belum Hadir' ?></div>
        </div>
      </div>
      <div class="portal-bento-tile">
        <span class="portal-bento-icon is-purple">
          <i class="bi bi-hospital"></i>
        </span>
        <div class="min-w-0">
          <div class="tile-label">Akomodasi</div>
          <div class="tile-val text-truncate"><?= !empty($p['nomor_kamar']) ? e($p['nama_hotel'] . ' #' . $p['nomor_kamar']) : 'Belum Diatur' ?></div>
        </div>
      </div>
      <div class="portal-bento-tile">
        <span class="portal-bento-icon is-amber">
          <i class="bi bi-gift-fill"></i>
        </span>
        <div class="min-w-0">
          <div class="tile-label">Perlengkapan</div>
          <div class="tile-val text-truncate"><?= empty($hak) ? 'Kaos: ' . e($p['kaos_kode'] ?? '-') : $hakSelesai . '/' . count($hak) . ' Selesai' ?></div>
        </div>
      </div>
    </div>
  </section>

  <!-- App Icon Launcher -->
  <section class="portal-app-launcher mb-3" aria-label="Menu Cepat Layanan">
    <div class="d-flex justify-content-between align-items-center px-1 mb-2">
      <h6 class="fw-bold mb-0 small text-uppercase text-muted" style="letter-spacing:0.04em;">Layanan Peserta</h6>
      <a href="<?= e(url('/peserta/' . $pid . '/bukti-pdf')) ?>" target="_blank" class="small text-pmi fw-semibold text-decoration-none">
        <i class="bi bi-file-earmark-pdf me-1"></i>Bukti PDF
      </a>
    </div>
    <div class="portal-quick-grid">
      <a href="<?= e(url('/portal/presensi?peserta_id=' . $pid)) ?>" class="portal-app-icon-btn">
        <span class="portal-squircle sq-crimson"><i class="bi bi-qr-code-scan"></i></span>
        <span>Scan Sesi</span>
      </a>
      <a href="<?= e(url('/portal/qr?peserta_id=' . $pid)) ?>" class="portal-app-icon-btn">
        <span class="portal-squircle sq-indigo"><i class="bi bi-person-badge"></i></span>
        <span>ID Pass</span>
      </a>
      <a href="<?= e(url('/portal/agenda?peserta_id=' . $pid)) ?>" class="portal-app-icon-btn">
        <span class="portal-squircle sq-amber"><i class="bi bi-calendar3"></i></span>
        <span>Agenda</span>
      </a>
      <a href="<?= e(url('/portal/materi')) ?>" class="portal-app-icon-btn">
        <span class="portal-squircle sq-emerald"><i class="bi bi-folder2-open"></i></span>
        <span>Materi</span>
      </a>
      <a href="<?= e(url('/portal/sertifikat')) ?>" class="portal-app-icon-btn">
        <span class="portal-squircle sq-violet"><i class="bi bi-award"></i></span>
        <span>Sertifikat</span>
      </a>
      <a href="#portalAccountHub" class="portal-app-icon-btn">
        <span class="portal-squircle sq-slate"><i class="bi bi-person-gear"></i></span>
        <span>Data &amp; Berkas</span>
      </a>
    </div>
  </section>

  <!-- Swipeable Agenda Sesi -->
  <section class="mb-3" aria-label="Jadwal Sesi Kegiatan">
    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
      <h6 class="fw-bold mb-0"><i class="bi bi-clock-fill text-pmi me-1"></i>Jadwal &amp; Presensi Sesi</h6>
      <a href="<?= e(url('/portal/agenda?peserta_id=' . $pid)) ?>" class="small text-pmi fw-bold text-decoration-none">Semua (<?= count($agendas) ?>) &rarr;</a>
    </div>
    <?php if (empty($agendas)): ?>
      <div class="card portal-card-clean p-3 text-center text-muted small">Belum ada sesi agenda terjadwal.</div>
    <?php else: ?>
      <div class="portal-agenda-rail">
        <?php foreach (array_slice($agendas, 0, 4) as $ag): ?>
          <?php $hadirSesi = in_array($ag['status_presensi'] ?? '', ['hadir', 'terlambat'], true); ?>
          <article class="portal-agenda-slide">
            <div>
              <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <span class="badge bg-pmi-soft text-pmi rounded-pill" style="font-size:0.68rem;">
                  <?= format_tanggal($ag['tanggal']) ?> &bull; <?= e(substr((string) $ag['jam_mulai'], 0, 5)) ?>
                </span>
                <?php if ($hadirSesi): ?>
                  <span class="badge bg-success rounded-pill" style="font-size:0.68rem;"><i class="bi bi-check-lg me-1"></i>Hadir</span>
                <?php else: ?>
                  <span class="badge bg-light text-muted border rounded-pill" style="font-size:0.68rem;">Belum</span>
                <?php endif; ?>
              </div>
              <div class="fw-bold text-dark" style="font-size:0.92rem; text-wrap:balance;"><?= e($ag['nama_agenda']) ?></div>
              <div class="small text-muted mt-1"><i class="bi bi-geo-alt-fill text-pmi me-1"></i><?= e($ag['ruang'] ?: $ag['lokasi'] ?: '-') ?></div>
            </div>
            <?php if (!$hadirSesi): ?>
              <a href="<?= e(url('/portal/presensi?peserta_id=' . $pid)) ?>" class="btn btn-sm btn-pmi rounded-pill w-100 mt-1 fw-semibold">
                <i class="bi bi-qr-code-scan me-1"></i>Scan Presensi Sesi
              </a>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Pengumuman & Paket Perlengkapan -->
  <?php if (!empty($pengumuman) || !empty($hak)): ?>
  <div class="row g-3 mb-3">
    <?php if (!empty($pengumuman)): ?>
    <div class="col-md-7">
      <div class="card portal-card-clean h-100">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <span><i class="bi bi-megaphone-fill text-pmi me-2"></i>Info &amp; Pengumuman</span>
          <span class="badge bg-pmi-soft text-pmi rounded-pill"><?= count($pengumuman) ?></span>
        </div>
        <div class="card-body small">
          <?php foreach ($pengumuman as $pg): ?>
            <div class="border-bottom pb-2 mb-2 last-no-border">
              <div class="fw-bold text-dark"><?= e($pg['judul']) ?></div>
              <div class="text-secondary mt-1"><?= nl2br(e($pg['isi'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="<?= !empty($pengumuman) ? 'col-md-5' : 'col-12' ?>">
      <div class="card portal-card-clean h-100">
        <div class="card-header bg-white"><i class="bi bi-box-seam-fill text-pmi me-2"></i>Kamar &amp; Perlengkapan</div>
        <div class="card-body small">
          <div class="mb-2">
            <div class="text-muted">Hotel &amp; Kamar</div>
            <div class="fw-bold text-dark"><?= !empty($p['nomor_kamar']) ? e($p['nama_hotel']) . ' — Kamar ' . e($p['nomor_kamar']) . ' (' . e($p['status_huni']) . ')' : 'Belum ditempatkan' ?></div>
          </div>
          <div class="mb-2">
            <div class="text-muted">Ukuran Kaos</div>
            <div class="fw-bold text-dark"><?= e($p['kaos_kode'] ?? '-') ?></div>
          </div>
          <div>
            <div class="text-muted mb-1">Paket Perlengkapan</div>
            <?php if (empty($hak)): ?>
              <span class="text-muted">Belum ada paket perlengkapan.</span>
            <?php else: foreach ($hak as $h): ?>
              <span class="badge <?= $h['status'] === 'selesai' ? 'bg-success' : 'bg-secondary' ?> rounded-pill me-1 mb-1">
                <?= e($h['nama_barang']) ?> (<?= (int) $h['qty_diterima'] ?>/<?= (int) $h['qty_hak'] ?>)
              </span>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Segmented Control Hub: Dokumen | Biodata | Riwayat -->
  <section id="portalAccountHub" class="card portal-card-clean mb-3">
    <div class="card-header bg-white border-0 pb-2">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-bold"><i class="bi bi-folder-check text-pmi me-2"></i>Berkas &amp; Biodata Peserta</span>
        <span class="badge <?= status_badge_class($stDoc) ?> rounded-pill"><?= e($stDoc) ?></span>
      </div>
      <div class="portal-segmented" role="tablist" aria-label="Kelola Berkas dan Biodata">
        <button type="button" id="tabBtnDokumen" class="portal-segmented-btn" role="tab" aria-selected="true">Dokumen (<?= count($dokumen) ?>)</button>
        <button type="button" id="tabBtnBiodata" class="portal-segmented-btn" role="tab" aria-selected="false">Biodata</button>
        <button type="button" id="tabBtnRiwayat" class="portal-segmented-btn" role="tab" aria-selected="false">Riwayat</button>
      </div>
    </div>

    <div class="card-body small pt-2">
      <!-- Panel Dokumen -->
      <div id="tabPanelDokumen" role="tabpanel" aria-labelledby="tabBtnDokumen">
        <?php if ($canEditDocs): ?>
          <form method="POST" action="<?= e(url('/portal/upload-perbaikan/' . $pid)) ?>" enctype="multipart/form-data" class="border rounded-4 p-3 bg-light mb-3">
            <?= csrf_field() ?>
            <div class="fw-bold mb-2 text-dark"><i class="bi bi-cloud-upload me-1 text-pmi"></i>Unggah / Ganti Dokumen Perbaikan</div>
            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1">Foto Peserta (JPG/PNG, maks. 2 MB)</label>
              <input type="file" name="foto_peserta" accept="image/jpeg,image/png" class="form-control form-control-sm">
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1">Surat Tugas (PDF, maks. 5 MB)</label>
              <input type="file" name="surat_tugas" accept="application/pdf" class="form-control form-control-sm">
            </div>
            <?php $captchaNs = 'portal_doc'; require dirname(__DIR__) . '/components/captcha_field.php'; ?>
            <button type="submit" class="btn btn-pmi btn-sm rounded-pill px-4 mt-1"><i class="bi bi-upload me-1"></i>Unggah &amp; Ajukan Verifikasi</button>
          </form>
        <?php else: ?>
          <div class="alert alert-success py-2 small mb-2 rounded-3"><i class="bi bi-patch-check-fill me-1"></i>Dokumen Anda sudah diverifikasi dan dinyatakan sah.</div>
        <?php endif; ?>

        <?php if (empty($dokumen)): ?>
          <div class="text-muted py-2">Belum ada file dokumen yang diunggah.</div>
        <?php else: foreach ($dokumen as $d): ?>
          <div class="d-flex justify-content-between align-items-start border-bottom py-2 gap-2">
            <div>
              <span class="badge bg-dark text-uppercase me-1"><?= e($d['jenis_dokumen']) ?></span>
              <a href="<?= e(url('/file/dokumen/' . $d['uuid'])) ?>" target="_blank" class="fw-semibold text-decoration-none"><?= e($d['original_name']) ?></a>
              <?php if (!empty($d['catatan_koreksi'])): ?>
                <div class="text-danger small mt-1"><i class="bi bi-chat-left-text me-1"></i><?= e($d['catatan_koreksi']) ?></div>
              <?php endif; ?>
            </div>
            <span class="badge <?= status_badge_class($d['status_verifikasi']) ?> rounded-pill"><?= e($d['status_verifikasi']) ?></span>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- Panel Biodata -->
      <div id="tabPanelBiodata" role="tabpanel" aria-labelledby="tabBtnBiodata" hidden>
        <?php if (!$canEditDocs): ?>
          <div class="alert alert-light border py-2 mb-3 small text-muted">
            <i class="bi bi-lock-fill me-1"></i>Data terkunci karena berkas sudah terverifikasi panitia.
          </div>
        <?php endif; ?>
        <form method="POST" action="<?= e(url('/portal/update-data/' . $pid)) ?>">
          <?= csrf_field() ?>
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Nama Lengkap *</label>
              <input type="text" name="snapshot_nama" class="form-control form-control-sm" value="<?= e($p['snapshot_nama']) ?>" <?= $canEditDocs ? 'required' : 'readonly' ?>>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Asal PMI *</label>
              <select name="snapshot_pmi_kabupaten_id" class="form-select form-select-sm" <?= $canEditDocs ? '' : 'disabled' ?>>
                <?php foreach ($pmiList as $pmi): ?>
                  <option value="<?= (int) $pmi['id'] ?>" <?= (int) $p['snapshot_pmi_kabupaten_id'] === (int) $pmi['id'] ? 'selected' : '' ?>><?= e($pmi['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Jabatan Asal (Sesuai Surat Tugas)</label>
              <input type="text" name="snapshot_jabatan" class="form-control form-control-sm" value="<?= e($p['snapshot_jabatan'] ?? '') ?>" <?= $canEditDocs ? '' : 'readonly' ?>>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Jabatan / Peran di Kegiatan</label>
              <input type="text" name="jabatan_kegiatan" class="form-control form-control-sm" value="<?= e($p['jabatan_kegiatan'] ?? '') ?>" placeholder="Contoh: Ketua Kontingen / Peserta" <?= $canEditDocs ? '' : 'readonly' ?>>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">No. HP / WhatsApp *</label>
              <input type="text" name="snapshot_no_hp" class="form-control form-control-sm" value="<?= e($p['snapshot_no_hp'] ?? '') ?>" <?= $canEditDocs ? 'required' : 'readonly' ?>>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Email</label>
              <input type="email" name="snapshot_email" class="form-control form-control-sm" value="<?= e($p['snapshot_email'] ?? '') ?>" <?= $canEditDocs ? '' : 'readonly' ?>>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Ukuran Kaos</label>
              <select name="ukuran_kaos_id" class="form-select form-select-sm" <?= $canEditDocs ? '' : 'disabled' ?>>
                <option value="">-- Pilih Ukuran --</option>
                <?php foreach ($kaosList as $kl): ?>
                  <option value="<?= (int) $kl['id'] ?>" <?= (int) ($p['ukuran_kaos_id'] ?? 0) === (int) $kl['id'] ? 'selected' : '' ?>><?= e($kl['kode']) ?> (<?= e($kl['nama']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Tanggal Datang</label>
              <input type="date" name="tanggal_datang" class="form-control form-control-sm" value="<?= e($p['tanggal_datang'] ?? '') ?>" <?= $canEditDocs ? '' : 'readonly' ?>>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Tanggal Pulang</label>
              <input type="date" name="tanggal_pulang" class="form-control form-control-sm" value="<?= e($p['tanggal_pulang'] ?? '') ?>" <?= $canEditDocs ? '' : 'readonly' ?>>
            </div>
            <div class="col-md-4 d-flex align-items-end pb-1">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="butuh_kamar" value="1" id="chkPortalKamar" <?= !empty($p['butuh_kamar']) ? 'checked' : '' ?> <?= $canEditDocs ? '' : 'disabled' ?>>
                <label class="form-check-label fw-semibold" for="chkPortalKamar">Membutuhkan Kamar Akomodasi</label>
              </div>
            </div>
          </div>
          <?php if ($canEditDocs): ?>
            <div class="mt-3">
              <?php $captchaNs = 'portal_data'; require dirname(__DIR__) . '/components/captcha_field.php'; ?>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
              <?php if ($needsFix): ?>
                <div class="form-check mb-0">
                  <input class="form-check-input" type="checkbox" name="ajukan_verifikasi" value="1" id="chkAjukanUlang" checked>
                  <label class="form-check-label fw-semibold text-pmi" for="chkAjukanUlang">Ajukan verifikasi ulang setelah menyimpan perbaikan data</label>
                </div>
              <?php else: ?>
                <span class="text-muted">Perubahan dapat dilakukan sebelum dokumen terverifikasi.</span>
              <?php endif; ?>
              <button type="submit" class="btn btn-pmi btn-sm rounded-pill px-4"><i class="bi bi-save me-1"></i>Simpan Perubahan Data</button>
            </div>
          <?php endif; ?>
        </form>
      </div>

      <!-- Panel Riwayat Verifikasi -->
      <div id="tabPanelRiwayat" role="tabpanel" aria-labelledby="tabBtnRiwayat" hidden>
        <?php if (empty($riwayatVerifikasi)): ?>
          <div class="text-muted py-2">Belum ada riwayat pemeriksaan berkas.</div>
        <?php else: foreach ($riwayatVerifikasi as $rw): ?>
          <div class="border-bottom pb-2 mb-2">
            <div class="fw-semibold"><?= e($rw['status_sebelum']) ?> &rarr; <span class="text-pmi"><?= e($rw['status_sesudah']) ?></span></div>
            <div><?= e($rw['catatan'] ?: '-') ?></div>
            <div class="text-muted" style="font-size:0.74rem;">Oleh: <?= e($rw['nama_petugas']) ?> &bull; <?= e($rw['created_at']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </section>

  <!-- Modal Quick QR Pass -->
  <div class="modal fade" id="modalQuickQr" tabindex="-1" aria-labelledby="modalQuickQrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
      <div class="modal-content rounded-4 border-0 shadow-lg text-center p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="badge bg-pmi-soft text-pmi rounded-pill px-3 py-1 fw-bold">ID PASS PESERTA</span>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <h6 class="fw-bold mb-0" id="modalQuickQrLabel"><?= e($p['snapshot_nama']) ?></h6>
        <div class="small text-muted mb-3"><?= e($p['pmi_nama'] ?? '-') ?></div>
        <img src="<?= e($qrUri) ?>" class="mx-auto border rounded-4 p-2 bg-white shadow-xs" style="width:220px;height:220px;aspect-ratio:1;" alt="QR Code Peserta">
        <div class="fw-bold fs-5 text-pmi mt-3 font-monospace"><?= e($p['no_registrasi']) ?></div>
        <div class="small text-muted mb-3">Tunjukkan QR ini ke panitia saat Registrasi Ulang, Kamar, &amp; Perlengkapan.</div>
        <a href="<?= e(url('/peserta/' . $pid . '/bukti-pdf')) ?>" target="_blank" class="btn btn-pmi rounded-pill w-100">
          <i class="bi bi-file-earmark-pdf me-1"></i>Unduh Bukti Pendaftaran PDF
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const tabs = [
    { btn: document.getElementById("tabBtnDokumen"), panel: document.getElementById("tabPanelDokumen") },
    { btn: document.getElementById("tabBtnBiodata"), panel: document.getElementById("tabPanelBiodata") },
    { btn: document.getElementById("tabBtnRiwayat"), panel: document.getElementById("tabPanelRiwayat") }
  ].filter(t => t.btn && t.panel);

  tabs.forEach((item, idx) => {
    item.btn.addEventListener("click", () => {
      tabs.forEach((other, j) => {
        const active = idx === j;
        other.btn.setAttribute("aria-selected", active ? "true" : "false");
        other.panel.hidden = !active;
      });
    });
  });
});
</script>';
?>
