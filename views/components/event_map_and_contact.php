<?php
/**
 * Reusable component for Venue Photo, Interactive Location Map, and Committee Contact.
 * Expects $ev (array of kegiatan row).
 */
use App\Core\App;

$lokasiText = trim((string) ($ev['lokasi'] ?? 'Markas PMI Provinsi Jawa Tengah'));
$alamatText = trim((string) ($ev['alamat'] ?? App::setting('app_alamat', 'Jl. Arteri Soekarno Hatta KM 1, Semarang')));
$hasCoords = !empty($ev['latitude']) && !empty($ev['longitude']);

if ($hasCoords) {
    $lat = (float) $ev['latitude'];
    $lng = (float) $ev['longitude'];
    $delta = 0.008;
    $bbox = ($lng - $delta) . ',' . ($lat - $delta) . ',' . ($lng + $delta) . ',' . ($lat + $delta);
    $embedSrc = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox) . '&layer=mapnik&marker=' . $lat . ',' . $lng;
    $gmapsLink = !empty($ev['map_url']) ? $ev['map_url'] : "https://www.google.com/maps?q={$lat},{$lng}";
} else {
    $queryStr = trim($lokasiText . ' ' . $alamatText);
    $embedSrc = 'https://maps.google.com/maps?q=' . rawurlencode($queryStr) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
    $gmapsLink = !empty($ev['map_url']) ? $ev['map_url'] : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($queryStr);
}

$venuePhoto = !empty($ev['foto_lokasi_path'])
    ? url('/' . ltrim($ev['foto_lokasi_path'], '/'))
    : (!empty($ev['banner_path']) ? url('/' . ltrim($ev['banner_path'], '/')) : null);

$waRaw = preg_replace('/[^0-9]/', '', (string) ($ev['kontak_panitia_wa'] ?? ''));
if (str_starts_with($waRaw, '0')) {
    $waRaw = '62' . substr($waRaw, 1);
}
$emailPanitia = trim((string) ($ev['kontak_panitia_email'] ?? App::setting('app_email', 'jateng@pmi.or.id')));
$telpFallback = (string) App::setting('app_telepon', '(024) 76747755');
?>
<div class="row g-3">
  <!-- Tempat Kegiatan & Foto Venue -->
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-building-fill text-pmi me-2"></i>Tempat Kegiatan</div>
      <div class="card-body d-flex flex-column">
        <?php if ($venuePhoto): ?>
          <img src="<?= e($venuePhoto) ?>" alt="Foto <?= e($lokasiText) ?>" class="w-100 rounded-3 object-fit-cover border mb-3" style="aspect-ratio:16/10;">
        <?php else: ?>
          <div class="rounded-3 border bg-light d-flex flex-column align-items-center justify-content-center text-muted mb-3 p-4 text-center" style="aspect-ratio:16/10;">
            <i class="bi bi-geo-alt-fill text-pmi fs-1 mb-1"></i>
            <div class="fw-bold text-dark small"><?= e($lokasiText) ?></div>
            <small>Foto lokasi belum diunggah panitia</small>
          </div>
        <?php endif; ?>
        <h6 class="fw-bold mb-1"><?= e($lokasiText) ?></h6>
        <p class="small text-secondary mb-3"><?= e($alamatText) ?></p>
        <?php if (!empty($ev['info_hotel'])): ?>
          <div class="mt-auto p-2 rounded bg-light border small">
            <strong class="text-pmi d-block mb-1"><i class="bi bi-hospital me-1"></i>Info Penginapan:</strong>
            <?= nl2br(e($ev['info_hotel'])) ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Map Lokasi -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-map-fill text-pmi me-2"></i>Peta Lokasi Kegiatan</span>
        <a href="<?= e($gmapsLink) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-sm btn-outline-pmi py-0 px-2">
          <i class="bi bi-box-arrow-up-right me-1"></i>Google Maps
        </a>
      </div>
      <div class="card-body p-2 d-flex flex-column">
        <div class="ratio ratio-16x9 rounded-3 overflow-hidden border flex-grow-1" style="min-height:230px;">
          <iframe src="<?= e($embedSrc) ?>" title="Peta Lokasi <?= e($lokasiText) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="border:0;"></iframe>
        </div>
        <div class="small text-muted px-2 pt-2 d-flex justify-content-between flex-wrap gap-1">
          <span><i class="bi bi-pin-map text-pmi me-1"></i><?= e($lokasiText) ?></span>
          <?php if ($hasCoords): ?>
            <code><?= e($ev['latitude']) ?>, <?= e($ev['longitude']) ?></code>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Kontak Panitia -->
  <div class="col-lg-3">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-headset text-pmi me-2"></i>Kontak Panitia</div>
      <div class="card-body d-flex flex-column gap-3 small">
        <div>
          <div class="text-muted mb-1">Penyelenggara / Sekretariat</div>
          <div class="fw-bold"><?= e($ev['penyelenggara'] ?? 'PMI Provinsi Jawa Tengah') ?></div>
          <?php if (!empty($ev['kontak_panitia'])): ?>
            <div class="mt-1 text-secondary"><?= e($ev['kontak_panitia']) ?></div>
          <?php endif; ?>
        </div>

        <div class="d-grid gap-2">
          <?php if ($waRaw !== ''): ?>
            <a href="https://wa.me/<?= e($waRaw) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm text-start">
              <i class="bi bi-whatsapp me-2"></i>WhatsApp: <?= e($ev['kontak_panitia_wa']) ?>
            </a>
          <?php endif; ?>
          <a href="mailto:<?= e($emailPanitia) ?>" class="btn btn-outline-secondary btn-sm text-start text-truncate">
            <i class="bi bi-envelope me-2"></i><?= e($emailPanitia) ?>
          </a>
          <div class="p-2 rounded bg-light border text-muted">
            <i class="bi bi-telephone me-1 text-pmi"></i>Markas Prov: <strong><?= e($telpFallback) ?></strong>
          </div>
        </div>

        <div class="mt-auto pt-2 border-top text-muted" style="font-size:0.78rem;">
          <i class="bi bi-clock me-1 text-pmi"></i>Hubungi panitia apabila mengalami kendala pendaftaran atau unggah berkas.
        </div>
      </div>
    </div>
  </div>
</div>
