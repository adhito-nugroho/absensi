<?php
/** @var array<int, array<string, mixed>> $pegawai */
$daftarPegawai = is_array($pegawai ?? null) ? $pegawai : [];
$belumDipakai = array_diff(array_keys($upacara_auto), array_keys($upacara));
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Pengaturan</div>
    <h1 class="page-title">Bobot &amp; Rupiah</h1>
    <p class="page-description">
      Pengaturan tanggal upacara, bobot serta nominal rupiah potongan, dan nilai perilaku berakhlak untuk Rekap
      Disiplin.
    </p>
  </div>
  <a href="<?= e(url('disiplin', ['bulan' => $bulan])) ?>" class="btn btn-secondary">
    <?= ikon('disiplin', 'h-4 w-4') ?>
    Lihat rekap
    <?= e(label_bulan((string) $bulan)) ?>
  </a>
</div>

<div class="mb-5 flex flex-wrap gap-2 items-center">
  <form method="get" action="index.php" class="flex items-end gap-2">
    <input type="hidden" name="r" value="disiplin_setting">
    <div>
      <label for="bulan_setting" class="label">Periode</label>
      <select id="bulan_setting" name="bulan" onchange="this.form.submit()" class="select min-w-[170px]">
        <?php foreach ($bulan_tersedia as $b): ?>
          <option value="<?= e($b) ?>" <?= $b === $bulan ? 'selected' : '' ?>>
            <?= e(label_bulan($b)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>
  </form>
  <div class="flex flex-wrap gap-2 ml-auto">
    <a href="#upacara" class="chip">
      <?= ikon('kalender', 'h-3.5 w-3.5') ?> Tanggal upacara
    </a>
    <a href="#bobot" class="chip">
      <?= ikon('koin', 'h-3.5 w-3.5') ?> Bobot &amp; rupiah
    </a>
    <a href="#berakhlak" class="chip">
      <?= ikon('user', 'h-3.5 w-3.5') ?> Perilaku berakhlak
    </a>
  </div>
</div>

<!-- ============================================================ -->
<!-- Tanggal Upacara                                               -->
<!-- ============================================================ -->
<div id="upacara" class="card scroll-mt-24">
  <div class="card-header">
    <div>
      <h2 class="section-title">Tanggal upacara &mdash;
        <?= e(label_bulan((string) $bulan)) ?>
      </h2>
      <p class="help mt-0.5">
        Upacara tidak tentu tiap bulan. Tanggal di sini dipakai untuk menghitung
        kolom <b>Tidak apel/upacara/senam</b>.
      </p>
    </div>
    <form method="post" action="<?= e(url('disiplin_setting')) ?>">
      <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
      <input type="hidden" name="aksi" value="upacara_auto">
      <button type="submit" class="btn btn-secondary btn-sm">
        <?= ikon('sparkles', 'h-3.5 w-3.5') ?>
        Deteksi dari workcode
      </button>
    </form>
  </div>

  <?php if ($upacara_ganda): ?>
    <div class="mx-5 mt-4 alert alert-warning">
      <?= ikon('alert', 'h-5 w-5 shrink-0') ?>
      <div>
        Tanggal berikut punya <b>lebih dari satu label upacara</b> di data mentah.
        Keterangan diambil dari label terbanyak; periksa bila perlu:
        <b>
          <?= e(implode(', ', array_column($upacara_ganda, 'tgl'))) ?>
        </b>
      </div>
    </div>
  <?php endif; ?>

  <div class="card-body grid gap-5 lg:grid-cols-[1.7fr_1fr]">
    <div>
      <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="data-table">
          <thead>
            <tr>
              <th class="whitespace-nowrap">Tanggal</th>
              <th>Hari</th>
              <th>Keterangan</th>
              <th>Sumber</th>
              <th class="w-16"></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$upacara): ?>
              <tr>
                <td colspan="5" class="px-4 py-8">
                  <div class="empty-state border-0 bg-transparent py-4">
                    <?= ikon('kalender', 'h-6 w-6 text-slate-300') ?>
                    <div class="text-xs font-medium text-slate-500">Belum ada tanggal upacara</div>
                    <div class="text-[11px] text-slate-400">Deteksi dari workcode atau tambahkan manual.</div>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
            <?php foreach ($upacara as $tgl => $r): ?>
              <tr>
                <td class="whitespace-nowrap">
                  <div class="font-medium text-slate-800">
                    <?= e(label_tanggal_singkat((string) $tgl)) ?>
                  </div>
                  <div class="text-[10px] text-slate-400">
                    <?= e(substr((string) $tgl, 0, 4)) ?>
                  </div>
                </td>
                <td class="text-slate-600">
                  <?= e(nama_hari((string) $tgl)) ?>
                </td>
                <td class="max-w-[320px] truncate text-slate-600" title="<?= e($r['keterangan']) ?>">
                  <?= e($r['keterangan']) ?>
                </td>
                <td>
                  <span class="badge <?= $r['sumber'] === 'auto' ? 'badge-sky' : 'badge-violet' ?>">
                    <?= e($r['sumber']) ?>
                  </span>
                </td>
                <td class="text-right">
                  <form method="post" action="<?= e(url('disiplin_setting')) ?>"
                    data-confirm="Hapus tanggal upacara <?= e((string) $tgl) ?>?">
                    <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
                    <input type="hidden" name="aksi" value="upacara_hapus">
                    <input type="hidden" name="tgl_upacara" value="<?= e($tgl) ?>">
                    <button type="submit" class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                      <?= ikon('hapus', 'h-3.5 w-3.5') ?> Hapus
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($belumDipakai): ?>
        <p class="help mt-2">
          Terdeteksi di workcode tetapi belum ditambahkan:
          <b>
            <?= e(implode(', ', $belumDipakai)) ?>
          </b>
        </p>
      <?php endif; ?>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
      <h3 class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Tambah manual</h3>
      <form method="post" action="<?= e(url('disiplin_setting')) ?>" class="mt-3 space-y-3">
        <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
        <input type="hidden" name="aksi" value="upacara_tambah">
        <div>
          <label for="tgl_upacara" class="label">Tanggal</label>
          <select id="tgl_upacara" name="tgl_upacara" required class="select select-sm">
            <?php foreach ($semua_tanggal as $t): ?>
              <option value="<?= e($t) ?>" <?= isset($upacara[$t]) ? 'disabled' : '' ?>>
                <?= e(label_tanggal_singkat($t)) ?> (
                <?= e(nama_hari($t)) ?>)
                <?= isset($upacara[$t]) ? ' - sudah ada' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="ket_upacara" class="label">Keterangan</label>
          <input id="ket_upacara" type="text" name="ket_upacara" placeholder="Upacara HUT ..." class="input input-sm">
        </div>
        <button type="submit" class="btn btn-primary btn-sm w-full">
          <?= ikon('plus', 'h-3.5 w-3.5') ?> Tambah tanggal
        </button>
      </form>
      <p class="mt-3 text-[11px] leading-relaxed text-slate-400">
        Deteksi otomatis tidak menimpa entri manual.
      </p>
    </div>
  </div>
