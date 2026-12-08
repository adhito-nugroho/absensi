<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
  <div>
    <h1 class="text-xl font-semibold text-slate-900">Rekap Bulanan</h1>
    <p class="mt-1 text-sm text-slate-500">
      Baris per pegawai per tanggal, dikelompokkan per pegawai.
    </p>
  </div>
  <form method="get" action="index.php" class="flex flex-wrap items-end gap-2">
    <input type="hidden" name="r" value="rekap">
    <div>
      <label class="mb-1 block text-xs text-slate-500">Bulan</label>
      <select name="bulan" onchange="this.form.submit()"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <?php foreach ($bulan_tersedia as $b): ?>
          <option value="<?= e($b) ?>" <?= $b === $bulan ? 'selected' : '' ?>><?= e($b) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($bulan !== ''): ?>
      <a href="<?= e(url('rekap_xlsx', ['bulan' => $bulan])) ?>"
         class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white
                shadow-sm transition hover:bg-emerald-700">Unduh .xlsx</a>
    <?php endif; ?>
  </form>
</div>

<?php if ($baris): ?>
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
  <div class="max-h-[72vh] overflow-auto">
    <table class="w-full border-collapse text-[13px]">
      <thead class="sticky top-0 z-10">
        <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
          <?php foreach ($kolom as $k): ?>
            <th class="whitespace-nowrap border-b border-slate-200 px-2.5 py-2 font-semibold">
              <?= e($k) ?>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php $nipSebelum = null; foreach ($baris as $r): ?>
          <?php if ($r['nip_grup'] !== $nipSebelum): $nipSebelum = $r['nip_grup']; ?>
            <tr class="bg-brand-50">
              <td colspan="<?= count($kolom) ?>"
                  class="border-b border-slate-200 px-3 py-2 font-medium text-brand-700">
                <?= e($r['NAMA']) ?> <span class="text-slate-400">&middot; <?= e($r['NIP']) ?></span>
              </td>
            </tr>
          <?php endif; ?>
          <tr class="hover:bg-slate-50">
            <?php foreach ($kolom as $k): ?>
              <?php
                $nilai = $r[$k] ?? '';
                $tengah = in_array($k, KOLOM_REKAP_TENGAH, true);
                $potong = $k === 'IJIN';
                $rapat = in_array($k, ['NO', 'TANGGAL', 'HARI', 'MASUK', 'SIANG', 'KELUAR'], true);
              ?>
              <td class="border-b border-slate-100 px-2.5 py-1.5
                         <?= $tengah ? 'text-center tabular-nums' : '' ?>
                         <?= $rapat ? 'whitespace-nowrap' : '' ?>
                         <?= $potong ? 'max-w-[360px] truncate text-slate-500' : '' ?>"
                  <?= $potong ? 'title="' . e($nilai) . '"' : '' ?>>
                <?= e($nilai) ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="mt-2 text-xs text-slate-500"><?= count($baris) ?> baris untuk bulan <?= e($bulan) ?>.</p>
<?php else: ?>
<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
  Tidak ada data untuk bulan <?= e($bulan ?: '(belum dipilih)') ?>.
</div>
<?php endif; ?>
