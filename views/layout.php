<?php
/**
 * Layout utama.
 * Variabel: $judul, $aktif, $isi (HTML hasil render halaman)
 */
$menu = [
    [
        'judul' => 'Laporan',
        'item' => [
            'beranda' => ['label' => 'Beranda', 'rute' => 'beranda', 'ikon' => 'beranda'],
            'rekap' => ['label' => 'Rekap Bulanan', 'rute' => 'rekap', 'ikon' => 'rekap'],
            'disiplin' => ['label' => 'Rekap Disiplin', 'rute' => 'disiplin', 'ikon' => 'disiplin'],
            'validasi' => ['label' => 'Validasi Data', 'rute' => 'validasi', 'ikon' => 'validasi'],
        ],
    ],
    [
        'judul' => 'Pengaturan',
        'item' => [
            'jadwal' => ['label' => 'Jadwal Sesi', 'rute' => 'jadwal', 'ikon' => 'jadwal'],
            'pegawai' => ['label' => 'Pegawai & Sesi', 'rute' => 'pegawai', 'ikon' => 'pegawai'],
            'ijin' => ['label' => 'Aturan Ijin', 'rute' => 'ijin', 'ikon' => 'ijin'],
            'disiplin_setting' => ['label' => 'Bobot & Rupiah', 'rute' => 'disiplin_setting', 'ikon' => 'disiplin'],
            'konfigurasi' => ['label' => 'Parameter Hitung', 'rute' => 'konfigurasi', 'ikon' => 'konfigurasi'],
        ],
    ],
];
$flashList = ambil_flash();
$dbInfo = db_info();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#2557cf">
<title><?= e($judul ?? 'Rekap Absensi') ?> &middot; Rekap Absensi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= aset('assets/app.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/app.css') ?>">
</head>
<body>

<a href="#konten-utama" class="skip-link">Lompat ke konten utama</a>