</div>

<!-- ============================================================ -->
<!-- Bobot & Rupiah                                                -->
<!-- ============================================================ -->
<form method="post" action="<?= e(url('disiplin_setting')) ?>" id="bobot" class="mt-5 scroll-mt-24">
  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <input type="hidden" name="aksi" value="simpan_bobot">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="section-title">Bobot &amp; rupiah</h2>
        <p class="help mt-0.5">
          Kolom Rp pada rekap dihitung dari nilai ini. Biarkan 0 bila belum dipakai.
          Aplikasi tidak mengarang nilai.
        </p>
      </div>
      <span class="badge badge-slate">
        <?= count($setting_def) ?> parameter
      </span>
    </div>
    <div class="card-body">
      <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($setting_def as $kunci => [$default, $keterangan]): ?>
          <?php $satuan = str_ends_with($kunci, '_rupiah') ? 'Rp' : '%'; ?>
          <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3">
            <label for="nilai_<?= e($kunci) ?>" class="mb-1.5 block text-[11px] font-medium leading-snug text-slate-600">
              <?= e($keterangan) ?>
            </label>
            <div class="input-group">
              <input type="hidden" name="kunci[]" value="<?= e($kunci) ?>">
              <input id="nilai_<?= e($kunci) ?>" type="text" name="nilai_<?= e($kunci) ?>"
                value="<?= e($setting[$kunci] ?? $default) ?>" inputmode="<?= $satuan === 'Rp' ? 'numeric' : 'decimal' ?>"
                class="input input-sm pr-10 tabular-nums">
              <span class="input-suffix">
                <?= e($satuan) ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card-footer">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="help">Perubahan bobot langsung memengaruhi kolom Rp dan total potongan.</p>
        <button type="submit" class="btn btn-primary">
          <?= ikon('simpan', 'h-4 w-4') ?> Simpan bobot &amp; rupiah
        </button>
      </div>
    </div>
  </div>
