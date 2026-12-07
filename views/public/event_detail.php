<?php
$regWindow = (!empty($keg['pendaftaran_mulai']) || !empty($keg['pendaftaran_selesai']))
    ? format_tanggal($keg['pendaftaran_mulai'] ?? null, true) . ' s.d. ' . format_tanggal($keg['pendaftaran_selesai'] ?? null, true)
    : 'Mengikuti status kegiatan';
?>
<div class="card border-0 shadow-sm mb-4 overflow-hidden">
  <?php if (!empty($keg['banner_path'])): ?>
    <div class="position-relative">
      <img src="<?= e(url('/' . ltrim($keg['banner_path'], '/'))) ?>" class="w-100 object-fit-contain" style="max-height:380px;background:#0F172A;" alt="Banner <?= e($keg['nama_kegiatan']) ?>">
      <div class="position-absolute bottom-0 start-0 end-0 p-4 text-white" style="background:linear-gradient(transparent, rgba(15,23,42,0.85));">
        <span class="badge bg-pmi mb-2"><?= e($keg['kode_kegiatan']) ?> &bull; <?= e($keg['jenis_kegiatan']) ?></span>
        <h2 class="fw-bold text-white mb-0"><?= e($keg['nama_kegiatan']) ?></h2>
      </div>
    </div>
  <?php else: ?>
    <div class="hero-pmi rounded-0 p-4 p-lg-5">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <span class="badge bg-white text-pmi fw-bold"><?= e($keg['kode_kegiatan']) ?></span>
        <span class="badge bg-white bg-opacity-25 text-white"><?= e($keg['jenis_kegiatan']) ?></span>
      </div>
      <h2 class="fw-bold text-white mb-1"><?= e($keg['nama_kegiatan']) ?></h2>
      <div class="opacity-90 small"><?= e($keg['penyelenggara']) ?></div>
    </div>
  <?php endif; ?>

  <div class="card-body p-4">
    <div class="row align-items-center g-3">
      <div class="col-lg-8">
        <div class="d-flex flex-wrap gap-2 mb-3">
          <span class="badge <?= status_badge_class($keg['status']) ?>"><?= e(str_replace('_', ' ', strtoupper($keg['status']))) ?></span>
          <span class="badge bg-light text-dark border"><i class="bi bi-calendar-event text-pmi me-1"></i><?= format_tanggal($keg['tanggal_mulai']) ?> s.d. <?= format_tanggal($keg['tanggal_selesai']) ?></span>
          <span class="badge bg-light text-dark border"><i class="bi bi-geo-alt text-pmi me-1"></i><?= e($keg['lokasi']) ?></span>
          <span class="badge bg-light text-dark border"><i class="bi bi-people text-pmi me-1"></i><?= (int) $terdaftar ?><?= (int) $keg['kuota_peserta'] > 0 ? ' / ' . (int) $keg['kuota_peserta'] : '' ?> Peserta</span>
        </div>
        <div class="alert alert-light border small py-2 mb-3">
          <i class="bi bi-clock-history text-pmi me-1"></i><strong>Waktu Pendaftaran:</strong> <?= e($regWindow) ?>
        </div>
        <p class="mb-0 text-secondary"><?= nl2br(e($keg['deskripsi'] ?? '')) ?></p>
      </div>
      <div class="col-lg-4 text-lg-end">
        <?php if ($keg['status'] === 'pendaftaran_dibuka' && (int) ($keg['izin_daftar_mandiri'] ?? 1) === 1): ?>
          <a href="<?= e(url('/event/' . $keg['slug'] . '/daftar')) ?>" class="btn btn-pmi px-4 py-2 fw-bold w-100 w-lg-auto">
            <i class="bi bi-pencil-square me-1"></i>Daftar Mandiri Sekarang
          </a>
        <?php endif; ?>
        <a href="<?= e(url('/cek-pendaftaran')) ?>" class="btn btn-outline-secondary btn-sm mt-2 w-100 w-lg-auto">
          <i class="bi bi-qr-code me-1"></i>Cek Status Pendaftaran
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Agenda & Materi + Pengumuman -->
<?php
$pmiStatsTitle = 'Kontingen PMI Terdaftar (Peserta & Panitia)';
require dirname(__DIR__) . '/components/event_pmi_rekap.php';
?>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history text-pmi me-2"></i>Jadwal Kegiatan</span>
        <span class="badge bg-pmi-soft text-pmi"><?= count($agenda) ?> Sesi</span>
      </div>
      <div class="card-body">
        <?php
          $agendaList = $agenda;
          $showAgendaEventLink = false;
          $agendaEmptyText = 'Jadwal agenda akan segera dipublikasikan.';
          require dirname(__DIR__) . '/components/agenda_cards.php';
        ?>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-folder2-open text-pmi me-2"></i>Materi &amp; Dokumen Unduhan</div>
      <div class="card-body">
        <?php if (empty($materi)): ?>
          <div class="text-muted small py-2">Belum ada materi dipublikasikan untuk kegiatan ini.</div>
        <?php else: foreach ($materi as $mt): ?>
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-2 mb-2">
            <div>
              <div class="fw-bold small"><?= e($mt['judul']) ?> <span class="badge bg-light text-dark border text-uppercase"><?= e($mt['extension'] ?? 'FILE') ?></span></div>
              <div class="text-muted" style="font-size:0.76rem;"><?= e($mt['kategori_nama'] ?? 'Umum') ?> • v<?= (int) ($mt['versi'] ?? 1) ?></div>
            </div>
            <?php if ($mt['mode_akses'] === 'publik' && !empty($mt['file_uuid'])): ?>
              <div class="d-flex gap-1">
                <?php if ((int) $mt['boleh_dilihat'] === 1): ?>
                  <a href="<?= e(url('/file/materi/' . $mt['file_uuid'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">Lihat</a>
                <?php endif; ?>
                <?php if ((int) $mt['boleh_diunduh'] === 1): ?>
                  <a href="<?= e(url('/file/materi/' . $mt['file_uuid'] . '?download=1')) ?>" class="btn btn-sm btn-pmi py-0 px-2"><i class="bi bi-download me-1"></i>Unduh</a>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <a href="<?= e(url('/login')) ?>" class="badge bg-warning text-dark text-decoration-none"><i class="bi bi-lock me-1"></i>Khusus Peserta (Login)</a>
            <?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-megaphone text-pmi me-2"></i>Pengumuman Resmi</div>
      <div class="card-body">
        <?php if (empty($pengumuman)): ?>
          <div class="text-muted small py-2">Belum ada pengumuman.</div>
        <?php else: foreach ($pengumuman as $pg): ?>
          <div class="border rounded-3 p-3 mb-2 bg-light">
            <div class="fw-bold mb-1"><?= $pg['is_pinned'] ? '<span class="badge bg-danger me-1">Penting</span>' : '' ?><?= e($pg['judul']) ?></div>
            <div class="text-muted mb-1" style="font-size:0.75rem;"><?= format_tanggal($pg['published_at'] ?: $pg['created_at'], true) ?></div>
            <div class="small text-secondary"><?= nl2br(e($pg['isi'])) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <?php if (!empty($keg['tata_tertib'])): ?>
    <div class="card">
      <div class="card-header"><i class="bi bi-list-check text-pmi me-2"></i>Tata Tertib Kegiatan</div>
      <div class="card-body small text-secondary"><?= nl2br(e($keg['tata_tertib'])) ?></div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Tempat Kegiatan + Foto, Map Lokasi, dan Kontak Panitia -->
<?php
$ev = $keg;
require dirname(__DIR__) . '/components/event_map_and_contact.php';
?>
