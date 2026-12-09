<?php
$labelKolom = [
    'menit_terlambat' => 'Keterlambatan',
    'dihitung_terlambat_menit_flexi_working' => 'Terlambat flexi',
    'toleransi_ganti' => 'Toleransi ganti',
    'durasi_dihitung_jam' => 'Durasi dihitung',
    'durasi_pulang_cepat' => 'Pulang cepat',
];
$ketKolom = [
    'menit_terlambat' => 'Selisih menit jam masuk terhadap jam mulai sesi.',
    'dihitung_terlambat_menit_flexi_working' => 'Keterlambatan setelah toleransi; tidak dibandingkan bila baris Approve.',
    'toleransi_ganti' => 'Menit keterlambatan yang tertutup lembur; tidak dibandingkan bila baris Approve.',
    'durasi_dihitung_jam' => 'Total durasi kerja hasil hitung vs kolom sumber.',
    'durasi_pulang_cepat' => 'Pulang sebelum jam selesai sesi.',
];

$totalCocok = 0;
$totalDalam = 0;
$totalTidak = 0;
$totalTak = 0;
$totalTerbanding = 0;
foreach ($laporan['kolom'] as $k) {
    $totalCocok += $k->cocok;
    $totalDalam += $k->dalamToleransi;
    $totalTidak += $k->tidakCocok;
    $totalTak += $k->takTerbanding;
    $totalTerbanding += $k->totalTerbandingkan();
}
$persenTotal = $totalTerbanding > 0 ? 100 * ($totalCocok + $totalDalam) / $totalTerbanding : 0;

