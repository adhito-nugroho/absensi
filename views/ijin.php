<?php
$daftarSyarat = [
    SYARAT_SELALU => 'Selalu',
    SYARAT_ADA_TIMESTAMP => 'Ada timestamp',
    SYARAT_ADA_MASUK => 'Ada masuk',
    SYARAT_ADA_KELUAR => 'Ada keluar',
];
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Pengaturan</div>
    <h1 class="page-title">Aturan Durasi Ijin</h1>
    <p class="page-description">
      Durasi untuk baris dengan ijin disetujui, dipetakan per kode ijin. Nilai ini
      berasal dari konfirmasi kantor, bukan tebakan dari data.
    </p>
  </div>
</div>

<?php if ($belum): ?>
  <div class="alert alert-error mb-5">
    <?= ikon('alert', 'h-5 w-5 shrink-0') ?>
    <div>
      Kode ijin ini muncul di data tetapi belum punya aturan
      (sementara dihitung dengan cadangan 5b):
      <b><?= e(implode(', ', $belum)) ?></b>.
      <a href="#kode-baru" class="font-semibold underline underline-offset-2">Tambahkan aturannya</a>.
    </div>
  </div>
<?php endif; ?>

<form method="post" action="<?= e(url('ijin')) ?>">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="section-title">Kode terdaftar</h2>
        <p class="help mt-0.5">
          Durasi 0 berarti ijin tidak menambah jam kerja. Keterangan hanya untuk tampilan.
        </p>
      </div>
      <span class="badge badge-slate"><?= count($baris) ?> kode</span>
    </div>

    <div class="table-wrap">
      <table class="data-table min-w-[960px]">
        <thead>
          <tr>
            <th class="w-24">Kode</th>
            <th>Arti</th>
            <th class="w-32">Durasi</th>
            <th class="w-40">Syarat</th>
            <th class="w-32">Tampil sebagai</th>
            <th class="w-32">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $r): ?>
            <?php $menit = (int) $r['menit']; ?>
            <tr>
              <td>
                <input type="hidden" name="kode[]" value="<?= e($r['kode']) ?>">
                <span class="inline-flex rounded-lg bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-700">
                  <?= e($r['kode']) ?>
                </span>
              </td>
              <td>
                <input type="text" name="arti_<?= e($r['kode']) ?>" value="<?= e($r['arti']) ?>"
                       class="input input-sm w-full min-w-[220px]"
                       aria-label="Arti kode <?= e($r['kode']) ?>">
              </td>
              <td>
                <div class="input-group">
                  <input type="text" name="menit_<?= e($r['kode']) ?>" value="<?= e($r['menit']) ?>"
                         inputmode="numeric" class="input input-sm pr-12 tabular-nums"
                         aria-label="Durasi menit kode <?= e($r['kode']) ?>">
                  <span class="input-suffix">mnt</span>
                </div>
                <div class="mt-1 text-[10px] tabular-nums text-slate-400">
                  <?= sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60) ?>
                </div>
              </td>
              <td>
                <select name="syarat_<?= e($r['kode']) ?>" class="select select-sm"
                        aria-label="Syarat kode <?= e($r['kode']) ?>">
                  <?php foreach ($daftarSyarat as $nilai => $label): ?>
                    <option value="<?= e($nilai) ?>" <?= $r['syarat'] === $nilai ? 'selected' : '' ?>>
                      <?= e($label) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td>
                <input type="text" name="keterangan_<?= e($r['kode']) ?>"
                       value="<?= e($r['keterangan']) ?>" placeholder="<?= e($r['kode']) ?>"
                       class="input input-sm text-center"
                       aria-label="Keterangan tampil kode <?= e($r['kode']) ?>">
              </td>
              <td>
                <?php if ($r['dikonfirmasi']): ?>
                  <span class="badge badge-green"><?= ikon('check', 'h-3 w-3') ?> dikonfirmasi</span>
                <?php else: ?>
                  <span class="badge badge-amber">belum</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="card-footer">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="help">
          <b>Selalu</b>: durasi berlaku apa pun kondisi absennya.
          <b>Ada timestamp</b>: hanya bila ada jam masuk <i>atau</i> keluar.
        </p>
        <button type="submit" class="btn btn-primary">
          <?= ikon('simpan', 'h-4 w-4') ?> Simpan aturan
        </button>
      </div>
    </div>
  </div>

  <div id="kode-baru" class="card mt-5 scroll-mt-24">
    <div class="card-header">
      <div>
        <h2 class="section-title">Tambah kode baru</h2>
        <p class="help mt-0.5">
          Untuk kode yang belum terdaftar. Nilai harus dari konfirmasi kantor.
        </p>
      </div>
      <span class="badge badge-blue"><?= ikon('plus', 'h-3 w-3') ?> kode baru</span>
    </div>
    <div class="card-body">
      <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <div>
          <label for="kode_baru" class="label">Kode</label>
          <input id="kode_baru" type="text" name="kode_baru" placeholder="CT"
                 class="input input-sm font-mono uppercase">
        </div>
        <div class="xl:col-span-2">
          <label for="arti_baru" class="label">Arti</label>
          <input id="arti_baru" type="text" name="arti_baru" placeholder="Cuti Tahunan"
                 class="input input-sm">
        </div>
        <div>
          <label for="menit_baru" class="label">Durasi (menit)</label>
          <input id="menit_baru" type="text" name="menit_baru" placeholder="510"
                 inputmode="numeric" class="input input-sm tabular-nums">
        </div>
        <div>
          <label for="keterangan_baru" class="label">Tampil sebagai</label>
          <input id="keterangan_baru" type="text" name="keterangan_baru" placeholder="CT"
                 class="input input-sm text-center">
        </div>
        <div class="sm:col-span-2 xl:col-span-2">
          <label for="syarat_baru" class="label">Syarat</label>
          <select id="syarat_baru" name="syarat_baru" class="select select-sm">
            <?php foreach ($daftarSyarat as $nilai => $label): ?>
              <option value="<?= e($nilai) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex items-end xl:col-span-3">
          <p class="help">
            Kode seperti <span class="kbd">CT</span> belum ada di data contoh, jadi durasinya
            belum bisa diverifikasi. Isi hanya bila Anda tahu nilainya.
          </p>
        </div>
      </div>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary">
        <?= ikon('plus', 'h-4 w-4') ?> Tambah / perbarui kode
      </button>
    </div>
  </div>