</form>

<!-- ============================================================ -->
<!-- Perilaku Berakhlak                                            -->
<!-- ============================================================ -->
<form method="post" action="<?= e(url('disiplin_setting')) ?>" id="berakhlak" class="mt-5 scroll-mt-24">
  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <input type="hidden" name="aksi" value="simpan_berakhlak">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="section-title">Perilaku berakhlak</h2>
        <p class="help mt-0.5">
          Diisi manual per pegawai. Tidak dihitung otomatis dari data absen.
        </p>
      </div>
      <span class="badge badge-violet">manual</span>
    </div>
    <div class="max-h-[62vh] overflow-auto">
      <table class="data-table table-sticky">
        <thead>
          <tr>
            <th class="w-[32%]">Nama</th>
            <th>Kriteria</th>
            <th class="w-28">Bobot (%)</th>
            <th class="w-36">Rupiah</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftarPegawai as $p): ?>
            <tr>
              <td class="whitespace-nowrap">
                <input type="hidden" name="nip[]" value="<?= e($p['nip']) ?>">
                <div class="flex items-center gap-2">
                  <span class="avatar avatar-sm" title="NIP <?= e($p['nip']) ?>">
                    <?= e(avatar_nip((string) $p['nip'], (string) $p['nama'])) ?>
                  </span>
                  <span class="font-medium text-slate-700">
                    <?= e($p['nama']) ?>
                  </span>
                </div>
              </td>
              <td>
                <input type="text" name="kriteria_<?= e($p['nip']) ?>" value="<?= e($p['berakhlak_kriteria'] ?? '') ?>"
                  placeholder="Contoh: apel pagi tepat waktu" class="input input-sm">
              </td>
              <td>
                <input type="text" name="bobot_<?= e($p['nip']) ?>" value="<?= e($p['berakhlak_bobot'] ?? '') ?>"
                  inputmode="decimal" class="input input-sm tabular-nums">
              </td>
              <td>
                <input type="text" name="rupiah_<?= e($p['nip']) ?>" value="<?= e($p['berakhlak_rupiah'] ?? '') ?>"
                  inputmode="numeric" class="input input-sm tabular-nums">
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$daftarPegawai): ?>
            <tr>
              <td colspan="4" class="px-4 py-8 text-center text-sm text-slate-400">
                Belum ada pegawai pada periode ini.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="help">Nilai ini tersimpan per pegawai per bulan.</p>
        <button type="submit" class="btn btn-primary">
          <?= ikon('simpan', 'h-4 w-4') ?> Simpan perilaku berakhlak
        </button>
      </div>
    </div>
  </div>
</form>