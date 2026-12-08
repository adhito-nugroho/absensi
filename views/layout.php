<?php
/**
 * Layout utama.
 * Variabel: $judul, $aktif, $isi (HTML hasil render halaman)
 */
$menu = [
    'beranda' => ['label' => 'Beranda', 'rute' => 'beranda'],
    'rekap' => ['label' => 'Rekap', 'rute' => 'rekap'],
    'disiplin' => ['label' => 'Disiplin', 'rute' => 'disiplin'],
    'validasi' => ['label' => 'Validasi', 'rute' => 'validasi'],
    'jadwal' => ['label' => 'Jadwal', 'rute' => 'jadwal'],
    'pegawai' => ['label' => 'Pegawai', 'rute' => 'pegawai'],
    'ijin' => ['label' => 'Aturan Ijin', 'rute' => 'ijin'],
    'konfigurasi' => ['label' => 'Konfigurasi', 'rute' => 'konfigurasi'],
];
$flashList = ambil_flash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Rekap Absensi') ?> &middot; Rekap Absensi</title>
<link rel="stylesheet" href="assets/app.css">
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">

<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
  <div class="mx-auto flex max-w-[1400px] flex-wrap items-center gap-x-6 gap-y-2 px-5 py-3">
    <div class="flex items-center gap-2.5">
      <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-sm font-bold text-white">RA</span>
      <div class="leading-tight">
        <div class="text-sm font-semibold text-slate-900">Rekap Absensi</div>
        <div class="text-[11px] text-slate-500">CDK Bojonegoro</div>
      </div>
    </div>
    <nav class="flex flex-wrap items-center gap-1">
      <?php foreach ($menu as $kunci => $m): ?>
        <?php $on = ($aktif ?? '') === $kunci; ?>
        <a href="<?= e(url($m['rute'])) ?>"
           class="rounded-lg px-3 py-1.5 text-sm transition
                  <?= $on ? 'bg-brand-600 font-medium text-white shadow-sm'
                          : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
          <?= e($m['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>

<main class="mx-auto max-w-[1400px] px-5 py-6">
  <?php foreach ($flashList as $f): ?>
    <?php $galat = $f['jenis'] === 'galat'; ?>
    <div class="mb-4 flex items-start gap-2 rounded-xl border px-4 py-3 text-sm
                <?= $galat ? 'border-red-200 bg-red-50 text-red-800'
                           : 'border-emerald-200 bg-emerald-50 text-emerald-800' ?>">
      <span class="mt-0.5 select-none"><?= $galat ? '!' : '&check;' ?></span>
      <div><?= e($f['pesan']) ?></div>
    </div>
  <?php endforeach; ?>

  <?= $isi ?>
</main>

<footer class="mx-auto max-w-[1400px] px-5 pb-8 pt-2 text-[11px] text-slate-400">
  Database: <code class="rounded bg-slate-200 px-1 py-0.5 text-slate-600"><?= e(db_lokasi()) ?></code>
</footer>

</body>
</html>
