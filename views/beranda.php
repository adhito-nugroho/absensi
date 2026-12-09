<?php
/** @var array<int, string> $bulan */
$daftarBulan = is_array($bulan ?? null) ? $bulan : [];
$adaData = ($stat['mentah'] ?? 0) > 0;
$bulanTerakhir = $daftarBulan ? $daftarBulan[count($daftarBulan) - 1] : '';
$ringkasan = $ringkasan_bulan ?? [];
$berkas = $berkas ?? [];
$jumlahBerkas = count($berkas);
?>
<section class="hero-panel">
  <div class="hero-orb" aria-hidden="true"></div>
  <div class="relative grid gap-7 lg:grid-cols-[1.4fr_1fr] lg:items-center">
    <div>
      <div class="page-eyebrow">Rekap Absensi</div>
      <h1 class="mt-2 max-w-2xl text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
        Kelola absensi bulanan tanpa hitung manual.
      </h1>
      <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
        Unggah CSV laporan absen harian untuk menghitung ulang jam kerja, keterlambatan, dan rekap disiplin secara otomatis tanpa mengubah berkas sumber.
      </p>
      <div class="mt-5 flex flex-wrap gap-2">
        <a href="#unggah" class="btn btn-primary">
          <?= ikon('upload', 'h-4 w-4') ?>
          Unggah CSV
        </a>
        <?php if ($adaData && $bulanTerakhir !== ''): ?>
          <a href="<?= e(url('rekap', ['bulan' => $bulanTerakhir])) ?>" class="btn btn-secondary">
            <?= ikon('rekap', 'h-4 w-4') ?>
            Lihat rekap <?= e(label_bulan($bulanTerakhir)) ?>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="rounded-2xl border border-white/80 bg-white/75 p-4 shadow-sm backdrop-blur-sm sm:p-5">
      <div class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">
        Alur kerja
      </div>
      <ol class="mt-3 space-y-3">
        <li class="flex gap-3">
          <span class="step-number">1</span>
          <div>
            <div class="text-sm font-semibold text-slate-800">Unggah CSV harian</div>
            <p class="text-xs leading-relaxed text-slate-500">Berkas dari aplikasi absen kantor.</p>
          </div>
        </li>
        <li class="flex gap-3">
          <span class="step-number">2</span>
          <div>
            <div class="text-sm font-semibold text-slate-800">Periksa hasil hitung</div>
            <p class="text-xs leading-relaxed text-slate-500">Bandingkan dengan kolom sumber di Validasi.</p>
          </div>
        </li>
        <li class="flex gap-3">
          <span class="step-number">3</span>
          <div>
            <div class="text-sm font-semibold text-slate-800">Unduh laporan</div>
            <p class="text-xs leading-relaxed text-slate-500">Rekap bulanan dan disiplin dalam .xlsx.</p>
          </div>
        </li>
      </ol>
    </div>
  </div>
</section>

