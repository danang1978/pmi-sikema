<!-- Jumbotron / Carousel Banner Kegiatan -->
<section class="mb-4" aria-label="Sorotan Kegiatan PMI">
  <?php if (!empty($carouselEvents)): ?>
    <div id="heroEventCarousel" class="carousel slide shadow-lg rounded-4 overflow-hidden" data-bs-ride="carousel">
      <?php if (count($carouselEvents) > 1): ?>
        <div class="carousel-indicators">
          <?php foreach ($carouselEvents as $idx => $cev): ?>
            <button type="button" data-bs-target="#heroEventCarousel" data-bs-slide-to="<?= $idx ?>" class="<?= $idx === 0 ? 'active' : '' ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="carousel-inner">
        <?php foreach ($carouselEvents as $idx => $cev): ?>
          <?php
            $hasBanner = !empty($cev['banner_path']);
            $regWindow = (!empty($cev['pendaftaran_mulai']) || !empty($cev['pendaftaran_selesai']))
                ? (format_tanggal($cev['pendaftaran_mulai'] ?? null) . ' s.d. ' . format_tanggal($cev['pendaftaran_selesai'] ?? null))
                : 'Mengikuti jadwal panitia';
          ?>
          <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
            <div class="hero-carousel-slide">
              <?php if ($hasBanner): ?>
                <img src="<?= e(url('/' . ltrim($cev['banner_path'], '/'))) ?>" alt="<?= e($cev['nama_kegiatan']) ?>"
                     class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover">
              <?php endif; ?>
              <div class="hero-carousel-overlay"></div>
              <div class="p-4 p-lg-5 position-relative" style="z-index:2;">
                <div class="row align-items-center g-4">
                  <div class="col-lg-8">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                      <span class="badge bg-white text-pmi fw-bold"><?= e($cev['kode_kegiatan']) ?></span>
                      <span class="badge bg-white bg-opacity-25 text-white"><?= e($cev['jenis_kegiatan']) ?></span>
                      <span class="badge <?= status_badge_class($cev['status']) ?>"><?= e(str_replace('_', ' ', strtoupper($cev['status']))) ?></span>
                    </div>
                    <h1 class="fw-bold text-white mb-2" style="font-size:clamp(1.4rem, 1.05rem + 1.4vw, 2.2rem);">
                      <?= e($cev['nama_kegiatan']) ?>
                    </h1>
                    <p class="opacity-90 mb-3" style="max-width:62ch;">
                      <?= e(mb_strimwidth((string) ($cev['deskripsi'] ?: 'Kegiatan resmi Palang Merah Indonesia Provinsi Jawa Tengah.'), 0, 180, '...')) ?>
                    </p>
                    <div class="d-flex flex-wrap gap-3 small mb-4 opacity-95">
                      <span><i class="bi bi-calendar3 me-1"></i>Pelaksanaan: <strong><?= format_tanggal($cev['tanggal_mulai']) ?> – <?= format_tanggal($cev['tanggal_selesai']) ?></strong></span>
                      <span><i class="bi bi-geo-alt me-1"></i>Lokasi: <strong><?= e($cev['lokasi']) ?></strong></span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                      <a href="<?= e(url('/event/' . $cev['slug'])) ?>" class="btn btn-pmi fw-bold px-3 shadow-sm">
                        <i class="bi bi-info-circle me-1"></i>Detail Kegiatan
                      </a>
                      <?php if ($cev['status'] === 'pendaftaran_dibuka' && (int) ($cev['izin_daftar_mandiri'] ?? 1) === 1): ?>
                        <a href="<?= e(url('/event/' . $cev['slug'] . '/daftar')) ?>" class="btn btn-outline-light fw-bold px-3">
                          <i class="bi bi-pencil-square me-1"></i>Daftar Mandiri
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="col-lg-4">
                    <div class="bg-dark bg-opacity-50 border border-white border-opacity-25 rounded-4 p-3 text-white small" style="backdrop-filter: blur(8px);">
                      <div class="text-uppercase opacity-75 fw-bold mb-2" style="font-size:0.72rem;"><i class="bi bi-clock-history me-1"></i>Waktu Pendaftaran</div>
                      <div class="fw-bold fs-6 mb-2"><?= e($regWindow) ?></div>
                      <div class="d-flex justify-content-between border-top border-white border-opacity-25 pt-2 mt-2">
                        <span>Kuota Peserta</span>
                        <strong><?= (int) $cev['total_peserta'] ?><?= (int) $cev['kuota_peserta'] > 0 ? ' / ' . (int) $cev['kuota_peserta'] : ' (Terbuka)' ?></strong>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if (count($carouselEvents) > 1): ?>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroEventCarousel" data-bs-slide="prev" style="width:4%;">
          <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Sebelumnya</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroEventCarousel" data-bs-slide="next" style="width:4%;">
          <span class="carousel-control-next-icon" aria-hidden="true"></span>
          <span class="visually-hidden">Berikutnya</span>
        </button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="hero-pmi p-4 p-lg-5">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-25 px-3 py-1 rounded-pill small fw-semibold mb-3">
            <i class="bi bi-shield-check"></i> Palang Merah Indonesia Provinsi Jawa Tengah
          </div>
          <h1 class="fw-bold text-white mb-2" style="font-size:clamp(1.5rem, 1.1rem + 1.5vw, 2.3rem);">
            Portal Resmi Manajemen Kegiatan &amp; Registrasi PMI
          </h1>
          <p class="mb-4 opacity-90" style="max-width:62ch;">
            Platform terintegrasi untuk Rakorwil, Musprov, Rapat Kerja, Pelatihan, Bimbingan Teknis, dan Latihan Gabungan Relawan se-Jawa Tengah.
          </p>
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('/cek-pendaftaran')) ?>" class="btn btn-light text-pmi fw-bold px-3"><i class="bi bi-qr-code-scan me-1"></i>Cek Pendaftaran</a>
            <a href="<?= e(url('/verifikasi-sertifikat')) ?>" class="btn btn-outline-light fw-semibold px-3"><i class="bi bi-patch-check me-1"></i>Verifikasi Sertifikat</a>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- Daftar Kegiatan -->
