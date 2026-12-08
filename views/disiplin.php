<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
  <div>
    <h1 class="text-xl font-semibold text-slate-900">Rekap Disiplin</h1>
    <p class="mt-1 text-sm text-slate-500">
      Rincian pengurangan disiplin kerja per pegawai.
    </p>
  </div>
  <form method="get" action="index.php" class="flex flex-wrap items-end gap-2">
    <input type="hidden" name="r" value="disiplin">
    <div>
      <label class="mb-1 block text-xs text-slate-500">Bulan</label>
      <select name="bulan" onchange="this.form.submit()"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <?php foreach ($bulan_tersedia as $b): ?>
          <option value="<?= e($b) ?>" <?= $b === $bulan ? 'selected' : '' ?>><?= e($b) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <a href="<?= e(url('disiplin_xlsx', ['bulan' => $bulan])) ?>"
       class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white
              shadow-sm transition hover:bg-emerald-700">Unduh .xlsx</a>
  </form>
</div>

<!-- ============ SETTING TANGGAL UPACARA ============ -->
<div class="mb-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h2 class="text-sm font-semibold text-slate-900">Tanggal Upacara &mdash; <?= e($bulan) ?></h2>
      <p class="mt-1 max-w-2xl text-xs text-slate-500">
        Upacara tidak tentu tiap bulan. Tanggal di bawah dipakai untuk menghitung
        kolom <b>Tidak Apel/Upacara/Senam</b>. Bisa dideteksi otomatis dari
        workcode, lalu ditambah atau dihapus manual.
      </p>
    </div>
    <form method="post" action="<?= e(url('disiplin')) ?>">
      <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
      <input type="hidden" name="aksi" value="upacara_auto">
      <button type="submit"
              class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm
                     font-medium text-slate-700 transition hover:bg-slate-50">
        Deteksi dari workcode
      </button>
    </form>
  </div>

  <?php if ($upacara_ganda): ?>
    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
      Perhatian: tanggal berikut punya <b>lebih dari satu label upacara</b> di data mentah,
      jadi keterangannya diambil dari yang terbanyak. Periksa dan sesuaikan bila perlu:
      <b><?= e(implode(', ', array_column($upacara_ganda, 'tgl'))) ?></b>
    </div>
  <?php endif; ?>

  <div class="mt-4 grid gap-4 lg:grid-cols-[2fr_1fr]">
    <div>
      <table class="w-full text-[13px]">
        <thead>
          <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
            <th class="px-3 py-2 font-semibold">Tanggal</th>
            <th class="px-3 py-2 font-semibold">Hari</th>
            <th class="px-3 py-2 font-semibold">Keterangan</th>
            <th class="px-3 py-2 font-semibold">Sumber</th>
            <th class="px-3 py-2"></th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$upacara): ?>
            <tr><td colspan="5" class="px-3 py-3 text-center text-xs text-slate-400">
              Belum ada tanggal upacara untuk bulan ini.
            </td></tr>
          <?php endif; ?>
          <?php foreach ($upacara as $tgl => $r): ?>
            <tr class="border-b border-slate-100">
              <td class="px-3 py-1.5 tabular-nums"><?= e($tgl) ?></td>
              <td class="px-3 py-1.5"><?= e(nama_hari($tgl)) ?></td>
              <td class="max-w-[320px] truncate px-3 py-1.5 text-slate-600"
                  title="<?= e($r['keterangan']) ?>"><?= e($r['keterangan']) ?></td>
              <td class="px-3 py-1.5">
                <span class="rounded-full px-2 py-0.5 text-[11px]
                             <?= $r['sumber'] === 'auto'
                                 ? 'bg-sky-100 text-sky-800'
                                 : 'bg-violet-100 text-violet-800' ?>">
                  <?= e($r['sumber']) ?>
                </span>
              </td>
              <td class="px-3 py-1.5 text-right">
                <form method="post" action="<?= e(url('disiplin')) ?>">
                  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
                  <input type="hidden" name="aksi" value="upacara_hapus">
                  <input type="hidden" name="tgl_upacara" value="<?= e($tgl) ?>">
                  <button type="submit"
                          class="rounded-md px-2 py-1 text-xs text-red-700 transition hover:bg-red-50">
                    Hapus
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
      <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Tambah manual</h3>
      <form method="post" action="<?= e(url('disiplin')) ?>" class="mt-3 space-y-3">
        <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
        <input type="hidden" name="aksi" value="upacara_tambah">
        <div>
          <label class="mb-1 block text-xs text-slate-500">Tanggal</label>
          <select name="tgl_upacara" required
                  class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
            <?php foreach ($semua_tanggal as $t): ?>
              <option value="<?= e($t) ?>">
                <?= e($t) ?> (<?= e(nama_hari($t)) ?>)<?= isset($upacara[$t]) ? ' - sudah ada' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="mb-1 block text-xs text-slate-500">Keterangan</label>
          <input type="text" name="ket_upacara" placeholder="Upacara HUT ..."
                 class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
        </div>
        <button type="submit"
                class="w-full rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-medium
                       text-white transition hover:bg-brand-700">Tambah</button>
      </form>

      <?php
        $belumDipakai = array_diff(array_keys($upacara_auto), array_keys($upacara));
        if ($belumDipakai):
      ?>
        <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
          Terdeteksi di workcode tapi belum ditambahkan:
          <b><?= e(implode(', ', $belumDipakai)) ?></b>
        </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ============ TABEL REKAP ============ -->
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
  <div class="border-b border-slate-200 px-4 py-3">
    <h2 class="text-sm font-semibold text-slate-900">Rincian Pengurangan Disiplin Kerja</h2>
    <p class="mt-0.5 text-xs text-slate-500">
      Lupa absen dihitung <b>per jam yang tidak tercatat</b>:
      tidak absen masuk = 1 kali, tidak absen pulang = 1 kali.
      Hari yang kosong total (tidak masuk dan tidak pulang) = <b>2 kali</b>.
      Tanpa kode ijin saja.
    </p>
  </div>
  <div class="max-h-[62vh] overflow-auto">
    <table class="w-full border-collapse text-[12px]">
      <thead class="sticky top-0 z-10">
        <tr class="bg-slate-100 text-[10px] uppercase leading-tight tracking-wide text-slate-600">
          <th rowspan="2" class="border-b border-slate-200 px-2 py-2 text-left font-semibold">Nama</th>
          <th colspan="2" class="border-b border-l border-slate-200 px-2 py-1 font-semibold"
              title="Bila tahun kosong total sudah dihitung sebagai 2x lupa absen, kolom ini tetap 0.">Tidak Masuk<br>Tanpa Ket.</th>
          <th colspan="2" class="border-b border-l border-slate-200 px-2 py-1 font-semibold">Lupa Absen<br>Tanpa TTD</th>
          <th colspan="2" class="border-b border-l border-slate-200 px-2 py-1 font-semibold">Tidak<br>Apel/Upacara/Senam</th>
          <th colspan="2" class="border-b border-l border-slate-200 px-2 py-1 font-semibold">Telat &ge;90<br>menit/hari</th>
          <th colspan="2" class="border-b border-l border-slate-200 px-2 py-1 font-semibold">Telat &lt;90<br>menit (total)</th>
          <th colspan="2" class="border-b border-l border-slate-200 px-2 py-1 font-semibold">Cuti di luar<br>Cuti Tahunan</th>
          <th colspan="3" class="border-b border-l border-slate-200 px-2 py-1 font-semibold">Perilaku Berakhlak</th>
        </tr>
        <tr class="bg-slate-50 text-[10px] uppercase tracking-wide text-slate-500">
          <?php
          $sub = ['Kali','Rp.','Kali','Rp.','Kali','Rp.','Hari','Rp.','Menit','Rp.','Hari','Rp.'];
          foreach ($sub as $i => $label):
          ?>
            <th class="border-b border-l border-slate-200 px-2 py-1 text-center font-medium
                       <?= $i === 0 ? 'border-l' : '' ?>"><?= $label ?></th>
          <?php endforeach; ?>
          <th class="border-b border-l border-slate-200 px-2 py-1 text-center font-medium">Kriteria</th>
          <th class="border-b border-l border-slate-200 px-2 py-1 text-center font-medium">%</th>
          <th class="border-b border-l border-slate-200 px-2 py-1 text-center font-medium">Rp.</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($baris as $b): ?>
          <?php $ada = $b['tidak_masuk'] + $b['lupa_absen'] + $b['tidak_apel']
                        + $b['hari_ge90'] + $b['menit_kurang90'] + $b['hari_cuti']; ?>
          <tr class="border-b border-slate-100 <?= $ada > 0 ? 'hover:bg-amber-50/40' : 'hover:bg-slate-50' ?>">
            <td class="whitespace-nowrap px-2 py-1.5"><?= e($b['nama']) ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-center tabular-nums <?= $b['tidak_masuk'] ? 'font-semibold text-red-700' : 'text-slate-400' ?>"><?= e($b['tidak_masuk']) ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['tidak_masuk_rupiah'] ? number_format($b['tidak_masuk_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-center tabular-nums <?= $b['lupa_absen'] ? 'font-semibold text-amber-700' : 'text-slate-400' ?>"><?= e($b['lupa_absen']) ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['lupa_absen_rupiah'] ? number_format($b['lupa_absen_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-center tabular-nums <?= $b['tidak_apel'] ? 'font-semibold text-amber-700' : 'text-slate-400' ?>"><?= e($b['tidak_apel']) ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['apel_rupiah'] ? number_format($b['apel_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-center tabular-nums <?= $b['hari_ge90'] ? 'font-semibold text-red-700' : 'text-slate-400' ?>"><?= e($b['hari_ge90']) ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['telat90_rupiah'] ? number_format($b['telat90_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-center tabular-nums <?= $b['menit_kurang90'] ? 'font-semibold text-slate-700' : 'text-slate-400' ?>"><?= e($b['menit_kurang90']) ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['telat_kurang90_rupiah'] ? number_format($b['telat_kurang90_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-center tabular-nums <?= $b['hari_cuti'] ? 'font-semibold text-sky-700' : 'text-slate-400' ?>"><?= e($b['hari_cuti']) ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['cuti_rupiah'] ? number_format($b['cuti_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 px-2 py-1.5 text-slate-500"><?= e($b['berakhlak_kriteria']) ?: '-' ?></td>
            <td class="px-2 py-1.5 text-center tabular-nums text-slate-500"><?= $b['berakhlak_bobot'] ? number_format($b['berakhlak_bobot'], 1, ',', '.') : '-' ?></td>
            <td class="px-2 py-1.5 text-right tabular-nums text-slate-400"><?= $b['berakhlak_rupiah'] ? number_format($b['berakhlak_rupiah'], 0, ',', '.') : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot class="sticky bottom-0 bg-slate-100 text-[12px] font-semibold">
        <tr>
          <td class="px-2 py-2">TOTAL</td>
          <td class="border-l border-slate-200 px-2 py-2 text-center tabular-nums"><?= e($total['tidak_masuk']) ?></td>
          <td class="px-2 py-2 text-right tabular-nums"><?= number_format($b['tidak_masuk_rupiah'] ?? 0, 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 px-2 py-2 text-center tabular-nums"><?= e($total['lupa_absen']) ?></td>
          <td class="px-2 py-2 text-right tabular-nums">-</td>
          <td class="border-l border-slate-200 px-2 py-2 text-center tabular-nums"><?= e($total['tidak_apel']) ?></td>
          <td class="px-2 py-2 text-right tabular-nums">-</td>
          <td class="border-l border-slate-200 px-2 py-2 text-center tabular-nums"><?= e($total['hari_ge90']) ?></td>
          <td class="px-2 py-2 text-right tabular-nums">-</td>
          <td class="border-l border-slate-200 px-2 py-2 text-center tabular-nums"><?= e($total['menit_kurang90']) ?></td>
          <td class="px-2 py-2 text-right tabular-nums">-</td>
          <td class="border-l border-slate-200 px-2 py-2 text-center tabular-nums"><?= e($total['hari_cuti']) ?></td>
          <td class="px-2 py-2 text-right tabular-nums">-</td>
          <td class="border-l border-slate-200 px-2 py-2" colspan="2">Total potongan</td>
          <td class="px-2 py-2 text-right tabular-nums"><?= number_format($total['rupiah'], 0, ',', '.') ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<!-- ============ BOBOT & RUPIAH ============ -->
<form method="post" action="<?= e(url('disiplin')) ?>" class="mt-5">
  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <input type="hidden" name="aksi" value="simpan_bobot">
  <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-slate-900">Bobot &amp; Rupiah</h2>
    <p class="mt-1 text-xs text-slate-500">
      Kolom Rp. di tabel dihitung dari nilai ini. Biarkan 0 bila belum dipakai.
    </p>
    <div class="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2">
      <?php foreach ($setting_def as $kunci => [$def, $ket]): ?>
        <div class="flex items-center gap-2">
          <input type="hidden" name="kunci[]" value="<?= e($kunci) ?>">
          <label class="w-40 shrink-0 text-xs text-slate-600"><?= e($ket) ?></label>
          <input type="text" name="nilai_<?= e($kunci) ?>"
                 value="<?= e($setting[$kunci] ?? '0') ?>"
                 class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
        </div>
      <?php endforeach; ?>
    </div>
    <button type="submit"
            class="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white
                   shadow-sm transition hover:bg-brand-700">Simpan bobot &amp; rupiah</button>
  </div>
</form>

<!-- ============ PERILAKU BERAKHLAK ============ -->
<form method="post" action="<?= e(url('disiplin')) ?>" class="mt-5">
  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <input type="hidden" name="aksi" value="simpan_berakhlak">
  <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-4 py-3">
      <h2 class="text-sm font-semibold text-slate-900">Perilaku Berakhlak</h2>
      <p class="mt-0.5 text-xs text-slate-500">
        Diisi manual per pegawai. Tidak dihitung otomatis dari data absen.
      </p>
    </div>
    <div class="max-h-[50vh] overflow-auto">
      <table class="w-full text-[13px]">
        <thead class="sticky top-0">
          <tr class="bg-slate-100 text-left text-[11px] uppercase tracking-wide text-slate-600">
            <th class="px-3 py-2 font-semibold">Nama</th>
            <th class="px-3 py-2 font-semibold">Kriteria</th>
            <th class="px-3 py-2 font-semibold">Bobot (%)</th>
            <th class="px-3 py-2 font-semibold">Rupiah</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $b): ?>
            <tr class="border-b border-slate-100">
              <td class="whitespace-nowrap px-3 py-1.5">
                <input type="hidden" name="nip[]" value="<?= e($b['nip']) ?>">
                <?= e($b['nama']) ?>
              </td>
              <td class="px-3 py-1.5">
                <input type="text" name="kriteria_<?= e($b['nip']) ?>"
                       value="<?= e($b['berakhlak_kriteria']) ?>"
                       class="w-full max-w-md rounded-lg border border-slate-300 px-2 py-1 text-sm">
              </td>
              <td class="px-3 py-1.5">
                <input type="text" name="bobot_<?= e($b['nip']) ?>"
                       value="<?= e($b['berakhlak_bobot']) ?>"
                       class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
              </td>
              <td class="px-3 py-1.5">
                <input type="text" name="rupiah_<?= e($b['nip']) ?>"
                       value="<?= e($b['berakhlak_rupiah']) ?>"
                       class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-sm tabular-nums">
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="border-t border-slate-200 px-4 py-3">
      <button type="submit"
              class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white
                     shadow-sm transition hover:bg-brand-700">Simpan perilaku berakhlak</button>
    </div>
  </div>
</form>