<div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) ($stat['pegawai'] ?? 0), 0, ',', '.') ?></div>
        <div class="stat-label">Pegawai tercatat</div>
      </div>
      <div class="stat-icon stat-icon-brand"><?= ikon('pegawai', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Daftar pegawai yang ikut dihitung pada periode ini.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) ($stat['hitung'] ?? 0), 0, ',', '.') ?></div>
        <div class="stat-label">Baris terhitung</div>
      </div>
      <div class="stat-icon stat-icon-emerald"><?= ikon('rekap', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Dari <?= number_format((int) ($stat['mentah'] ?? 0), 0, ',', '.') ?> baris mentah yang diimpor.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) ($stat['tanggal'] ?? 0), 0, ',', '.') ?></div>
        <div class="stat-label">Hari tercatat</div>
      </div>
      <div class="stat-icon stat-icon-sky"><?= ikon('kalender', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Tanggal unik yang sudah masuk ke database.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($jumlahBerkas, 0, ',', '.') ?></div>
        <div class="stat-label">Berkas diimpor</div>
      </div>
      <div class="stat-icon stat-icon-violet"><?= ikon('file', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Impor bersifat idempoten: berkas sama tidak menggandakan baris.</div>
  </div>
</div>

<div id="unggah" class="card mt-5 scroll-mt-24">
  <div class="card-header">
    <div>
      <h2 class="section-title">Unggah CSV harian</h2>
      <p class="help mt-0.5">
        Pemisah <span class="kbd">;</span> dengan encoding latin1/cp1252. Berkas
        <span class="kbd">.xls</span> harian tidak didukung.
      </p>
    </div>
    <span class="badge badge-blue"><?= ikon('ulang', 'h-3 w-3') ?> hitung ulang otomatis</span>
  </div>
  <div class="card-body">
    <form method="post" action="<?= e(url('unggah')) ?>" enctype="multipart/form-data"
          class="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-end">
      <div>
        <label for="csv" class="label">Berkas CSV</label>
        <label data-dropzone for="csv" class="upload-zone">
          <?= ikon('upload', 'h-8 w-8 text-brand-600') ?>
          <span class="text-sm font-semibold text-slate-700"
                data-file-label data-placeholder="Klik atau seret berkas .csv ke sini">
            Klik atau seret berkas .csv ke sini
          </span>
          <span class="text-xs text-slate-500">Berkas sumber disalin, lalu dibaca saja.</span>
          <input id="csv" type="file" name="csv" accept=".csv" required class="sr-only"
                 data-file-input="[data-file-label]">
        </label>
      </div>
      <div class="flex flex-col gap-2">
        <button type="submit" class="btn btn-primary w-full lg:w-auto">
          <?= ikon('sparkles', 'h-4 w-4') ?>
          Impor &amp; hitung ulang
        </button>
        <p class="help lg:max-w-[220px] lg:text-right">
          Mengunggah ulang berkas yang sama aman &mdash; tidak terjadi duplikasi.
        </p>
      </div>
    </form>

    <div class="mt-4 grid gap-2 sm:grid-cols-3">
      <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5">
        <?= ikon('lock', 'mt-0.5 h-4 w-4 shrink-0 text-slate-400') ?>
        <div>
          <div class="text-xs font-medium text-slate-700">Sumber tidak diubah</div>
          <div class="text-[11px] text-slate-500">CSV asli hanya dibaca.</div>
        </div>
      </div>
      <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5">
        <?= ikon('database', 'mt-0.5 h-4 w-4 shrink-0 text-slate-400') ?>
        <div>
          <div class="text-xs font-medium text-slate-700">Tersimpan lokal</div>
          <div class="text-[11px] text-slate-500">SQLite di folder aplikasi.</div>
        </div>
      </div>
      <div class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5">
        <?= ikon('check-circle', 'mt-0.5 h-4 w-4 shrink-0 text-slate-400') ?>
        <div>
          <div class="text-xs font-medium text-slate-700">Langsung terverifikasi</div>
          <div class="text-[11px] text-slate-500">Cek selisih di halaman Validasi.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($adaData): ?>
  <div class="mt-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="section-title">Periode tersedia</h2>
        <p class="help mt-0.5">Pilih bulan untuk membuka rekap atau disiplin.</p>
      </div>
      <span class="badge badge-slate"><?= count($ringkasan) ?> bulan</span>
    </div>

    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <?php foreach (array_reverse($ringkasan) as $i => $rb): ?>
        <?php $terbaru = $i === 0; ?>
        <div class="card card-link p-4">
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="text-sm font-semibold text-slate-900"><?= e(label_bulan((string) $rb['bulan'])) ?></div>
              <div class="mt-0.5 text-[11px] text-slate-400">
                <?= number_format((int) $rb['baris'], 0, ',', '.') ?> baris &middot;
                <?= (int) $rb['pegawai'] ?> pegawai &middot; <?= (int) $rb['hari'] ?> hari
              </div>
            </div>
            <?php if ($terbaru): ?>
              <span class="badge badge-green">Terbaru</span>
            <?php else: ?>
              <span class="badge badge-slate"><?= e(substr((string) $rb['bulan'], 0, 4)) ?></span>
            <?php endif; ?>
          </div>
          <div class="mt-4 flex flex-wrap gap-2">
            <a href="<?= e(url('rekap', ['bulan' => $rb['bulan']])) ?>" class="btn btn-secondary btn-sm">
              <?= ikon('rekap', 'h-3.5 w-3.5') ?> Rekap
            </a>
            <a href="<?= e(url('disiplin', ['bulan' => $rb['bulan']])) ?>" class="btn btn-secondary btn-sm">
              <?= ikon('disiplin', 'h-3.5 w-3.5') ?> Disiplin
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($berkas): ?>
    <div class="card mt-6">
      <div class="card-header">
        <div>
          <h2 class="section-title">Berkas sumber</h2>
          <p class="help mt-0.5">Riwayat berkas CSV yang pernah diimpor ke database.</p>
        </div>
        <span class="badge badge-slate"><?= count($berkas) ?> berkas</span>
      </div>
      <div class="divide-y divide-slate-100">
        <?php foreach ($berkas as $b): ?>
          <div class="flex items-center gap-3 px-5 py-3">
            <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500">
              <?= ikon('file', 'h-4 w-4') ?>
            </div>
            <div class="min-w-0 flex-1">
              <div class="truncate text-sm font-medium text-slate-700"
                   title="<?= e($b['berkas']) ?>"><?= e($b['berkas']) ?></div>
              <div class="text-[11px] text-slate-400">
                <?= number_format((int) $b['baris'], 0, ',', '.') ?> baris
                <?php if (!empty($b['terakhir'])): ?>
                  &middot; diimpor <?= e(label_waktu((string) $b['terakhir'])) ?>
                <?php endif; ?>
              </div>
            </div>
            <span class="badge badge-green hidden sm:inline-flex">terbaca</span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
<?php else: ?>
  <div class="card mt-6">
    <div class="card-body">
      <div class="empty-state border-0 bg-transparent">
        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand-600">
          <?= ikon('upload', 'h-6 w-6') ?>
        </div>
        <div class="text-sm font-semibold text-slate-800">Belum ada data absensi</div>
        <p class="max-w-md text-xs leading-relaxed text-slate-500">
          Mulai dengan mengunggah satu berkas CSV harian. Setelah itu rekap bulanan,
          validasi, dan rekap disiplin akan otomatis tersedia.
        </p>
        <a href="#unggah" class="btn btn-primary btn-sm mt-1">
          <?= ikon('upload', 'h-3.5 w-3.5') ?> Unggah CSV pertama
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>