<section id="daftar-kegiatan" class="mb-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h4 class="fw-bold mb-0">Daftar Kegiatan</h4>
      <small class="text-muted">Informasi pelaksanaan, waktu pendaftaran, kuota, dan registrasi peserta.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <div class="input-group input-group-sm" style="max-width:250px;">
        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
        <input type="search" id="pubEventSearch" class="form-control" placeholder="Cari kegiatan atau lokasi...">
      </div>
      <select id="pubEventStatus" class="form-select form-select-sm" style="width:auto;">
        <option value="">Semua Status</option>
        <option value="pendaftaran_dibuka">Pendaftaran Dibuka</option>
        <option value="berlangsung">Berlangsung</option>
        <option value="persiapan">Persiapan</option>
        <option value="selesai">Selesai</option>
      </select>
    </div>
  </div>

  <?php if (empty($events)): ?>
    <div class="card p-5 text-center text-muted">
      <div class="empty-state"><i class="bi bi-calendar-x"></i>Belum ada kegiatan yang dipublikasikan saat ini.</div>
    </div>
  <?php else: ?>
    <?php
      $evCount = count($events);
      $isSingleEv = ($evCount === 1);
      $gridColClass = $isSingleEv ? 'col-12' : ($evCount === 2 ? 'col-md-6' : 'col-md-6 col-lg-4');
    ?>
    <div class="row g-3" id="pubEventsGrid">
      <?php foreach ($events as $ev): ?>
        <?php
          $kuota = (int) $ev['kuota_peserta'];
          $terdaftar = (int) $ev['total_peserta'];
          $pct = $kuota > 0 ? min(100, round(($terdaftar / $kuota) * 100)) : 0;
        ?>
        <div class="<?= $gridColClass ?> pub-event-item" data-title="<?= e(strtolower($ev['nama_kegiatan'] . ' ' . $ev['lokasi'] . ' ' . $ev['jenis_kegiatan'])) ?>" data-status="<?= e($ev['status']) ?>">
          <?php if ($isSingleEv): ?>
            <article class="event-card overflow-hidden">
              <div class="row g-0 align-items-stretch">
                <div class="col-lg-5 bg-dark d-flex align-items-center justify-content-center" style="min-height:230px;">
                  <?php if (!empty($ev['banner_path'])): ?>
                    <img src="<?= e(url('/' . ltrim($ev['banner_path'], '/'))) ?>" class="w-100 h-100 object-fit-contain" style="max-height:270px;" alt="Banner <?= e($ev['nama_kegiatan']) ?>">
                  <?php else: ?>
                    <div class="event-card-banner-fallback w-100 h-100 d-flex flex-column justify-content-between p-4" style="min-height:230px;">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-white text-pmi"><?= e($ev['kode_kegiatan']) ?></span>
                        <span class="small opacity-75"><?= e($ev['jenis_kegiatan']) ?></span>
                      </div>
                      <div class="fw-bold fs-5 mt-3"><?= e($ev['nama_kegiatan']) ?></div>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="col-lg-7 p-4 d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                      <div class="d-flex align-items-center gap-2">
                        <span class="badge <?= status_badge_class($ev['status']) ?>"><?= e(str_replace('_', ' ', strtoupper($ev['status']))) ?></span>
                        <span class="badge bg-light text-dark border"><?= e($ev['kode_kegiatan']) ?></span>
                      </div>
                      <small class="text-muted fw-semibold"><?= e($ev['jenis_kegiatan']) ?></small>
                    </div>
                    <h5 class="fw-bold mb-2"><?= e($ev['nama_kegiatan']) ?></h5>
                    <?php if (!empty($ev['deskripsi'])): ?>
                      <p class="small text-muted mb-3"><?= e(mb_strimwidth((string) $ev['deskripsi'], 0, 190, '...')) ?></p>
                    <?php endif; ?>

                    <div class="row g-2 small text-secondary mb-3">
                      <div class="col-sm-6"><i class="bi bi-calendar3 text-pmi me-2"></i><strong>Pelaksanaan:</strong> <?= format_tanggal($ev['tanggal_mulai']) ?> – <?= format_tanggal($ev['tanggal_selesai']) ?></div>
                      <div class="col-sm-6"><i class="bi bi-geo-alt text-pmi me-2"></i><strong>Lokasi:</strong> <?= e($ev['lokasi']) ?></div>
                      <div class="col-sm-6">
                        <i class="bi bi-clock text-pmi me-2"></i><strong>Pendaftaran:</strong>
                        <?php if (!empty($ev['pendaftaran_mulai']) || !empty($ev['pendaftaran_selesai'])): ?>
                          <?= format_tanggal($ev['pendaftaran_mulai']) ?> – <?= format_tanggal($ev['pendaftaran_selesai']) ?>
                        <?php else: ?>
                          Sesuai jadwal kegiatan
                        <?php endif; ?>
                      </div>
                      <div class="col-sm-6">
                        <i class="bi bi-people text-pmi me-2"></i><strong>Peserta Terdaftar:</strong> <?= $terdaftar ?><?= $kuota > 0 ? ' / ' . $kuota : ' (Terbuka)' ?>
                      </div>
                    </div>
                    <?php if ($kuota > 0): ?>
                      <div class="progress mb-3" style="height:7px;"><div class="progress-bar bg-pmi" style="width:<?= $pct ?>%"></div></div>
                    <?php endif; ?>
                  </div>

                  <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                    <a href="<?= e(url('/event/' . $ev['slug'])) ?>" class="btn btn-outline-secondary btn-sm px-3">Detail, Agenda &amp; Lokasi</a>
                    <?php if ($ev['status'] === 'pendaftaran_dibuka' && (int) ($ev['izin_daftar_mandiri'] ?? 1) === 1): ?>
                      <a href="<?= e(url('/event/' . $ev['slug'] . '/daftar')) ?>" class="btn btn-pmi btn-sm px-4 fw-bold"><i class="bi bi-pencil-square me-1"></i>Daftar Mandiri Sekarang</a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </article>
          <?php else: ?>
            <article class="event-card h-100 d-flex flex-column">
              <?php if (!empty($ev['banner_path'])): ?>
                <img src="<?= e(url('/' . ltrim($ev['banner_path'], '/'))) ?>" class="event-card-media" alt="Banner <?= e($ev['nama_kegiatan']) ?>">
              <?php else: ?>
                <div class="event-card-banner-fallback">
                  <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-white text-pmi"><?= e($ev['kode_kegiatan']) ?></span>
                    <span class="small opacity-75"><?= e($ev['jenis_kegiatan']) ?></span>
                  </div>
                  <div class="fw-bold fs-6 mt-2"><?= e($ev['nama_kegiatan']) ?></div>
                </div>
              <?php endif; ?>

              <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge <?= status_badge_class($ev['status']) ?>"><?= e(str_replace('_', ' ', strtoupper($ev['status']))) ?></span>
                  <small class="text-muted fw-semibold"><?= e($ev['jenis_kegiatan']) ?></small>
                </div>
                <h6 class="fw-bold mb-2"><?= e($ev['nama_kegiatan']) ?></h6>

                <div class="small text-secondary mb-3 d-grid gap-1">
                  <div><i class="bi bi-calendar3 text-pmi me-2"></i><?= format_tanggal($ev['tanggal_mulai']) ?> – <?= format_tanggal($ev['tanggal_selesai']) ?></div>
                  <div><i class="bi bi-geo-alt text-pmi me-2"></i><?= e($ev['lokasi']) ?></div>
                  <div>
                    <i class="bi bi-clock text-pmi me-2"></i>Daftar:
                    <?php if (!empty($ev['pendaftaran_mulai']) || !empty($ev['pendaftaran_selesai'])): ?>
                      <?= format_tanggal($ev['pendaftaran_mulai']) ?> – <?= format_tanggal($ev['pendaftaran_selesai']) ?>
                    <?php else: ?>
                      Sesuai jadwal kegiatan
                    <?php endif; ?>
                  </div>
                </div>

                <div class="mb-3">
                  <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Peserta Terdaftar</span>
                    <span class="fw-bold"><?= $terdaftar ?><?= $kuota > 0 ? ' / ' . $kuota : '' ?></span>
                  </div>
                  <?php if ($kuota > 0): ?>
                    <div class="progress" style="height:6px;"><div class="progress-bar bg-pmi" style="width:<?= $pct ?>%"></div></div>
                  <?php endif; ?>
                </div>

                <div class="mt-auto d-flex gap-2 pt-2 border-top">
                  <a href="<?= e(url('/event/' . $ev['slug'])) ?>" class="btn btn-outline-secondary btn-sm flex-fill">Detail, Agenda &amp; Lokasi</a>
                  <?php if ($ev['status'] === 'pendaftaran_dibuka' && (int) ($ev['izin_daftar_mandiri'] ?? 1) === 1): ?>
                    <a href="<?= e(url('/event/' . $ev['slug'] . '/daftar')) ?>" class="btn btn-pmi btn-sm flex-fill">Daftar</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Rekap PMI Terdaftar (Peserta & Panitia) -->