<div class="app-shell">
  <aside id="app-sidebar" class="sidebar" aria-label="Navigasi utama">
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 px-5">
      <div class="brand-mark">RA</div>
      <div class="min-w-0 leading-tight">
        <div class="truncate text-sm font-semibold text-slate-900">Rekap Absensi</div>
        <div class="truncate text-[11px] text-slate-500">CDK Bojonegoro</div>
      </div>
      <button type="button" data-sidebar-toggle
              class="btn btn-ghost btn-icon ml-auto lg:hidden" aria-label="Tutup menu">
        <?= ikon('tutup', 'h-4 w-4') ?>
      </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 pb-4">
      <?php foreach ($menu as $grup): ?>
        <div class="nav-group-label"><?= e($grup['judul']) ?></div>
        <div class="space-y-1">
          <?php foreach ($grup['item'] as $kunci => $m): ?>
            <?php $on = ($aktif ?? '') === $kunci; ?>
            <a href="<?= e(url($m['rute'])) ?>"
               class="sidebar-link <?= $on ? 'sidebar-link-active' : '' ?>"
               <?= $on ? 'aria-current="page"' : '' ?>>
              <?= ikon($m['ikon'], 'nav-icon') ?>
              <span class="truncate"><?= e($m['label']) ?></span>
              <?php if ($on): ?>
                <span class="ml-auto h-1.5 w-1.5 rounded-full bg-white/80" aria-hidden="true"></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>

    <div class="shrink-0 border-t border-slate-100 p-3">
      <div class="rounded-xl border <?= $dbInfo['db_lain'] ? 'border-amber-200 bg-amber-50/80' : 'border-slate-200 bg-slate-50/80' ?> p-3">
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
          <?= ikon('database', 'h-4 w-4 text-slate-400') ?>
          Database aktif
          <?php if ($dbInfo['dari_env']): ?>
            <span class="ml-auto badge badge-blue" title="Dari variabel lingkungan ABSENSI_DB">ENV</span>
          <?php endif; ?>
        </div>
        <p class="mt-1 break-all text-[10px] leading-relaxed text-slate-500"
           title="<?= e($dbInfo['path']) ?>"><?= e($dbInfo['path']) ?></p>
        <?php if ($dbInfo['db_lain']): ?>
          <div class="mt-2 flex items-start gap-1.5 text-[10px] font-medium text-amber-700">
            <?= ikon('alert', 'h-3.5 w-3.5 shrink-0 mt-px') ?>
            <span><?= count($dbInfo['db_lain']) ?> file database lain terbaca — lihat peringatan di atas.</span>
          </div>
        <?php else: ?>
          <div class="mt-2 inline-flex items-center gap-1.5 text-[10px] font-medium text-emerald-700">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            Hanya satu database terdeteksi
          </div>
        <?php endif; ?>
      </div>
    </div>
  </aside>

  <div class="sidebar-overlay" data-sidebar-close aria-hidden="true"></div>

  <div class="main-area">
    <header class="topbar">
      <button type="button" data-sidebar-toggle
              class="btn btn-secondary btn-icon lg:hidden"
              aria-label="Buka menu" aria-expanded="false">
        <?= ikon('menu', 'h-4 w-4') ?>
      </button>
      <div class="min-w-0">
        <div class="topbar-title">Rekap Absensi</div>
        <div class="topbar-crumb"><?= e($judul ?? 'Beranda') ?></div>
      </div>
      <div class="ml-auto flex items-center gap-2">
        <span class="topbar-chip">
          <?= ikon('kalender', 'h-4 w-4 text-slate-400') ?>
          <?= e(label_tanggal(date('Y-m-d'))) ?>
        </span>
        <span class="topbar-chip">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
          Data lokal
        </span>
      </div>
    </header>

    <main class="content" id="konten-utama">
      <?php if ($dbInfo['db_lain']): ?>
        <div class="alert alert-warning mb-4" role="alert">
          <?= ikon('alert', 'h-5 w-5 shrink-0') ?>
          <div>
            <b>Peringatan: lebih dari satu file database terbaca.</b>
            Aplikasi hanya memakai <code class="rounded bg-white/60 px-1 py-0.5"><?= e($dbInfo['path']) ?></code>.
            File lain yang juga bisa dibaca:
            <ul class="mt-1 list-disc pl-5">
              <?php foreach ($dbInfo['db_lain'] as $lain): ?>
                <li><code class="rounded bg-white/60 px-1 py-0.5"><?= e($lain) ?></code></li>
              <?php endforeach; ?>
            </ul>
            Hapus atau pindahkan file lain bila bukan cadangan yang disengaja.
          </div>
        </div>
      <?php endif; ?>

      <?php foreach ($flashList as $f): ?>
        <?php $galat = $f['jenis'] === 'galat'; ?>
        <div class="alert flash-in mb-4 <?= $galat ? 'alert-error' : 'alert-success' ?>"
             data-flash role="<?= $galat ? 'alert' : 'status' ?>">
          <span class="mt-0.5 shrink-0">
            <?= ikon($galat ? 'alert' : 'check-circle', 'h-5 w-5') ?>
          </span>
          <div class="flex-1"><?= e($f['pesan']) ?></div>
          <button type="button" data-dismiss
                  class="-mr-1 shrink-0 rounded-lg p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100"
                  aria-label="Tutup pesan">
            <?= ikon('tutup', 'h-4 w-4') ?>
          </button>
        </div>
      <?php endforeach; ?>

      <?= $isi ?>
    </main>

    <footer class="footer">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span>Rekap Absensi &middot; CDK Wilayah Bojonegoro</span>
        <span class="max-w-full truncate">
          Database:
          <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-500"><?= e($dbInfo['path']) ?></code>
          <?php if ($dbInfo['db_lain']): ?>
            <span class="badge badge-amber ml-1" title="Ada DB lain yang terbaca di path berbeda">⚠ 2 DB</span>
          <?php endif; ?>
        </span>
      </div>
    </footer>
  </div>
</div>

<script src="<?= aset('assets/app.js') ?>?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>" defer></script>
</body>
</html>
