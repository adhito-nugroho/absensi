<div class="mb-6">
  <h1 class="text-xl font-semibold text-slate-900">Aturan Durasi Ijin</h1>
  <p class="mt-1 text-sm text-slate-500">
    Durasi untuk baris dengan ijin disetujui, dipetakan per kode ijin. Nilai ini
    berasal dari konfirmasi kantor, bukan tebakan dari data.
  </p>
</div>

<?php if ($belum): ?>
  <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    Kode ijin ini muncul di data tetapi belum punya aturan (dihitung dengan
    cadangan 5b): <b><?= e(implode(', ', $belum)) ?></b>. Tambahkan di bawah.
  </div>
<?php endif; ?>

<form method="post" action="<?= e(url('ijin')) ?>">
  <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-4 py-3">
      <h2 class="text-sm font-semibold text-slate-900">Kode terdaftar</h2>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-[13px]">
        <thead>
          <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
            <th class="px-3 py-2 font-semibold">Kode</th>
            <th class="px-3 py-2 font-semibold">Arti</th>
            <th class="px-3 py-2 font-semibold">Durasi (menit)</th>
            <th class="px-3 py-2 font-semibold">Syarat</th>
            <th class="px-3 py-2 font-semibold">
              Keterangan<br><span class="font-normal normal-case text-slate-400">tampil di MASUK/KELUAR</span>
            </th>
            <th class="px-3 py-2 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $r): ?>
            <tr class="border-b border-slate-100">
              <td class="px-3 py-2">
                <input type="hidden" name="kode[]" value="<?= e($r['kode']) ?>">
                <b class="font-mono"><?= e($r['kode']) ?></b>
              </td>
              <td class="px-3 py-2">
                <input type="text" name="arti_<?= e($r['kode']) ?>" value="<?= e($r['arti']) ?>"
                       class="w-64 rounded-lg border border-slate-300 px-2 py-1 text-sm">
              </td>
              <td class="px-3 py-2 whitespace-nowrap">
                <input type="text" name="menit_<?= e($r['kode']) ?>" value="<?= e($r['menit']) ?>"
                       class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
                <span class="ml-1 text-xs text-slate-400">
                  (<?= sprintf('%02d:%02d', intdiv((int) $r['menit'], 60), ((int) $r['menit']) % 60) ?>)
                </span>
              </td>
              <td class="px-3 py-2">
                <select name="syarat_<?= e($r['kode']) ?>"
                        class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm">
                  <?php foreach ([
                      SYARAT_SELALU => 'selalu',
                      SYARAT_ADA_TIMESTAMP => 'ada timestamp',
                      SYARAT_ADA_MASUK => 'ada masuk',
                      SYARAT_ADA_KELUAR => 'ada keluar',
                  ] as $nilai => $label): ?>
                    <option value="<?= e($nilai) ?>" <?= $r['syarat'] === $nilai ? 'selected' : '' ?>>
                      <?= e($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td class="px-3 py-2">
                <input type="text" name="keterangan_<?= e($r['kode']) ?>"
                       value="<?= e($r['keterangan']) ?>" placeholder="<?= e($r['kode']) ?>"
                       class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-center text-sm">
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
    <div class="border-t border-slate-200 px-4 py-3">
      <p class="text-xs text-slate-500">
        <b>selalu</b>: durasi berlaku apa pun kondisi absennya.
        <b>ada timestamp</b>: hanya bila ada jam masuk <i>atau</i> keluar.
        <b>Keterangan</b>: teks di kolom MASUK/KELUAR bila jamnya kosong, mis.
        <code class="rounded bg-slate-100 px-1">DL</code>. Kosongkan untuk memakai
        kode aslinya.
      </p>
      <button type="submit"
              class="mt-3 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white
                     shadow-sm transition hover:bg-brand-700">Simpan aturan</button>
    </div>
  </div>

  <div class="mt-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-slate-900">Tambah kode baru</h2>
    <div class="mt-3 flex flex-wrap items-end gap-3">
      <div>
        <label class="mb-1 block text-xs text-slate-500">Kode</label>
        <input type="text" name="kode_baru" placeholder="CT"
               class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
      </div>
      <div>
        <label class="mb-1 block text-xs text-slate-500">Arti</label>
        <input type="text" name="arti_baru" placeholder="Cuti Tahunan"
               class="w-56 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
      </div>
      <div>
        <label class="mb-1 block text-xs text-slate-500">Menit</label>
        <input type="text" name="menit_baru" placeholder="510"
               class="w-20 rounded-lg border border-slate-300 px-2 py-1.5 text-sm tabular-nums">
      </div>
      <div>
        <label class="mb-1 block text-xs text-slate-500">Keterangan</label>
        <input type="text" name="keterangan_baru" placeholder="CT"
               class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-center text-sm">
      </div>
      <div>
        <label class="mb-1 block text-xs text-slate-500">Syarat</label>
        <select name="syarat_baru"
                class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
          <option value="selalu">selalu</option>
          <option value="ada_timestamp">ada timestamp</option>
          <option value="ada_masuk">ada masuk</option>
          <option value="ada_keluar">ada keluar</option>
        </select>
      </div>
    </div>
    <p class="mt-2 text-xs text-slate-500">
      Kode seperti <code class="rounded bg-slate-100 px-1">CT</code> (Cuti Tahunan)
      belum ada di data contoh, jadi durasinya belum bisa diverifikasi. Isi hanya
      bila Anda tahu nilainya.
    </p>
  </div>
</form>