</form>

<details class="card mt-5">
  <summary class="detail-summary px-5 py-4">
    <?= ikon('info', 'h-4 w-4 text-slate-400') ?>
    Cara aturan ini dipakai
    <span class="ml-auto text-xs font-normal text-slate-400">klik untuk membuka</span>
  </summary>
  <div class="grid gap-3 border-t border-slate-100 px-5 py-4 sm:grid-cols-2">
    <?php foreach ([
        ['Durasi ijin disetujui', 'Bila baris punya ijin berstatus Approve, durasi kerja diambil dari aturan kode ini.'],
        ['Keterangan tampilan', 'Bila jam masuk/keluar kosong, sel diisi teks ini (mis. DL). Kosongkan untuk memakai kode asli.'],
        ['Cadangan 5b', 'Kode yang belum terdaftar dihitung dengan durasi cadangan pada halaman Konfigurasi.'],
        ['Murni tampilan', 'Kolom keterangan tidak memengaruhi hitungan apa pun.'],
    ] as [$judul, $ket]): ?>
      <div class="flex gap-2">
        <span class="rule-dot"></span>
        <div>
          <div class="text-xs font-semibold text-slate-700"><?= e($judul) ?></div>
          <div class="text-[11px] leading-relaxed text-slate-500"><?= e($ket) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</details>
