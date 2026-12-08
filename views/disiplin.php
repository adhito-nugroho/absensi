<?php
$rupiahKategori = [
    'tidak_masuk' => 0,
    'lupa_absen' => 0,
    'tidak_apel' => 0,
    'telat90' => 0,
    'telat_kurang90' => 0,
    'cuti' => 0,
    'berakhlak' => 0,
];
foreach ($baris as $b) {
    $rupiahKategori['tidak_masuk'] += (int) $b['tidak_masuk_rupiah'];
    $rupiahKategori['lupa_absen'] += (int) $b['lupa_absen_rupiah'];
    $rupiahKategori['tidak_apel'] += (int) $b['apel_rupiah'];
    $rupiahKategori['telat90'] += (int) $b['telat90_rupiah'];
    $rupiahKategori['telat_kurang90'] += (int) $b['telat_kurang90_rupiah'];
    $rupiahKategori['cuti'] += (int) $b['cuti_rupiah'];
    $rupiahKategori['berakhlak'] += (int) $b['berakhlak_rupiah'];
}

$semuaRupiahNol = true;
foreach ($setting_def as $kunci => [$default, $keterangan]) {
    if (str_ends_with($kunci, '_rupiah') && (int) ($setting[$kunci] ?? 0) !== 0) {
        $semuaRupiahNol = false;
        break;
    }
}