<?php if (!empty($featuredEvent)): ?>
<section class="mb-4">
  <?php
    $pmiStatsTitle = 'Kontingen PMI Terdaftar: ' . $featuredEvent['nama_kegiatan'];
    require dirname(__DIR__) . '/components/event_pmi_rekap.php';
  ?>
</section>
<?php endif; ?>

<!-- Agenda Kegiatan & Materi Publik -->
<section class="row g-3 mb-5">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history text-pmi me-2"></i>Jadwal Kegiatan</span>
        <span class="badge bg-pmi-soft text-pmi"><?= count($agendas) ?> Sesi</span>
      </div>
      <div class="card-body">
        <?php
          $agendaList = $agendas;
          $showAgendaEventLink = true;
          require dirname(__DIR__) . '/components/agenda_cards.php';
        ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-folder2-open text-pmi me-2"></i>Materi &amp; Dokumen Publik (Unduh)</span>
        <span class="badge bg-pmi-soft text-pmi"><?= count($publicMateri) ?> File</span>
      </div>
      <div class="card-body">
        <?php if (empty($publicMateri)): ?>
          <div class="empty-state py-4"><i class="bi bi-file-earmark-arrow-down"></i>Belum ada materi publik tersedia untuk diunduh. Materi khusus peserta dapat diakses melalui Portal Peserta setelah login.</div>
        <?php else: foreach ($publicMateri as $mt): ?>
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-3 mb-3">
            <div>
              <div class="fw-bold"><?= e($mt['judul']) ?> <span class="badge bg-light text-dark border text-uppercase"><?= e($mt['extension'] ?? 'FILE') ?></span></div>
              <div class="small text-muted">
                <?= e($mt['nama_kegiatan']) ?> • <?= e($mt['kategori_nama'] ?? 'Umum') ?> • v<?= (int) ($mt['versi'] ?? 1) ?>
                <?= !empty($mt['size_bytes']) ? ' (' . number_format($mt['size_bytes'] / 1024, 0) . ' KB)' : '' ?>
              </div>
            </div>
            <?php if (!empty($mt['file_uuid'])): ?>
              <div class="d-flex gap-1">
                <?php if ((int) $mt['boleh_dilihat'] === 1): ?>
                  <a href="<?= e(url('/file/materi/' . $mt['file_uuid'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2">Lihat</a>
                <?php endif; ?>
                <?php if ((int) $mt['boleh_diunduh'] === 1): ?>
                  <a href="<?= e(url('/file/materi/' . $mt['file_uuid'] . '?download=1')) ?>" class="btn btn-sm btn-pmi py-1 px-2"><i class="bi bi-download me-1"></i>Unduh</a>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Tempat Kegiatan, Foto Venue, Peta Lokasi & Kontak Panitia -->
