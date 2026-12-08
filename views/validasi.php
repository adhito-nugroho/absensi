<div class="mb-6">
  <h1 class="text-xl font-semibold text-slate-900">Validasi Hasil Hitung</h1>
  <p class="mt-1 text-sm text-slate-500">
    Perbandingan hasil hitung ulang terhadap kolom sumber. Selisih tidak
    disembunyikan: semuanya dikelompokkan menurut penyebabnya.
  </p>
</div>

<form method="get" action="index.php" class="mb-4 flex flex-wrap items-end gap-2">
  <input type="hidden" name="r" value="validasi">
  <div>
    <label class="mb-1 block text-xs text-slate-500">Bulan (kosong = semua)</label>
    <input type="text" name="bulan" value="<?= e($bulan) ?>" placeholder="2026-11"
           class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
  </div>
  <button type="submit"
          class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm
                 transition hover:bg-brand-700">Terapkan</button>
</form>

<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
  <h2 class="text-sm font-semibold text-slate-900">Ringkasan per kolom</h2>
  <div class="mt-3 overflow-x-auto">
    <table class="w-full text-[13px]">
      <thead>
        <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
          <th class="px-3 py-2 font-semibold">Kolom sumber</th>
          <th class="px-3 py-2 text-center font-semibold">Cocok</th>
          <th class="px-3 py-2 text-center font-semibold">Toleransi &plusmn;<?= e($toleransi_menit) ?></th>
          <th class="px-3 py-2 text-center font-semibold">Tidak cocok</th>
          <th class="px-3 py-2 text-center font-semibold">Tak terbanding</th>
          <th class="px-3 py-2 text-center font-semibold">%</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($laporan['kolom'] as $k): ?>
          <tr class="border-b border-slate-100">
            <td class="px-3 py-2"><?= e($k->kolom) ?></td>
            <td class="px-3 py-2 text-center tabular-nums"><?= e($k->cocok) ?></td>
            <td class="px-3 py-2 text-center tabular-nums"><?= e($k->dalamToleransi) ?></td>
            <td class="px-3 py-2 text-center tabular-nums">
              <?php if ($k->tidakCocok > 0): ?>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800">
                  <?= e($k->tidakCocok) ?>
                </span>
              <?php else: ?>
                <?= e($k->tidakCocok) ?>
              <?php endif; ?>
            </td>
            <td class="px-3 py-2 text-center tabular-nums text-slate-500"><?= e($k->takTerbanding) ?></td>
            <td class="px-3 py-2 text-center tabular-nums font-medium">
              <?= number_format($k->persen(), 2) ?>%
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="mt-3 text-xs text-slate-500">
    Total <?= e($laporan['jumlah_baris']) ?> baris.
    Selisih di luar toleransi dan di luar penyebab bernama:
    <b class="<?= $total_diluar > 0 ? 'text-red-700' : 'text-emerald-700' ?>">
      <?= e($total_diluar) ?>
    </b>.
  </p>
</div>

<?php
$bagian = [
    ['Perlu tindakan', $daftar, 'red'],
    ['Dalam toleransi &plusmn;' . $toleransi_menit . ' menit (pembulatan detik di sumber)', $toleransi, 'emerald'],
    ['Aturan TODO terbuka', $todo, 'amber'],
    ['Data sumber rusak', $rusak, 'amber'],
];
?>
<?php foreach ($bagian as [$judulBagian, $isiBagian, $warna]): ?>
  <?php if ($isiBagian): ?>
    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
      <div class="flex items-center gap-2 border-b border-slate-200 px-4 py-3">
        <h2 class="text-sm font-semibold text-slate-900"><?= $judulBagian ?></h2>
        <span class="rounded-full bg-<?= e($warna) ?>-100 px-2 py-0.5 text-[11px] font-medium
                     text-<?= e($warna) ?>-800"><?= count($isiBagian) ?></span>
      </div>
      <div class="max-h-[50vh] overflow-auto">
        <table class="w-full text-[13px]">
          <thead class="sticky top-0">
            <tr class="bg-slate-50 text-left text-[11px] uppercase tracking-wide text-slate-600">
              <th class="px-3 py-2 font-semibold">Kolom</th>
              <th class="px-3 py-2 font-semibold">Tanggal</th>
              <th class="px-3 py-2 font-semibold">Hari</th>
              <th class="px-3 py-2 font-semibold">Nama</th>
              <th class="px-3 py-2 text-center font-semibold">Masuk</th>
              <th class="px-3 py-2 text-center font-semibold">Keluar</th>
              <th class="px-3 py-2 text-center font-semibold">Sumber</th>
              <th class="px-3 py-2 text-center font-semibold">Hitung</th>
              <th class="px-3 py-2 text-center font-semibold">Selisih</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($isiBagian as $it): ?>
              <tr class="border-b border-slate-100">
                <td class="whitespace-nowrap px-3 py-1.5"><?= e($it['kolom']) ?></td>
                <td class="whitespace-nowrap px-3 py-1.5 tabular-nums"><?= e($it['tgl']) ?></td>
                <td class="px-3 py-1.5"><?= e($it['hari']) ?></td>
                <td class="px-3 py-1.5"><?= e($it['nama']) ?></td>
                <td class="px-3 py-1.5 text-center tabular-nums"><?= e($it['masuk']) ?></td>
                <td class="px-3 py-1.5 text-center tabular-nums"><?= e($it['keluar']) ?></td>
                <td class="px-3 py-1.5 text-center tabular-nums"><?= e($it['sumber']) ?></td>
                <td class="px-3 py-1.5 text-center tabular-nums"><?= e($it['hitung']) ?></td>
                <td class="px-3 py-1.5 text-center tabular-nums"><?= e($it['selisih_menit']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<?php if (!$daftar && !$todo && !$rusak): ?>
  <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
    Tidak ada selisih yang perlu ditindaklanjuti.
  </div>
<?php endif; ?>