$belumDipakai = array_diff(array_keys($upacara_auto), array_keys($upacara));
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Laporan</div>
    <h1 class="page-title">Rekap Disiplin</h1>
    <p class="page-description">
      Rincian pengurangan disiplin kerja per pegawai, mengikuti tujuh kategori borang kantor.
      Nilai rupiah dihitung dari bobot yang Anda isi.
    </p>
  </div>

  <form method="get" action="index.php" class="flex flex-wrap items-end gap-2">
    <input type="hidden" name="r" value="disiplin">
    <div>
      <label for="bulan" class="label">Periode</label>
      <select id="bulan" name="bulan" onchange="this.form.submit()" class="select min-w-[170px]">
        <?php foreach ($bulan_tersedia as $b): ?>
          <option value="<?= e($b) ?>" <?= $b === $bulan ? 'selected' : '' ?>>
            <?= e(label_bulan($b)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <a href="<?= e(url('disiplin_xlsx', ['bulan' => $bulan])) ?>" class="btn btn-success">
      <?= ikon('download', 'h-4 w-4') ?>
      Unduh Excel
    </a>
  </form>
</div>

<div class="mb-5 flex flex-wrap gap-2">
  <a href="#ringkasan" class="chip"><?= ikon('chart', 'h-3.5 w-3.5') ?> Ringkasan</a>
  <a href="#rincian" class="chip"><?= ikon('daftar', 'h-3.5 w-3.5') ?> Rincian pegawai</a>
  <a href="#upacara" class="chip"><?= ikon('kalender', 'h-3.5 w-3.5') ?> Tanggal upacara</a>
  <a href="#bobot" class="chip"><?= ikon('koin', 'h-3.5 w-3.5') ?> Bobot &amp; rupiah</a>
  <a href="#berakhlak" class="chip"><?= ikon('user', 'h-3.5 w-3.5') ?> Perilaku berakhlak</a>
</div>

<div id="ringkasan" class="scroll-mt-24 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) $total['lupa_absen'], 0, ',', '.') ?></div>
        <div class="stat-label">Lupa absen tanpa TTD</div>
      </div>
      <div class="stat-icon stat-icon-amber"><?= ikon('alert', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Kali. Dihitung per jam yang tidak tercatat: masuk = 1, pulang = 1.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) $total['tidak_apel'], 0, ',', '.') ?></div>
        <div class="stat-label">Tidak apel / upacara / senam</div>
      </div>
      <div class="stat-icon stat-icon-rose"><?= ikon('disiplin', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Senin apel, Rabu senam, ditambah tanggal upacara yang diatur.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) $total['hari_ge90'], 0, ',', '.') ?></div>
        <div class="stat-label">Telat &ge; 90 menit</div>
      </div>
      <div class="stat-icon stat-icon-slate"><?= ikon('clock', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Jumlah hari dengan total keterlambatan 90 menit atau lebih.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) $total['menit_kurang90'], 0, ',', '.') ?></div>
        <div class="stat-label">Akumulasi telat &lt; 90 menit</div>
      </div>
      <div class="stat-icon stat-icon-sky"><?= ikon('chart', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Dalam menit, diakumulasi sebulan &mdash; bukan jumlah hari.</div>
  </div>

  <div class="stat-card">
    <div class="stat-top">
      <div>
        <div class="stat-value"><?= number_format((int) $total['hari_cuti'], 0, ',', '.') ?></div>
        <div class="stat-label">Cuti di luar cuti tahunan</div>
      </div>
      <div class="stat-icon stat-icon-violet"><?= ikon('kalender', 'h-5 w-5') ?></div>
    </div>
    <div class="stat-hint">Hari dengan kode CS, CM, atau CT.</div>
  </div>

  <div class="stat-card border-brand-200 bg-gradient-to-br from-brand-600 to-brand-800 text-white">
    <div class="stat-top">
      <div>
        <div class="stat-value text-white">Rp <?= number_format((int) $total['rupiah'], 0, ',', '.') ?></div>
        <div class="stat-label text-brand-100">Total potongan</div>
      </div>
      <div class="stat-icon bg-white/15 text-white"><?= ikon('koin', 'h-5 w-5') ?></div>
    </div>
    <div class="mt-3 border-t border-white/15 pt-2.5 text-[11px] leading-relaxed text-brand-100">
      <?= $semuaRupiahNol
          ? 'Masih 0 karena bobot & rupiah belum diisi.'
          : 'Dijumlahkan dari seluruh kategori dan perilaku berakhlak.' ?>
    </div>
  </div>
</div>

<div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
  <span class="badge badge-slate">Tidak masuk tanpa keterangan: <?= (int) $total['tidak_masuk'] ?></span>
  <span>Hari kosong total dihitung sebagai 2&times; lupa absen, bukan tidak masuk.</span>
</div>

<?php if ($semuaRupiahNol): ?>
  <div class="alert alert-info mt-4">
    <?= ikon('info', 'h-5 w-5 shrink-0') ?>
    <div>
      Semua nilai rupiah masih <b>0</b>, sehingga total potongan belum bermakna.
      <a href="#bobot" class="font-semibold underline underline-offset-2">Isi bobot &amp; rupiah</a>
      di bagian bawah halaman ini.
    </div>
  </div>
<?php endif; ?>

<div id="rincian" class="card mt-5 scroll-mt-24">
  <div class="card-header">
    <div>
      <h2 class="section-title">Rincian pengurangan disiplin kerja</h2>
      <p class="help mt-0.5">
        Baris dengan kode ijin tidak dihitung sebagai pelanggaran apel/upacara/senam.
        Akhir pekan diabaikan.
      </p>
    </div>
    <div class="filter-box">
      <?= ikon('search', 'filter-icon') ?>
      <input type="search" class="input input-search" placeholder="Cari nama atau NIP..."
             data-table-filter="#tabel-disiplin" data-filter-empty="#disiplin-kosong"
             aria-label="Cari pegawai">
    </div>
  </div>

  <div class="table-scroll overflow-auto" data-scroll-x="disiplin">
    <table id="tabel-disiplin" class="data-table table-sticky min-w-[1280px]">
      <thead>
        <tr>
          <th rowspan="2" class="whitespace-nowrap border-b border-slate-200 text-left">Nama</th>
          <th colspan="2" class="border-b border-l border-slate-200 text-center">Tidak masuk<br>tanpa ket.</th>
          <th colspan="2" class="border-b border-l border-slate-200 text-center">Lupa absen<br>tanpa TTD</th>
          <th colspan="2" class="border-b border-l border-slate-200 text-center">Tidak apel /<br>upacara / senam</th>
          <th colspan="2" class="border-b border-l border-slate-200 text-center">Telat &ge; 90<br>menit/hari</th>
          <th colspan="2" class="border-b border-l border-slate-200 text-center">Telat &lt; 90<br>menit (total)</th>
          <th colspan="2" class="border-b border-l border-slate-200 text-center">Cuti di luar<br>cuti tahunan</th>
          <th colspan="3" class="border-b border-l border-slate-200 text-center">Perilaku berakhlak</th>
        </tr>
        <tr>
          <?php foreach (['Kali', 'Rp', 'Kali', 'Rp', 'Kali', 'Rp', 'Hari', 'Rp', 'Menit', 'Rp', 'Hari', 'Rp'] as $label): ?>
            <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px]"><?= $label ?></th>
          <?php endforeach; ?>
          <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px]">Kriteria</th>
          <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px]">%</th>
          <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px]">Rp</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($baris as $b): ?>
          <?php
          $ada = $b['tidak_masuk'] + $b['lupa_absen'] + $b['tidak_apel']
              + $b['hari_ge90'] + $b['menit_kurang90'] + $b['hari_cuti'];
          $punyaBerakhlak = $b['berakhlak_kriteria'] !== '' || (float) $b['berakhlak_bobot'] != 0
              || (int) $b['berakhlak_rupiah'] !== 0;
          $bersih = $ada === 0 && !$punyaBerakhlak;
          ?>
          <tr data-row>
            <td class="whitespace-nowrap">
              <div class="flex items-center gap-2.5">
                <span class="avatar avatar-sm"><?= e(inisial((string) $b['nama'])) ?></span>
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <span class="font-medium text-slate-800"><?= e($b['nama']) ?></span>
                    <?php if ($bersih): ?>
                      <span class="badge badge-green"><?= ikon('check', 'h-3 w-3') ?> bersih</span>
                    <?php endif; ?>
                  </div>
                  <div class="mono text-slate-400"><?= e($b['nip']) ?></div>
                </div>
              </div>
            </td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['tidak_masuk'] ? 'font-semibold text-rose-700' : 'text-slate-400' ?>"><?= (int) $b['tidak_masuk'] ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['tidak_masuk_rupiah'] ? number_format((int) $b['tidak_masuk_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['lupa_absen'] ? 'font-semibold text-amber-700' : 'text-slate-400' ?>"><?= (int) $b['lupa_absen'] ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['lupa_absen_rupiah'] ? number_format((int) $b['lupa_absen_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['tidak_apel'] ? 'font-semibold text-amber-700' : 'text-slate-400' ?>"><?= (int) $b['tidak_apel'] ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['apel_rupiah'] ? number_format((int) $b['apel_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['hari_ge90'] ? 'font-semibold text-rose-700' : 'text-slate-400' ?>"><?= (int) $b['hari_ge90'] ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['telat90_rupiah'] ? number_format((int) $b['telat90_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['menit_kurang90'] ? 'font-semibold text-slate-700' : 'text-slate-400' ?>"><?= (int) $b['menit_kurang90'] ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['telat_kurang90_rupiah'] ? number_format((int) $b['telat_kurang90_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['hari_cuti'] ? 'font-semibold text-sky-700' : 'text-slate-400' ?>"><?= (int) $b['hari_cuti'] ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['cuti_rupiah'] ? number_format((int) $b['cuti_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="max-w-[190px] truncate border-l border-slate-100 text-slate-500"
                title="<?= e($b['berakhlak_kriteria']) ?>"><?= e($b['berakhlak_kriteria']) ?: '-' ?></td>
            <td class="text-center tabular-nums text-slate-500"><?= $b['berakhlak_bobot'] ? number_format((float) $b['berakhlak_bobot'], 1, ',', '.') : '-' ?></td>
            <td class="text-right tabular-nums text-slate-400"><?= $b['berakhlak_rupiah'] ? number_format((int) $b['berakhlak_rupiah'], 0, ',', '.') : '-' ?></td>
          </tr>
        <?php endforeach; ?>
        <tr id="disiplin-kosong" class="hidden">
          <td colspan="16" class="px-4 py-10 text-center text-sm text-slate-400">
            Tidak ada pegawai yang cocok dengan pencarian.
          </td>
        </tr>
      </tbody>
      <tfoot class="sticky bottom-0 z-10">
        <tr>
          <td class="text-xs font-semibold">TOTAL</td>
          <td class="border-l border-slate-200 text-center tabular-nums"><?= (int) $total['tidak_masuk'] ?></td>
          <td class="text-right tabular-nums"><?= number_format($rupiahKategori['tidak_masuk'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums"><?= (int) $total['lupa_absen'] ?></td>
          <td class="text-right tabular-nums"><?= number_format($rupiahKategori['lupa_absen'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums"><?= (int) $total['tidak_apel'] ?></td>
          <td class="text-right tabular-nums"><?= number_format($rupiahKategori['tidak_apel'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums"><?= (int) $total['hari_ge90'] ?></td>
          <td class="text-right tabular-nums"><?= number_format($rupiahKategori['telat90'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums"><?= (int) $total['menit_kurang90'] ?></td>
          <td class="text-right tabular-nums"><?= number_format($rupiahKategori['telat_kurang90'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums"><?= (int) $total['hari_cuti'] ?></td>
          <td class="text-right tabular-nums"><?= number_format($rupiahKategori['cuti'], 0, ',', '.') ?></td>
          <td colspan="2" class="border-l border-slate-200 text-right text-xs">Total potongan</td>
          <td class="text-right tabular-nums"><?= number_format((int) $total['rupiah'], 0, ',', '.') ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <div class="card-footer">
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
      <span><?= count($baris) ?> pegawai dalam rekap disiplin.</span>
      <span><?= e(label_bulan((string) $bulan)) ?> &middot; unduh .xlsx untuk format borang.</span>
    </div>
  </div>
</div>

<details class="card mt-4">
  <summary class="detail-summary px-5 py-4">
    <?= ikon('info', 'h-4 w-4 text-slate-400') ?>
    Cara hitung tujuh kategori
    <span class="ml-auto text-xs font-normal text-slate-400">klik untuk membuka</span>
  </summary>
  <div class="grid gap-3 border-t border-slate-100 px-5 py-4 sm:grid-cols-2">
    <?php foreach ([
        ['Lupa absen per jam', 'Tidak absen masuk = 1 kali, tidak absen pulang = 1 kali. Hari kosong total = 2 kali.'],
        ['Akhir pekan diabaikan', 'Sabtu dan Minggu tidak dihitung pada kategori mana pun.'],
        ['Ijin bukan pelanggaran apel', 'Baris dengan kode ijin tidak dihitung tidak apel/upacara/senam.'],
        ['Telat < 90 menit', 'Menitnya diakumulasi sebulan. Kolom pengali pada Excel berisi jumlah hari.'],
        ['Tidak masuk tanpa keterangan', 'Selalu 0 karena hari kosong total dihitung sebagai 2 kali lupa absen.'],
        ['Perilaku berakhlak', 'Diisi manual per pegawai dan tidak dihitung dari data absen.'],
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

<div id="upacara" class="card mt-5 scroll-mt-24">
  <div class="card-header">
    <div>
      <h2 class="section-title">Tanggal upacara &mdash; <?= e(label_bulan((string) $bulan)) ?></h2>
      <p class="help mt-0.5">
        Upacara tidak tentu tiap bulan. Tanggal di sini dipakai untuk menghitung
        kolom <b>Tidak apel/upacara/senam</b>.
      </p>
    </div>
    <form method="post" action="<?= e(url('disiplin')) ?>">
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
        <b><?= e(implode(', ', array_column($upacara_ganda, 'tgl'))) ?></b>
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
                  <div class="font-medium text-slate-800"><?= e(label_tanggal_singkat((string) $tgl)) ?></div>
                  <div class="text-[10px] text-slate-400"><?= e(substr((string) $tgl, 0, 4)) ?></div>
                </td>
                <td class="text-slate-600"><?= e(nama_hari((string) $tgl)) ?></td>
                <td class="max-w-[320px] truncate text-slate-600" title="<?= e($r['keterangan']) ?>">
                  <?= e($r['keterangan']) ?>
                </td>
                <td>
                  <span class="badge <?= $r['sumber'] === 'auto' ? 'badge-sky' : 'badge-violet' ?>">
                    <?= e($r['sumber']) ?>
                  </span>
                </td>
                <td class="text-right">
                  <form method="post" action="<?= e(url('disiplin')) ?>"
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
          <b><?= e(implode(', ', $belumDipakai)) ?></b>
        </p>
      <?php endif; ?>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
      <h3 class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">Tambah manual</h3>
      <form method="post" action="<?= e(url('disiplin')) ?>" class="mt-3 space-y-3">
        <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
        <input type="hidden" name="aksi" value="upacara_tambah">
        <div>
          <label for="tgl_upacara" class="label">Tanggal</label>
          <select id="tgl_upacara" name="tgl_upacara" required class="select select-sm">
            <?php foreach ($semua_tanggal as $t): ?>
              <option value="<?= e($t) ?>" <?= isset($upacara[$t]) ? 'disabled' : '' ?>>
                <?= e(label_tanggal_singkat($t)) ?> (<?= e(nama_hari($t)) ?>)<?= isset($upacara[$t]) ? ' - sudah ada' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="ket_upacara" class="label">Keterangan</label>
          <input id="ket_upacara" type="text" name="ket_upacara" placeholder="Upacara HUT ..."
                 class="input input-sm">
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

<form method="post" action="<?= e(url('disiplin')) ?>" id="bobot" class="mt-5 scroll-mt-24">
  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <input type="hidden" name="aksi" value="simpan_bobot">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="section-title">Bobot &amp; rupiah</h2>
        <p class="help mt-0.5">
          Kolom Rp pada tabel dihitung dari nilai ini. Biarkan 0 bila belum dipakai.
          Aplikasi tidak mengarang nilai.
        </p>
      </div>
      <span class="badge badge-slate"><?= count($setting_def) ?> parameter</span>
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
              <input id="nilai_<?= e($kunci) ?>" type="text" name="nilai_<?= e($kunci) ?>"
                     value="<?= e($setting[$kunci] ?? $default) ?>"
                     inputmode="<?= $satuan === 'Rp' ? 'numeric' : 'decimal' ?>"
                     class="input input-sm pr-10 tabular-nums">
              <span class="input-suffix"><?= e($satuan) ?></span>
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

<form method="post" action="<?= e(url('disiplin')) ?>" id="berakhlak" class="mt-5 scroll-mt-24">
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
    <div class="max-h-[50vh] overflow-auto">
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
          <?php foreach ($baris as $b): ?>
            <tr>
              <td class="whitespace-nowrap">
                <input type="hidden" name="nip[]" value="<?= e($b['nip']) ?>">
                <div class="flex items-center gap-2">
                  <span class="avatar avatar-sm"><?= e(inisial((string) $b['nama'])) ?></span>
                  <span class="font-medium text-slate-700"><?= e($b['nama']) ?></span>
                </div>
              </td>
              <td>
                <input type="text" name="kriteria_<?= e($b['nip']) ?>"
                       value="<?= e($b['berakhlak_kriteria']) ?>"
                       placeholder="Contoh: apel pagi tepat waktu"
                       class="input input-sm">
              </td>
              <td>
                <input type="text" name="bobot_<?= e($b['nip']) ?>"
                       value="<?= e($b['berakhlak_bobot']) ?>" inputmode="decimal"
                       class="input input-sm tabular-nums">
              </td>
              <td>
                <input type="text" name="rupiah_<?= e($b['nip']) ?>"
                       value="<?= e($b['berakhlak_rupiah']) ?>" inputmode="numeric"
                       class="input input-sm tabular-nums">
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$baris): ?>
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