$bagian = [
    [
        'judul' => 'Perlu tindakan',
        'isi' => $daftar,
        'badge' => 'badge-red',
        'aksen' => 'border-l-rose-400',
        'ikon' => 'alert',
        'warna_ikon' => 'text-rose-500',
        'keterangan' => 'Selisih di luar toleransi dan di luar penyebab bernama. Periksa baris ini lebih dulu.',
    ],
    [
        'judul' => 'Aturan TODO terbuka',
        'isi' => $todo,
        'badge' => 'badge-amber',
        'aksen' => 'border-l-amber-400',
        'ikon' => 'info',
        'warna_ikon' => 'text-amber-500',
        'keterangan' => 'Selisih yang sudah punya nama penyebab, tetapi aturannya belum final.',
    ],
    [
        'judul' => 'Data sumber rusak',
        'isi' => $rusak,
        'badge' => 'badge-amber',
        'aksen' => 'border-l-amber-400',
        'ikon' => 'alert',
        'warna_ikon' => 'text-amber-500',
        'keterangan' => 'Nilai di data sumber mustahil (mis. durasi ratusan ribu jam). Bukan akibat rumus.',
    ],
    [
        'judul' => 'Dalam toleransi ±' . $toleransi_menit . ' menit',
        'isi' => $toleransi,
        'badge' => 'badge-green',
        'aksen' => 'border-l-emerald-400',
        'ikon' => 'check-circle',
        'warna_ikon' => 'text-emerald-500',
        'keterangan' => 'Selisih kecil karena pembulatan detik di data sumber. Tidak perlu ditindaklanjuti.',
    ],
];
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Kontrol kualitas</div>
    <h1 class="page-title">Validasi Data</h1>
    <p class="page-description">
      Perbandingan hasil hitung ulang terhadap kolom sumber yang mengelompokkan seluruh selisih menurut penyebabnya.
    </p>
  </div>

  <form method="get" action="index.php" class="flex flex-wrap items-end gap-2">
    <input type="hidden" name="r" value="validasi">
    <div>
      <label for="bulan" class="label">Periode</label>
      <select id="bulan" name="bulan" onchange="this.form.submit()" class="select min-w-[170px]">
        <option value="">Semua bulan</option>
        <?php foreach (($bulan_tersedia ?? []) as $b): ?>
          <option value="<?= e($b) ?>" <?= $b === $bulan ? 'selected' : '' ?>>
            <?= e(label_bulan($b)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript>
      <button type="submit" class="btn btn-secondary">Terapkan</button>
    </noscript>
  </form>
</div>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) $laporan['jumlah_baris'], 0, ',', '.') ?></div>
        <div class="stat-label">Baris diperiksa</div>
      </div>
      <div class="stat-icon stat-icon-brand"><?= ikon('validasi', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Baris yang punya pasangan data mentah dan hasil hitung.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($persenTotal, 1, ',', '.') ?>%</div>
        <div class="stat-label">Tingkat kecocokan</div>
      </div>
      <div class="stat-icon stat-icon-emerald"><?= ikon('target', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Cocok penuh + selisih yang masih dalam toleransi.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value <?= $total_diluar > 0 ? 'text-rose-700' : 'text-emerald-700' ?>">
          <?= number_format((int) $total_diluar, 0, ',', '.') ?>
        </div>
        <div class="stat-label">Selisih perlu tindakan</div>
      </div>
      <div class="stat-icon <?= $total_diluar > 0 ? 'stat-icon-rose' : 'stat-icon-emerald' ?>">
        <?= ikon($total_diluar > 0 ? 'alert' : 'check-circle', 'h-5 w-5') ?>
      </div>
    </div>
    <div class="stat-hint">Di luar toleransi dan di luar penyebab bernama.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($totalTak, 0, ',', '.') ?></div>
        <div class="stat-label">Tak terbanding</div>
      </div>
      <div class="stat-icon stat-icon-slate"><?= ikon('lock', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Umumnya baris berstatus Approve yang tidak dibandingkan.</div>
  </div>
</div>

<?php if ((int) $laporan['jumlah_baris'] === 0): ?>
  <div class="alert alert-info mt-4">
    <?= ikon('info', 'h-5 w-5 shrink-0') ?>
    <div class="flex flex-1 flex-wrap items-center justify-between gap-2">
      <div>
        <b>Belum ada baris yang dapat divalidasi<?= $bulan !== '' ? ' untuk periode ' . e(label_bulan($bulan)) : '' ?>.</b>
        Unggah berkas CSV di Beranda atau pilih semua bulan.
      </div>
      <div class="flex flex-wrap gap-2">
        <?php if ($bulan !== ''): ?>
          <a href="<?= e(url('validasi')) ?>" class="btn btn-secondary btn-sm">Semua bulan</a>
        <?php endif; ?>
        <a href="<?= e(url('beranda')) ?>" class="btn btn-primary btn-sm">Buka Beranda</a>
      </div>
    </div>
  </div>
<?php elseif ($total_diluar === 0): ?>
  <div class="alert alert-success mt-4">
    <?= ikon('check-circle', 'h-5 w-5 shrink-0') ?>
    <div>
      <b>Tidak ada selisih di luar toleransi dan penyebab bernama.</b>
      Semua perbedaan sudah dijelaskan pada kelompok di bawah.
    </div>
  </div>
<?php else: ?>
  <div class="alert alert-error mt-4">
    <?= ikon('alert', 'h-5 w-5 shrink-0') ?>
    <div>
      Ada <b><?= number_format((int) $total_diluar, 0, ',', '.') ?></b> selisih yang perlu ditindaklanjuti.
      Lihat kelompok <b>Perlu tindakan</b> di bawah.
    </div>
  </div>
<?php endif; ?>

<div class="card mt-5">
  <div class="card-header">
    <div>
      <h2 class="section-title">Ringkasan per kolom</h2>
      <p class="help mt-0.5">
        Kecocokan dihitung dari baris yang benar-benar bisa dibandingkan.
      </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <a href="<?= e(url('disiplin', $bulan !== '' ? ['bulan' => $bulan] : [])) ?>" class="btn btn-secondary btn-sm">
        <?= ikon('disiplin', 'h-3.5 w-3.5') ?> Buka rekap disiplin
      </a>
      <a href="<?= e(url('rekap', $bulan !== '' ? ['bulan' => $bulan] : [])) ?>" class="btn btn-secondary btn-sm">
        <?= ikon('rekap', 'h-3.5 w-3.5') ?> Buka rekap
      </a>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Kolom sumber</th>
          <th class="text-center" title="Nilai sama persis.">Cocok</th>
          <th class="text-center" title="Selisih masih dalam toleransi pembulatan.">Toleransi ±<?= e($toleransi_menit) ?></th>
          <th class="text-center" title="Selisih di luar toleransi.">Tidak cocok</th>
          <th class="text-center" title="Tidak punya nilai pembanding (mis. Approve).">Tak terbanding</th>
          <th class="w-[22%]">Kecocokan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($laporan['kolom'] as $k): ?>
          <?php
          $persen = $k->persen();
          $warnaBar = $persen >= 99.9 ? 'bg-emerald-500' : ($persen >= 90 ? 'bg-amber-400' : 'bg-rose-500');
          ?>
          <tr>
            <td>
              <div class="font-medium text-slate-700"><?= e($labelKolom[$k->kolom] ?? $k->kolom) ?></div>
              <div class="text-[10px] text-slate-400" title="<?= e($ketKolom[$k->kolom] ?? $k->kolom) ?>">
                <?= e($ketKolom[$k->kolom] ?? $k->kolom) ?>
              </div>
            </td>
            <td class="text-center tabular-nums"><?= number_format($k->cocok, 0, ',', '.') ?></td>
            <td class="text-center tabular-nums text-slate-500"><?= number_format($k->dalamToleransi, 0, ',', '.') ?></td>
            <td class="text-center tabular-nums">
              <?php if ($k->tidakCocok > 0): ?>
                <span class="badge <?= $k->tidakCocok > 0 ? 'badge-amber' : 'badge-slate' ?>">
                  <?= number_format($k->tidakCocok, 0, ',', '.') ?>
                </span>
              <?php else: ?>
                <span class="cell-muted">0</span>
              <?php endif; ?>
            </td>
            <td class="text-center tabular-nums text-slate-500"><?= number_format($k->takTerbanding, 0, ',', '.') ?></td>
            <td>
              <div class="flex items-center gap-2">
                <div class="progress flex-1">
                  <div class="progress-bar <?= $warnaBar ?>" style="width: <?= number_format($persen, 1, '.', '') ?>%"></div>
                </div>
                <span class="w-12 text-right text-[11px] font-semibold tabular-nums text-slate-600">
                  <?= number_format($persen, 1, ',', '.') ?>%
                </span>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer">
    <p class="help">
      Total <?= number_format((int) $laporan['jumlah_baris'], 0, ',', '.') ?> baris.
      Selisih di luar toleransi dan di luar penyebab bernama:
      <b class="<?= $total_diluar > 0 ? 'text-rose-700' : 'text-emerald-700' ?>"><?= number_format((int) $total_diluar, 0, ',', '.') ?></b>.
    </p>
  </div>
</div>

<?php $adaBagian = false; ?>
<?php foreach ($bagian as $g): ?>
  <?php if (!$g['isi']) { continue; } $adaBagian = true; ?>
  <div class="card mt-5 border-l-4 <?= e($g['aksen']) ?>">
    <div class="card-header">
      <div>
        <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-900">
          <span class="<?= e($g['warna_ikon']) ?>"><?= ikon($g['ikon'], 'h-4 w-4') ?></span>
          <?= e($g['judul']) ?>
          <span class="badge <?= e($g['badge']) ?>"><?= count($g['isi']) ?></span>
        </h2>
        <p class="help mt-0.5"><?= e($g['keterangan']) ?></p>
      </div>
    </div>
    <div class="max-h-[50vh] overflow-auto">
      <table class="data-table table-sticky">
        <thead>
          <tr>
            <th>Kolom</th>
            <th>Tanggal</th>
            <th>Hari</th>
            <th>Nama</th>
            <th class="text-center">Masuk</th>
            <th class="text-center">Keluar</th>
            <th class="text-center">Sumber</th>
            <th class="text-center">Hitung</th>
            <th class="text-center">Selisih</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($g['isi'] as $it): ?>
            <tr>
              <td class="whitespace-nowrap">
                <span class="badge badge-slate"><?= e($labelKolom[$it['kolom']] ?? $it['kolom']) ?></span>
              </td>
              <td class="whitespace-nowrap">
                <span class="tabular-nums" title="<?= e($it['tgl']) ?>"><?= e(label_tanggal_singkat($it['tgl'])) ?></span>
              </td>
              <td class="text-slate-500"><?= e($it['hari']) ?></td>
              <td class="font-medium text-slate-700"><?= e($it['nama']) ?></td>
              <td class="text-center tabular-nums"><?= e($it['masuk']) ?: '<span class="cell-muted">&mdash;</span>' ?></td>
              <td class="text-center tabular-nums"><?= e($it['keluar']) ?: '<span class="cell-muted">&mdash;</span>' ?></td>
              <td class="text-center tabular-nums"><?= e($it['sumber']) ?></td>
              <td class="text-center tabular-nums"><?= e($it['hitung']) ?></td>
              <td class="text-center">
                <span class="badge <?= $g['badge'] === 'badge-green' ? 'badge-green' : 'badge-amber' ?>">
                  <?= (int) $it['selisih_menit'] ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>

<?php if (!$adaBagian && (int) $laporan['jumlah_baris'] > 0): ?>
  <div class="card mt-5">
    <div class="card-body">
      <div class="empty-state border-0 bg-transparent">
        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
          <?= ikon('check-circle', 'h-6 w-6') ?>
        </div>
        <div class="text-sm font-semibold text-slate-800">Semua selisih sudah terjelaskan</div>
        <p class="max-w-md text-xs leading-relaxed text-slate-500">
          Tidak ada baris yang perlu ditindaklanjuti pada periode ini.
        </p>
      </div>
    </div>
  </div>
<?php endif; ?>
