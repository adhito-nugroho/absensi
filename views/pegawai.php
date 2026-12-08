<div class="mb-6">
  <h1 class="text-xl font-semibold text-slate-900">Pegawai &amp; Sesi</h1>
  <p class="mt-1 text-sm text-slate-500">
    Urutan di halaman ini menentukan urutan tampil di <b>Rekap</b> dan
    <b>Rekap Disiplin</b>. Sesi menentukan jam pembanding keterlambatan.
  </p>
</div>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
  <div class="border-b border-slate-200 px-4 py-3">
    <h2 class="text-sm font-semibold text-slate-900">Urutan tampil</h2>
    <p class="mt-0.5 text-xs text-slate-500">
      Geser dengan tombol panah. Perubahan urutan langsung tersimpan.
    </p>
  </div>

  <div class="max-h-[64vh] overflow-auto">
    <table class="w-full text-[13px]">
      <thead class="sticky top-0 z-10">
        <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
          <th class="w-12 px-2 py-2 text-right font-semibold">No</th>
          <th class="w-24 px-2 py-2 font-semibold">Urut</th>
          <th class="px-3 py-2 font-semibold">Nama</th>
          <th class="px-3 py-2 font-semibold">NIP</th>
          <th class="px-3 py-2 font-semibold">Sesi</th>
          <th class="px-3 py-2 font-semibold">Sumber</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($baris as $i => $r): ?>
          <tr class="border-b border-slate-100 hover:bg-slate-50">
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $i + 1 ?></td>
            <td class="whitespace-nowrap px-2 py-1.5">
              <div class="flex gap-1">
                <?php if ($i > 0): ?>
                  <form method="post" action="<?= e(url('pegawai')) ?>">
                    <input type="hidden" name="aksi" value="pindah">
                    <input type="hidden" name="nip" value="<?= e($r['nip']) ?>">
                    <input type="hidden" name="posisi" value="<?= $i ?>">
                    <button type="submit"
                            class="rounded border border-slate-300 px-1.5 py-0.5 text-[11px]
                                   leading-none text-slate-600 hover:bg-slate-200"
                            title="Naik satu posisi">&uarr;</button>
                  </form>
                <?php endif; ?>
                <?php if ($i < count($baris) - 1): ?>
                  <form method="post" action="<?= e(url('pegawai')) ?>">
                    <input type="hidden" name="aksi" value="pindah">
                    <input type="hidden" name="nip" value="<?= e($r['nip']) ?>">
                    <input type="hidden" name="posisi" value="<?= $i + 2 ?>">
                    <button type="submit"
                            class="rounded border border-slate-300 px-1.5 py-0.5 text-[11px]
                                   leading-none text-slate-600 hover:bg-slate-200"
                            title="Turun satu posisi">&darr;</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
            <td class="px-3 py-1.5"><?= e($r['nama']) ?></td>
            <td class="whitespace-nowrap px-3 py-1.5 tabular-nums text-slate-500"><?= e($r['nip']) ?></td>
            <td class="px-3 py-1.5">
              <select form="form-sesi" name="sesi_<?= e($r['nip']) ?>"
                      class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm">
                <option value="SESI I" <?= $r['sesi'] === 'SESI I' ? 'selected' : '' ?>>SESI I</option>
                <option value="SESI II" <?= $r['sesi'] === 'SESI II' ? 'selected' : '' ?>>SESI II</option>
              </select>
            </td>
            <td class="px-3 py-1.5">
              <span class="rounded-full px-2 py-0.5 text-[11px]
                           <?= $r['dikonfirmasi']
                               ? 'bg-emerald-100 text-emerald-800'
                               : 'bg-slate-100 text-slate-600' ?>">
                <?= e($r['sumber'] ?: '-') ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <form id="form-sesi" method="post" action="<?= e(url('pegawai')) ?>"
        class="border-t border-slate-200 px-4 py-3">
    <input type="hidden" name="aksi" value="simpan_sesi">
    <button type="submit"
            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white
                   shadow-sm transition hover:bg-brand-700">Simpan sesi pegawai</button>
    <span class="ml-2 text-xs text-slate-500">
      Mengubah sesi akan menghitung ulang rekap.
    </span>
  </form>
</div>
