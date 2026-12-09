<?php
$totalPegawai = count($baris);
$jumlahSesi1 = 0;
$jumlahSesi2 = 0;
$belumUrut = 0;
foreach ($baris as $r) {
    if (($r['sesi'] ?? '') === 'SESI I') {
        $jumlahSesi1++;
    } elseif (($r['sesi'] ?? '') === 'SESI II') {
        $jumlahSesi2++;
    }
    if ((int) ($r['urutan'] ?? 0) === 0) {
        $belumUrut++;
    }
}
$labelSumber = [
    'konfirmasi_pengguna' => 'Resmi',
    'disunting_pengguna' => 'Diubah',
    'default' => 'Default',
];
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Pengaturan</div>
    <h1 class="page-title">Pegawai &amp; Sesi</h1>
    <p class="page-description">
      Pengaturan urutan tampil pegawai dan penentuan sesi kerja sebagai pembanding keterlambatan di Rekap serta Rekap Disiplin.
    </p>
  </div>
</div>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($totalPegawai, 0, ',', '.') ?></div>
        <div class="stat-label">Total pegawai</div>
      </div>
      <div class="stat-icon stat-icon-brand"><?= ikon('pegawai', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Pegawai yang muncul di data absensi.</div>
  </div>
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($jumlahSesi1, 0, ',', '.') ?></div>
        <div class="stat-label">Sesi I</div>
      </div>
      <div class="stat-icon stat-icon-sky"><?= ikon('clock', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Masuk lebih awal, pulang lebih awal.</div>
  </div>
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($jumlahSesi2, 0, ',', '.') ?></div>
        <div class="stat-label">Sesi II</div>
      </div>
      <div class="stat-icon stat-icon-emerald"><?= ikon('clock', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Sesi utama sebagian besar pegawai.</div>
  </div>
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format($belumUrut, 0, ',', '.') ?></div>
        <div class="stat-label">Belum diatur urutannya</div>
      </div>
      <div class="stat-icon stat-icon-amber"><?= ikon('daftar', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Otomatis ditaruh paling akhir, urut nama.</div>
  </div>
</div>

<form id="form-urutan" method="post" action="<?= e(url('pegawai')) ?>" class="hidden">
  <input type="hidden" name="aksi" value="simpan_urutan">
  <div data-order-inputs>
    <?php foreach ($baris as $r): ?>
      <input type="hidden" name="urutan_nip[]" value="<?= e($r['nip']) ?>">
    <?php endforeach; ?>
  </div>
</form>

<div class="card mt-5">
  <div class="card-header">
    <div>
      <h2 class="section-title">Urutan tampil &amp; sesi</h2>
      <p class="help mt-0.5">
        Seret baris lewat pegangan <span class="kbd">&#8942;&#8942;</span> atau gunakan
        tombol panah. Perubahan urutan disimpan dengan tombol <b>Simpan urutan</b>.
      </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <div class="filter-box">
        <?= ikon('search', 'filter-icon') ?>
        <input type="search" class="input input-search" placeholder="Cari nama atau NIP..."
               data-table-filter="#tabel-pegawai" data-filter-empty="#pegawai-kosong"
               aria-label="Cari pegawai">
      </div>
      <button type="submit" form="form-urutan" id="btn-simpan-urutan" class="btn btn-primary btn-sm">
        <?= ikon('simpan', 'h-3.5 w-3.5') ?> Simpan urutan
      </button>
    </div>
  </div>

  <div id="urutan-note" class="alert alert-warning mx-5 mt-4 hidden">
    <?= ikon('info', 'h-5 w-5 shrink-0') ?>
    <div>Urutan sudah diubah. Klik <b>Simpan urutan</b> agar rekap memakai urutan baru.</div>
  </div>

  <div class="table-scroll overflow-auto">
    <table id="tabel-pegawai" class="data-table table-sticky min-w-[980px]">
      <thead>
        <tr>
          <th class="w-10"></th>
          <th class="w-12 text-right">No</th>
          <th>Nama</th>
          <th>NIP</th>
          <th class="w-36">Sesi</th>
          <th>Sumber</th>
          <th class="w-28 text-right">Urutkan</th>
        </tr>
      </thead>
      <tbody data-sortable>
        <?php foreach ($baris as $i => $r): ?>
          <?php
          $sumber = (string) ($r['sumber'] ?? '');
          $teksSumber = $labelSumber[$sumber] ?? ($sumber !== '' ? $sumber : '-');
          $kelasSumber = $sumber === 'konfirmasi_pengguna'
              ? 'badge-green'
              : ($sumber === 'disunting_pengguna' ? 'badge-blue' : 'badge-slate');
          ?>
          <tr data-row data-sortable-row data-nip="<?= e($r['nip']) ?>">
            <td>
              <span data-drag-handle class="drag-handle inline-flex" title="Seret untuk memindahkan">
                <?= ikon('grip', 'h-4 w-4') ?>
              </span>
            </td>
            <td class="text-right text-xs tabular-nums text-slate-400" data-pos><?= $i + 1 ?></td>
            <td class="whitespace-nowrap">
              <div class="flex items-center gap-2.5">
                <span class="avatar" title="NIP <?= e($r['nip']) ?>"><?= e(avatar_nip((string) $r['nip'], (string) $r['nama'])) ?></span>
                <div class="min-w-0">
                  <div class="truncate font-medium text-slate-800"><?= e($r['nama']) ?></div>
                  <?php if (trim((string) $r['unit_kerja']) !== ''): ?>
                    <div class="truncate text-[10px] text-slate-400"><?= e($r['unit_kerja']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td class="mono whitespace-nowrap text-slate-500"><?= e($r['nip']) ?></td>
            <td>
              <select form="form-sesi" name="sesi_<?= e($r['nip']) ?>"
                      class="select select-sm"
                      aria-label="Sesi untuk <?= e($r['nama']) ?>">
                <option value="SESI I" <?= ($r['sesi'] ?? '') === 'SESI I' ? 'selected' : '' ?>>SESI I</option>
                <option value="SESI II" <?= ($r['sesi'] ?? '') === 'SESI II' ? 'selected' : '' ?>>SESI II</option>
              </select>
            </td>
            <td>
              <span class="badge <?= $kelasSumber ?>"><?= e($teksSumber) ?></span>
            </td>
            <td>
              <div class="flex items-center justify-end gap-1">
                <?php if ($i > 0): ?>
                  <form method="post" action="<?= e(url('pegawai')) ?>">
                    <input type="hidden" name="aksi" value="pindah">
                    <input type="hidden" name="nip" value="<?= e($r['nip']) ?>">
                    <input type="hidden" name="posisi" value="<?= $i ?>">
                    <button type="submit" class="btn btn-secondary btn-sm h-7 w-7 p-0" title="Naik satu posisi"
                            aria-label="Naikkan <?= e($r['nama']) ?>">
                      <span style="display:inline-flex;transform:rotate(180deg)"><?= ikon('chevron', 'h-3.5 w-3.5') ?></span>
                    </button>
                  </form>
                <?php endif; ?>
                <?php if ($i < count($baris) - 1): ?>
                  <form method="post" action="<?= e(url('pegawai')) ?>">
                    <input type="hidden" name="aksi" value="pindah">
                    <input type="hidden" name="nip" value="<?= e($r['nip']) ?>">
                    <input type="hidden" name="posisi" value="<?= $i + 2 ?>">
                    <button type="submit" class="btn btn-secondary btn-sm h-7 w-7 p-0" title="Turun satu posisi"
                            aria-label="Turunkan <?= e($r['nama']) ?>">
                      <?= ikon('chevron', 'h-3.5 w-3.5') ?>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <tr id="pegawai-kosong" class="hidden">
          <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">
            Tidak ada pegawai yang cocok dengan pencarian.
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <form id="form-sesi" method="post" action="<?= e(url('pegawai')) ?>" class="card-footer">
    <input type="hidden" name="aksi" value="simpan_sesi">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <p class="help">Mengubah sesi akan menghitung ulang rekap dan disiplin.</p>
      <button type="submit" class="btn btn-primary">
        <?= ikon('simpan', 'h-4 w-4') ?> Simpan sesi pegawai
      </button>
    </div>
  </form>
</div>