<section class="mb-4">
  <div class="mb-3">
    <h4 class="fw-bold mb-0">Lokasi Kegiatan, Peta &amp; Kontak Panitia</h4>
    <small class="text-muted">Informasi tempat pelaksanaan, peta navigasi, dan narahubung panitia PMI Provinsi Jawa Tengah.</small>
  </div>
  <?php
    $ev = $featuredEvent ?? [
        'lokasi' => 'Markas PMI Provinsi Jawa Tengah',
        'alamat' => 'Jl. Arteri Soekarno Hatta KM 1, Tlogosari Kulon, Semarang',
        'penyelenggara' => 'PMI Provinsi Jawa Tengah',
    ];
    require dirname(__DIR__) . '/components/event_map_and_contact.php';
  ?>
</section>

<?php
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
  const qInput = document.getElementById("pubEventSearch");
  const stSelect = document.getElementById("pubEventStatus");
  const items = document.querySelectorAll(".pub-event-item");
  function filterEvents() {
    const q = (qInput?.value || "").trim().toLowerCase();
    const st = stSelect?.value || "";
    items.forEach(el => {
      const okTitle = !q || el.dataset.title.includes(q);
      const okStatus = !st || el.dataset.status === st;
      el.style.display = (okTitle && okStatus) ? "" : "none";
    });
  }
  qInput?.addEventListener("input", filterEvents);
  stSelect?.addEventListener("change", filterEvents);
});
</script>';
?>
