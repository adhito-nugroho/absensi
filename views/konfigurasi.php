<div class="mb-6">
  <h1 class="text-xl font-semibold text-slate-900">Konfigurasi</h1>
  <p class="mt-1 text-sm text-slate-500">Parameter perhitungan. Disimpan di tabel, bukan di kode.</p>
</div>

<?php
$keterangan = [
    'istirahat_menit' => 'Potongan istirahat (menit) pada aturan 5c.',
    'batas_toleransi_menit' => 'Batas maksimum toleransi ganti (menit).',
    'durasi_ijin_menit' => 'Cadangan 5b bila kode ijin belum punya aturan.',
    'lupa_absen_tanpa_surat_menit' => 'Durasi bila ijin kosong dan absen tidak lengkap.',
];
?>

<form method="post" action="<?= e(url('konfigurasi')) ?>">
  <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-[13px]">
      <thead>
        <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
          <th class="px-3 py-2 font-semibold">Kunci</th>
          <th class="px-3 py-2 font-semibold">Nilai</th>
          <th class="px-3 py-2 font-semibold">Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($baris as $r): ?>
          <tr class="border-b border-slate-100">
            <td class="px-3 py-2">
              <input type="hidden" name="kunci[]" value="<?= e($r['kunci']) ?>">
              <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs"><?= e($r['kunci']) ?></code>
            </td>
            <td class="px-3 py-2">
              <input type="text" name="nilai_<?= e($r['kunci']) ?>" value="<?= e($r['nilai']) ?>"
                     class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
            </td>
            <td class="px-3 py-2 text-xs text-slate-500">
              <?= e($keterangan[$r['kunci']] ?? $r['keterangan']) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="border-t border-slate-200 px-4 py-3">
      <button type="submit"
              class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm
                     transition hover:bg-brand-700">Simpan &amp; hitung ulang</button>
    </div>
  </div>
</form>
