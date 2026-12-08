<div class="mb-6">
  <h1 class="text-xl font-semibold text-slate-900">Beranda</h1>
  <p class="mt-1 text-sm text-slate-500">
    Unggah CSV laporan absen harian, lalu periksa hasil hitung dan unduh rekap.
  </p>
</div>

<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
  <h2 class="text-sm font-semibold text-slate-900">Unggah CSV harian</h2>
  <form method="post" action="<?= e(url('unggah')) ?>" enctype="multipart/form-data"
        class="mt-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[260px] flex-1">
      <label class="mb-1 block text-xs text-slate-500">
        Berkas CSV (pemisah <code>;</code>, encoding latin1/cp1252)
      </label>
      <input type="file" name="csv" accept=".csv" required
             class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm
                    file:mr-3 file:rounded-md file:border-0 file:bg-slate-100
                    file:px-3 file:py-1.5 file:text-sm file:text-slate-700
                    hover:file:bg-slate-200">
    </div>
    <button type="submit"
            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white
                   shadow-sm transition hover:bg-brand-700">
      Impor &amp; hitung ulang
    </button>
  </form>
  <p class="mt-3 text-xs leading-relaxed text-slate-500">
    Berkas sumber disalin ke <code class="rounded bg-slate-100 px-1">data/unggahan/</code>
    lalu dibaca saja. Berkas <code class="rounded bg-slate-100 px-1">.xls</code> harian
    tidak didukung. Impor bersifat idempoten: mengunggah berkas yang sama tidak
    menggandakan baris.
  </p>
</div>

<div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
  <?php foreach ([
      ['baris mentah', $stat['mentah']],
      ['baris terhitung', $stat['hitung']],
      ['pegawai', $stat['pegawai']],
      ['bulan tersedia', count($bulan)],
  ] as [$label, $nilai]): ?>
    <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
      <div class="text-2xl font-semibold tabular-nums text-slate-900"><?= e($nilai) ?></div>
      <div class="text-xs text-slate-500"><?= e($label) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($berkas): ?>
<div class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
  <h2 class="text-sm font-semibold text-slate-900">Berkas yang pernah diimpor</h2>
  <ul class="mt-3 space-y-1 text-sm text-slate-600">
    <?php foreach ($berkas as $b): ?>
      <li><code class="rounded bg-slate-100 px-1.5 py-0.5"><?= e($b) ?></code></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if ($bulan): ?>
<div class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
  <h2 class="text-sm font-semibold text-slate-900">Lanjut</h2>
  <p class="mt-1 text-xs text-slate-500">Bulan tersedia: <?= e(implode(', ', $bulan)) ?></p>
  <div class="mt-3 flex flex-wrap gap-2">
    <a href="<?= e(url('rekap', ['bulan' => end($bulan)])) ?>"
       class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm
              transition hover:bg-brand-700">Lihat rekap</a>
    <a href="<?= e(url('validasi')) ?>"
       class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium
              text-slate-700 transition hover:bg-slate-50">Periksa validasi</a>
  </div>
</div>
<?php else: ?>
<div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
  Belum ada data. Unggah CSV terlebih dahulu.
</div>
<?php endif; ?>
