<?php
$perSesi = [];
foreach ($baris as $i => $r) {
    $perSesi[$r['sesi']][] = ['i' => $i, 'r' => $r];
}
ksort($perSesi);

$maksPembanding = 1;
foreach ($pembanding as $p) {
    $maksPembanding = max($maksPembanding, (int) $p['jumlah_baris']);
}
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Pengaturan</div>
    <h1 class="page-title">Jadwal Sesi</h1>
    <p class="page-description">
      Jam pada tabel ini yang dipakai menghitung keterlambatan dan pulang cepat.
      Nilai dari label workcode hanya menjadi pembanding. Sabtu dan Minggu tidak punya jadwal.
    </p>
  </div>
</div>

<div class="alert alert-info mb-5">
  <?= ikon('info', 'h-5 w-5 shrink-0') ?>
  <div>
    <b>Jadwal aktif</b> dipakai menghitung. <b>Pembanding workcode</b> hanya nilai yang
    muncul di data mentah dan tidak memengaruhi hasil.
  </div>
</div>

<form method="post" action="<?= e(url('jadwal')) ?>">
  <div class="grid gap-5 xl:grid-cols-2">
    <?php foreach ($perSesi as $sesi => $items): ?>
      <div class="card">
        <div class="card-header">
          <div class="flex items-center gap-3">
            <div class="stat-icon stat-icon-brand"><?= ikon('clock', 'h-5 w-5') ?></div>
            <div>
              <h2 class="section-title"><?= e($sesi) ?></h2>
              <p class="help mt-0.5">
                <?= $sesi === 'SESI I'
                    ? 'Sesi dengan jam masuk lebih awal.'
                    : 'Sesi utama untuk sebagian besar pegawai.' ?>
              </p>
            </div>
          </div>
          <span class="badge badge-green">aktif</span>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Grup hari</th>
                <th>Jam mulai</th>
                <th>Jam selesai</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $item): ?>
                <?php $r = $item['r']; $i = $item['i']; ?>
                <tr>
                  <td class="whitespace-nowrap font-medium text-slate-700">
                    <input type="hidden" name="sesi_<?= e($i) ?>" value="<?= e($r['sesi']) ?>">
                    <input type="hidden" name="grup_<?= e($i) ?>" value="<?= e($r['grup_hari']) ?>">
                    <?= e($r['grup_hari']) ?>
                  </td>
                  <td>
                    <input type="time" name="mulai_<?= e($i) ?>" step="60"
                           value="<?= e(substr((string) $r['jam_mulai'], 0, 5)) ?>"
                           class="input input-sm w-32 tabular-nums"
                           aria-label="Jam mulai <?= e($sesi) ?> <?= e($r['grup_hari']) ?>">
                  </td>
                  <td>
                    <input type="time" name="selesai_<?= e($i) ?>" step="60"
                           value="<?= e(substr((string) $r['jam_selesai'], 0, 5)) ?>"
                           class="input input-sm w-32 tabular-nums"
                           aria-label="Jam selesai <?= e($sesi) ?> <?= e($r['grup_hari']) ?>">
                  </td>
                  <td>
                    <?php if ($r['dikonfirmasi']): ?>
                      <span class="badge badge-green">dikonfirmasi</span>
                    <?php else: ?>
                      <span class="badge badge-amber">belum</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?>
                <tr>
                  <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-400">
                    Belum ada jadwal untuk sesi ini.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card mt-5">
    <div class="card-footer border-t-0 bg-white">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="help">
          Format jam <span class="kbd">HH:MM</span>. Menyimpan akan menandai baris sebagai
          dikonfirmasi dan menghitung ulang rekap.
        </p>
        <button type="submit" class="btn btn-primary">
          <?= ikon('simpan', 'h-4 w-4') ?> Simpan jadwal
        </button>
      </div>
    </div>
  </div>
</form>

<?php if ($pembanding): ?>
  <div class="card mt-5">
    <div class="card-header">
      <div>
        <h2 class="section-title">Pembanding dari label workcode</h2>
        <p class="help mt-0.5">Nilai yang muncul di data mentah. Tidak dipakai menghitung.</p>
      </div>
      <span class="badge badge-slate">referensi</span>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Sesi</th>
            <th>Grup hari</th>
            <th>Jam di data</th>
            <th class="w-[30%]">Jumlah baris</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pembanding as $r): ?>
            <?php $lebar = $maksPembanding > 0 ? 100 * (int) $r['jumlah_baris'] / $maksPembanding : 0; ?>
            <tr>
              <td class="font-medium text-slate-700"><?= e($r['sesi']) ?></td>
              <td class="text-slate-600"><?= e($r['grup_hari']) ?></td>
              <td class="tabular-nums text-slate-600">
                <?= e($r['jam_mulai']) ?> &ndash; <?= e($r['jam_selesai']) ?>
              </td>
              <td>
                <div class="flex items-center gap-2">
                  <div class="progress flex-1">
                    <div class="progress-bar bg-slate-400" style="width: <?= number_format($lebar, 1, '.', '') ?>%"></div>
                  </div>
                  <span class="w-12 text-right text-[11px] font-semibold tabular-nums text-slate-500">
                    <?= number_format((int) $r['jumlah_baris'], 0, ',', '.') ?>
                  </span>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
