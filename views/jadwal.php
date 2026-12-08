<div class="mb-6">
  <h1 class="text-xl font-semibold text-slate-900">Jadwal Sesi</h1>
  <p class="mt-1 text-sm text-slate-500">
    Tabel ini yang dipakai menghitung. Nilai dari label workcode hanya pembanding.
    Sabtu dan Minggu tidak punya jadwal.
  </p>
</div>

<form method="post" action="<?= e(url('jadwal')) ?>">
  <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-slate-900">Jadwal aktif</h2>
    <div class="mt-3 overflow-x-auto">
      <table class="w-full text-[13px]">
        <thead>
          <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
            <th class="px-3 py-2 font-semibold">Sesi</th>
            <th class="px-3 py-2 font-semibold">Grup hari</th>
            <th class="px-3 py-2 font-semibold">Jam mulai</th>
            <th class="px-3 py-2 font-semibold">Jam selesai</th>
            <th class="px-3 py-2 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $i => $r): ?>
            <tr class="border-b border-slate-100">
              <td class="px-3 py-2 font-medium">
                <input type="hidden" name="sesi_<?= e($i) ?>" value="<?= e($r['sesi']) ?>">
                <input type="hidden" name="grup_<?= e($i) ?>" value="<?= e($r['grup_hari']) ?>">
                <?= e($r['sesi']) ?>
              </td>
              <td class="px-3 py-2"><?= e($r['grup_hari']) ?></td>
              <td class="px-3 py-2">
                <input type="text" name="mulai_<?= e($i) ?>" value="<?= e($r['jam_mulai']) ?>"
                       class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
              </td>
              <td class="px-3 py-2">
                <input type="text" name="selesai_<?= e($i) ?>" value="<?= e($r['jam_selesai']) ?>"
                       class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
              </td>
              <td class="px-3 py-2">
                <?php if ($r['dikonfirmasi']): ?>
                  <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-800">dikonfirmasi</span>
                <?php else: ?>
                  <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">belum</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="mt-3 text-xs text-slate-500">
      Format HH:MM atau HH:MM:SS. Menyimpan akan menandai baris sebagai
      dikonfirmasi dan menghitung ulang rekap.
    </p>
    <button type="submit"
            class="mt-3 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm
                   transition hover:bg-brand-700">Simpan jadwal</button>
  </div>
</form>

<?php if ($pembanding): ?>
<div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
  <div class="border-b border-slate-200 px-4 py-3">
    <h2 class="text-sm font-semibold text-slate-900">Pembanding dari label workcode</h2>
    <p class="mt-0.5 text-xs text-slate-500">Nilai yang muncul di data mentah. Tidak dipakai menghitung.</p>
  </div>
  <table class="w-full text-[13px]">
    <thead>
      <tr class="bg-slate-50 text-left text-[11px] uppercase tracking-wide text-slate-600">
        <th class="px-3 py-2 font-semibold">Sesi</th>
        <th class="px-3 py-2 font-semibold">Grup hari</th>
        <th class="px-3 py-2 font-semibold">Muncul di data</th>
        <th class="px-3 py-2 text-center font-semibold">Jumlah baris</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($pembanding as $r): ?>
        <tr class="border-b border-slate-100">
          <td class="px-3 py-1.5"><?= e($r['sesi']) ?></td>
          <td class="px-3 py-1.5"><?= e($r['grup_hari']) ?></td>
          <td class="px-3 py-1.5 tabular-nums"><?= e($r['jam_mulai']) ?> &ndash; <?= e($r['jam_selesai']) ?></td>
          <td class="px-3 py-1.5 text-center tabular-nums"><?= e($r['jumlah_baris']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
