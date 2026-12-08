<?php
$meta = [
    'istirahat_menit' => [
        'label' => 'Potongan istirahat',
        'ket' => 'Menit istirahat yang dikurangkan saat menghitung durasi kerja (aturan 5c).',
        'aturan' => '5c',
    ],
    'batas_toleransi_menit' => [
        'label' => 'Batas toleransi ganti',
        'ket' => 'Batas maksimum menit keterlambatan yang bisa ditutup lembur.',
        'aturan' => 'Toleransi',
    ],
    'durasi_ijin_menit' => [
        'label' => 'Cadangan durasi ijin',
        'ket' => 'Dipakai bila kode ijin belum punya aturan sendiri (cadangan 5b).',
        'aturan' => '5b',
    ],
    'lupa_absen_tanpa_surat_menit' => [
        'label' => 'Lupa absen tanpa surat',
        'ket' => 'Durasi bila ijin kosong dan absen tidak lengkap. Default 0 mengikuti data.',
        'aturan' => 'Lupa absen',
    ],
];
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Pengaturan</div>
    <h1 class="page-title">Konfigurasi</h1>
    <p class="page-description">
      Parameter perhitungan yang disimpan di database, bukan di kode. Setiap
      perubahan langsung menghitung ulang seluruh data.
    </p>
  </div>
</div>

<div class="alert alert-info mb-5">
  <?= ikon('info', 'h-5 w-5 shrink-0') ?>
  <div>
    Nilai di halaman ini memengaruhi hasil hitung dan rekap. Pastikan angkanya
    sudah sesuai keputusan kantor sebelum menyimpan.
  </div>
</div>

<form method="post" action="<?= e(url('konfigurasi')) ?>">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="section-title">Parameter perhitungan</h2>
        <p class="help mt-0.5">Semua nilai dalam satuan menit kecuali disebut lain.</p>
      </div>
      <span class="badge badge-slate"><?= count($baris) ?> parameter</span>
    </div>

    <div class="divide-y divide-slate-100">
      <?php foreach ($baris as $r): ?>
        <?php
        $kunci = (string) $r['kunci'];
        $info = $meta[$kunci] ?? [
            'label' => $kunci,
            'ket' => $r['keterangan'] !== '' ? $r['keterangan'] : 'Parameter tambahan.',
            'aturan' => '',
        ];
        $nilai = (int) $r['nilai'];
        ?>
        <div class="grid gap-3 px-5 py-4 sm:grid-cols-[1fr_260px] sm:items-center">
          <div class="flex gap-3">
            <div class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500">
              <?= ikon('konfigurasi', 'h-4 w-4') ?>
            </div>
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <label for="nilai_<?= e($kunci) ?>" class="text-sm font-semibold text-slate-800">
                  <?= e($info['label']) ?>
                </label>
                <?php if ($info['aturan'] !== ''): ?>
                  <span class="badge badge-slate"><?= e($info['aturan']) ?></span>
                <?php endif; ?>
              </div>
              <p class="mt-0.5 max-w-2xl text-xs leading-relaxed text-slate-500"><?= e($info['ket']) ?></p>
              <code class="mt-1.5 inline-block rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-500">
                <?= e($kunci) ?>
              </code>
            </div>
          </div>

          <div>
            <div class="input-group">
              <input id="nilai_<?= e($kunci) ?>" type="text" name="nilai_<?= e($kunci) ?>"
                     value="<?= e($r['nilai']) ?>" inputmode="numeric"
                     class="input pr-14 text-right font-semibold tabular-nums">
              <span class="input-suffix">menit</span>
            </div>
            <div class="mt-1 text-right text-[10px] tabular-nums text-slate-400">
              <?= sprintf('%02d:%02d', intdiv($nilai, 60), $nilai % 60) ?> jam:menit
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (!$baris): ?>
        <div class="px-5 py-10 text-center text-sm text-slate-400">
          Belum ada parameter konfigurasi.
        </div>
      <?php endif; ?>
    </div>

    <div class="card-footer">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="help">Menyimpan akan menghitung ulang rekap dan rekap disiplin.</p>
        <button type="submit" class="btn btn-primary">
          <?= ikon('ulang', 'h-4 w-4') ?> Simpan &amp; hitung ulang
        </button>
      </div>
    </div>
  </div>
</form>

<div class="mt-5 grid gap-3 sm:grid-cols-3">
  <div class="card p-4">
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
      <?= ikon('lock', 'h-4 w-4 text-slate-400') ?> Tersimpan lokal
    </div>
    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
      Parameter disimpan di tabel <span class="kbd">config</span> pada database SQLite.
    </p>
  </div>
  <div class="card p-4">
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
      <?= ikon('ulang', 'h-4 w-4 text-slate-400') ?> Hitung ulang otomatis
    </div>
    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
      Tidak perlu menjalankan proses terpisah setelah menyimpan.
    </p>
  </div>
  <div class="card p-4">
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
      <?= ikon('info', 'h-4 w-4 text-slate-400') ?> Nilai resmi kantor
    </div>
    <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
      Aplikasi tidak mengarang nilai; default mengikuti data dan konfirmasi.
    </p>
  </div>
</div>
