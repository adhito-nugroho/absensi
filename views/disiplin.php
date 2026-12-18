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
$rpClass = $semuaRupiahNol ? 'hidden' : '';
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Laporan</div>
    <h1 class="page-title">Rekap Disiplin</h1>
    <p class="page-description">
      Rincian pengurangan disiplin kerja per pegawai, mengikuti tujuh kategori borang kantor.
    </p>
    <?php if ($info_impor): ?>
      <p class="mt-2.5 inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1 rounded-full bg-white px-3 py-1 text-[11px] text-slate-500 ring-1 ring-slate-200">
        <?= ikon('file', 'h-3.5 w-3.5 shrink-0 text-slate-400') ?>
        <span>Diimpor dari:</span>
        <span class="font-medium text-slate-700"><?= e($info_impor['berkas']) ?></span>
        <span class="text-slate-300">|</span>
        <span><?= e(label_waktu((string) $info_impor['terakhir'])) ?></span>
      </p>
    <?php endif; ?>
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
    <div>
      <label for="jenis_filter" class="label">Jenis kepegawaian</label>
      <select id="jenis_filter" name="jenis" onchange="this.form.submit()" class="select min-w-[130px]">
        <?php foreach ($jenis_opsi as $nilai => $label): ?>
          <option value="<?= e($nilai) ?>" <?= $nilai === $jenis_filter ? 'selected' : '' ?>>
            <?= e($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>
    <a href="<?= e(url('disiplin_xlsx', ['bulan' => $bulan])) ?>" class="btn btn-success">
      <?= ikon('download', 'h-4 w-4') ?>
      Unduh Excel
    </a>
  </form>
</div>

<?php if ($jenis_filter !== ''): ?>
  <p class="mb-4 text-[11px] text-amber-700">
    <b>TODO:</b> filter <b><?= e($jenis_opsi[$jenis_filter] ?? $jenis_filter) ?></b> hanya berlaku
    untuk tampilan tabel; tombol <b>Unduh Excel</b> masih mengekspor semua jenis kepegawaian.
  </p>
<?php endif; ?>

<?php if ($semuaRupiahNol): ?>
  <div class="alert alert-info mb-5">
    <?= ikon('info', 'h-5 w-5 shrink-0') ?>
    <div>
      Semua nilai rupiah masih <b>0</b>, sehingga kolom Rp belum bermakna.
      <a href="<?= e(url('disiplin_setting', ['bulan' => $bulan])) ?>"
         class="font-semibold underline underline-offset-2">Isi bobot &amp; rupiah</a>
      di halaman Bobot &amp; Rupiah.
    </div>
  </div>
<?php endif; ?>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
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
  </div>
</div>

<div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
  <span class="badge badge-slate">Tidak masuk tanpa keterangan: <?= (int) $total['tidak_masuk'] ?></span>

  <details class="group relative">
    <summary class="chip cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden"
             aria-label="Buka penjelasan aturan hari kosong">
      <?= ikon('info', 'h-3.5 w-3.5') ?>
      Aturan aktif
      <span class="badge badge-amber ml-1">menunggu konfirmasi</span>
    </summary>
    <div class="absolute left-0 z-20 mt-1 w-[min(92vw,24rem)] rounded-xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-700 shadow-float">
      <p class="mb-1 font-semibold text-slate-900">Hari kosong = 2&times; lupa absen</p>
      <p>Bila pegawai <b>tidak absen sama sekali</b> (jam masuk <em>dan</em> jam pulang kosong) tanpa kode ijin, dihitung sebagai <b>2 kali</b> lupa absen — bukan "tidak masuk tanpa keterangan". Ini mengikuti aturan kantor bahwa setiap sesi (masuk &amp; pulang) dihitung terpisah.</p>
      <p class="mt-2 text-slate-500">Kolom "Tidak masuk tanpa keterangan" selalu 0 karena hari kosong sudah masuk ke lupa absen.</p>
      <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 font-medium text-amber-800">
        <b>TODO (menunggu konfirmasi):</b> perlu keputusan kantor apakah hitungan tetap
        per sesi (masuk + pulang) atau diubah menjadi per hari. Sampai ada keputusan,
        aturan 2&times; ini <b>tidak diubah</b>.
      </p>
    </div>
  </details>
</div>

<div class="card mt-5">
  <div class="card-header">
    <div>
      <h2 class="section-title">Rincian pengurangan disiplin kerja</h2>
      <p class="help mt-0.5">
        Baris dengan kode ijin tidak dihitung sebagai pelanggaran apel/upacara/senam.
        Akhir pekan diabaikan.
      </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <label class="chip cursor-pointer select-none gap-2" for="toggle-rupiah"
             title="Kolom Rp disembunyikan otomatis bila semua bobot masih 0">
        <input type="checkbox" id="toggle-rupiah" class="h-3.5 w-3.5 accent-brand-600"
               <?= $semuaRupiahNol ? '' : 'checked' ?>>
        Tampilkan Rp
      </label>
      <div class="filter-box">
        <?= ikon('search', 'filter-icon') ?>
        <input type="search" class="input input-search" placeholder="Cari nama atau NIP..."
               data-table-filter="#tabel-disiplin" data-filter-empty="#disiplin-kosong"
               aria-label="Cari pegawai">
      </div>
    </div>
  </div>

  <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 px-5 py-2.5 text-[10px] text-slate-500">
    <span class="font-semibold text-slate-600">Warna nilai:</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-slate-400"></span>0 = tidak ada</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-600"></span>Tidak masuk</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-600"></span>Lupa absen</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-violet-600"></span>Apel/senam</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-orange-600"></span>Telat &ge;90</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-sky-600"></span>Telat &lt;90</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-600"></span>Cuti</span>
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-fuchsia-600"></span>Berakhlak</span>
  </div>

  <div class="table-scroll overflow-auto" data-scroll-x="disiplin">
    <table id="tabel-disiplin" class="data-table table-sticky min-w-[1280px]">
      <thead>
        <tr>
          <th rowspan="2" class="whitespace-nowrap border-b border-slate-200 text-left">Nama</th>
          <th rowspan="2" class="whitespace-nowrap border-b border-l border-slate-200 text-left">Jenis</th>
          <th colspan="<?= $semuaRupiahNol ? 1 : 2 ?>" data-rupiah-grup data-colspan-asli="2" class="border-b border-l border-slate-200 text-center">Tidak masuk<br>tanpa ket.</th>
          <th colspan="<?= $semuaRupiahNol ? 1 : 2 ?>" data-rupiah-grup data-colspan-asli="2" class="border-b border-l border-slate-200 text-center">Lupa absen<br>tanpa TTD</th>
          <th colspan="<?= $semuaRupiahNol ? 1 : 2 ?>" data-rupiah-grup data-colspan-asli="2" class="border-b border-l border-slate-200 text-center">Tidak apel /<br>upacara / senam</th>
          <th colspan="<?= $semuaRupiahNol ? 1 : 2 ?>" data-rupiah-grup data-colspan-asli="2" class="border-b border-l border-slate-200 text-center">Telat &ge; 90<br>menit/hari</th>
          <th colspan="<?= $semuaRupiahNol ? 1 : 2 ?>" data-rupiah-grup data-colspan-asli="2" class="border-b border-l border-slate-200 text-center">Telat &lt; 90<br>menit (total)</th>
          <th colspan="<?= $semuaRupiahNol ? 1 : 2 ?>" data-rupiah-grup data-colspan-asli="2" class="border-b border-l border-slate-200 text-center">Cuti di luar<br>cuti tahunan</th>
          <th colspan="<?= $semuaRupiahNol ? 2 : 3 ?>" data-rupiah-grup data-colspan-asli="3" class="border-b border-l border-slate-200 text-center">Perilaku berakhlak</th>
        </tr>
        <tr>
          <?php foreach (['Kali', 'Rp', 'Kali', 'Rp', 'Kali', 'Rp', 'Hari', 'Rp', 'Menit', 'Rp', 'Hari', 'Rp'] as $label): ?>
            <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px] <?= $label === 'Rp' ? $rpClass : '' ?>"
                <?= $label === 'Rp' ? 'data-kolom-rupiah' : '' ?>><?= $label ?></th>
          <?php endforeach; ?>
          <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px]">Kriteria</th>
          <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px]">%</th>
          <th class="border-b border-l border-slate-200 py-1.5 text-center text-[9px] <?= $rpClass ?>" data-kolom-rupiah>Rp</th>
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
          <tr data-row
              data-nip="<?= e($b['nip']) ?>"
              data-nama="<?= e($b['nama']) ?>"
              class="cursor-pointer hover:bg-brand-50/40"
              tabindex="0" role="button"
              onclick="bukaDrawerDisiplin(this)"
              onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();bukaDrawerDisiplin(this);}"
              title="Klik untuk lihat detail harian <?= e($b['nama']) ?>">
            <td class="whitespace-nowrap">
              <div class="flex items-center gap-2.5">
                <span class="avatar avatar-sm" title="NIP <?= e($b['nip']) ?>"><?= e(avatar_nip((string) $b['nip'], (string) $b['nama'])) ?></span>
                <div class="min-w-0">
                  <div class="flex items-center gap-1.5">
                    <span class="font-medium text-slate-800"><?= e($b['nama']) ?></span>
                    <?php if ($bersih): ?>
                      <a href="<?= e(url('validasi', ['bulan' => $bulan])) ?>"
                         onclick="event.stopPropagation()"
                         onkeydown="event.stopPropagation()"
                         class="badge badge-green hover:bg-emerald-100 hover:underline"
                         title="Buka Validasi Data periode <?= e(label_bulan((string) $bulan)) ?>">
                        <?= ikon('check', 'h-3 w-3') ?> bersih
                      </a>
                    <?php endif; ?>
                  </div>
                  <div class="mono text-slate-400"><?= e($b['nip']) ?></div>
                </div>
              </div>
            </td>
            <td class="border-l border-slate-100 whitespace-nowrap text-xs text-slate-500">
              <?php if ($b['jenis'] !== ''): ?>
                <span class="badge badge-slate"><?= e($b['jenis']) ?></span>
              <?php else: ?>
                <span class="cell-muted">—</span>
              <?php endif; ?>
            </td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['tidak_masuk'] ? 'font-semibold text-rose-700' : 'text-slate-500' ?>"><?= (int) $b['tidak_masuk'] ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['tidak_masuk_rupiah'] ? number_format((int) $b['tidak_masuk_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['lupa_absen'] ? 'font-semibold text-amber-700' : 'text-slate-500' ?>"><?= (int) $b['lupa_absen'] ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['lupa_absen_rupiah'] ? number_format((int) $b['lupa_absen_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['tidak_apel'] ? 'font-semibold text-violet-700' : 'text-slate-500' ?>"><?= (int) $b['tidak_apel'] ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['apel_rupiah'] ? number_format((int) $b['apel_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['hari_ge90'] ? 'font-semibold text-orange-700' : 'text-slate-500' ?>"><?= (int) $b['hari_ge90'] ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['telat90_rupiah'] ? number_format((int) $b['telat90_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['menit_kurang90'] ? 'font-semibold text-sky-700' : 'text-slate-500' ?>"><?= (int) $b['menit_kurang90'] ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['telat_kurang90_rupiah'] ? number_format((int) $b['telat_kurang90_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="border-l border-slate-100 text-center tabular-nums <?= $b['hari_cuti'] ? 'font-semibold text-emerald-700' : 'text-slate-500' ?>"><?= (int) $b['hari_cuti'] ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['cuti_rupiah'] ? number_format((int) $b['cuti_rupiah'], 0, ',', '.') : '-' ?></td>

            <td class="max-w-[190px] truncate border-l border-slate-100 text-slate-500"
                title="<?= e($b['berakhlak_kriteria']) ?>"><?= e($b['berakhlak_kriteria']) ?: '-' ?></td>
            <td class="text-center tabular-nums <?= $b['berakhlak_bobot'] ? 'font-semibold text-fuchsia-700' : 'text-slate-500' ?>"><?= $b['berakhlak_bobot'] ? number_format((float) $b['berakhlak_bobot'], 1, ',', '.') : '-' ?></td>
            <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= $b['berakhlak_rupiah'] ? number_format((int) $b['berakhlak_rupiah'], 0, ',', '.') : '-' ?></td>
          </tr>
        <?php endforeach; ?>
        <tr id="disiplin-kosong" class="hidden">
          <td colspan="<?= $semuaRupiahNol ? 10 : 17 ?>" class="px-4 py-10 text-center text-sm text-slate-400">
            Tidak ada pegawai yang cocok dengan pencarian.
          </td>
        </tr>
      </tbody>
      <tfoot class="sticky bottom-0 z-30">
        <tr>
          <td class="text-xs font-semibold">TOTAL</td>
          <td class="border-l border-slate-200"></td><!-- Jenis: tidak dijumlah -->
          <td class="border-l border-slate-200 text-center tabular-nums <?= $total['tidak_masuk'] ? 'text-rose-700' : 'text-slate-500' ?>"><?= (int) $total['tidak_masuk'] ?></td>
          <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= number_format($rupiahKategori['tidak_masuk'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums <?= $total['lupa_absen'] ? 'text-amber-700' : 'text-slate-500' ?>"><?= (int) $total['lupa_absen'] ?></td>
          <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= number_format($rupiahKategori['lupa_absen'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums <?= $total['tidak_apel'] ? 'text-violet-700' : 'text-slate-500' ?>"><?= (int) $total['tidak_apel'] ?></td>
          <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= number_format($rupiahKategori['tidak_apel'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums <?= $total['hari_ge90'] ? 'text-orange-700' : 'text-slate-500' ?>"><?= (int) $total['hari_ge90'] ?></td>
          <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= number_format($rupiahKategori['telat90'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums <?= $total['menit_kurang90'] ? 'text-sky-700' : 'text-slate-500' ?>"><?= (int) $total['menit_kurang90'] ?></td>
          <td class="text-right tabular-nums text-slate-500 <?= $rpClass ?>" data-kolom-rupiah><?= number_format($rupiahKategori['telat_kurang90'], 0, ',', '.') ?></td>
          <td class="border-l border-slate-200 text-center tabular-nums <?= $total['hari_cuti'] ? 'text-emerald-700' : 'text-slate-500' ?>"><?= (int) $total['hari_cuti'] ?></td>
          <td class="text-right tabular-nums <?= $rpClass ?>" data-kolom-rupiah><?= number_format($rupiahKategori['cuti'], 0, ',', '.') ?></td>
          <td colspan="2" class="border-l border-slate-200 text-right text-xs <?= $rpClass ?>" data-kolom-rupiah>Total potongan</td>
          <td class="text-right tabular-nums <?= $rpClass ?>" data-kolom-rupiah><?= number_format((int) $total['rupiah'], 0, ',', '.') ?></td>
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
        ['Perilaku berakhlak', 'Diisi manual per pegawai di halaman Bobot & Rupiah.'],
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

<div id="drawer-disiplin"
     style="transform: translateX(110%); animation: none;"
     class="fixed inset-y-0 right-0 z-50 hidden w-[95vw] max-w-[1100px] flex-col
            border-l border-slate-200 bg-white shadow-float transition-transform duration-300"
     role="dialog" aria-modal="true" aria-labelledby="drawer-judul" aria-hidden="true">

  <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 px-5">
    <div class="min-w-0 flex-1">
      <div class="text-[10px] font-semibold uppercase tracking-widest text-brand-600">Detail harian</div>
      <div id="drawer-judul" class="truncate text-sm font-semibold text-slate-900">&mdash;</div>
    </div>
    <button type="button" id="drawer-tutup" onclick="tutupDrawerDisiplin()"
            class="btn btn-ghost btn-icon" aria-label="Tutup drawer">
      <?= ikon('tutup', 'h-4 w-4') ?>
    </button>
  </div>

  <div id="drawer-isi" class="flex-1 overflow-y-auto px-5 py-4 text-sm">
    <p class="text-slate-400">Memuat&hellip;</p>
  </div>

  <div class="shrink-0 border-t border-slate-100 px-5 py-3 text-[11px] text-slate-500">
    Data hanya dibaca. Nilai harian dihitung dari data yang sama dengan tabel bulanan.
    <span class="text-slate-400">Perilaku berakhlak bersifat bulanan.</span>
  </div>
</div>
<div id="drawer-overlay"
     class="fixed inset-0 z-40 hidden bg-slate-900/30 backdrop-blur-[2px]"
     onclick="tutupDrawerDisiplin()"></div>

<script>
(function () {
  'use strict';

  var bulan = <?= json_encode($bulan) ?>;
  var baseUrl = <?= json_encode(url('disiplin_detail', ['bulan' => $bulan])) ?>;
  var fokusSebelumnya = null;

  // P2.2: kolom Rp disembunyikan saat semua bobot 0, bisa ditampilkan lewat toggle.
  (function () {
    var tabel = document.getElementById('tabel-disiplin');
    var toggle = document.getElementById('toggle-rupiah');
    if (!tabel || !toggle) {
      return;
    }
    function terapkan() {
      var tampil = toggle.checked;
      tabel.querySelectorAll('[data-kolom-rupiah]').forEach(function (el) {
        el.classList.toggle('hidden', !tampil);
      });
      tabel.querySelectorAll('[data-rupiah-grup]').forEach(function (th) {
        var asli = parseInt(th.getAttribute('data-colspan-asli'), 10) || 1;
        th.colSpan = tampil ? asli : Math.max(1, asli - 1);
      });
      var kosong = document.querySelector('#disiplin-kosong td');
      if (kosong) {
        kosong.colSpan = tampil ? 17 : 10;
      }
      tabel.style.minWidth = tampil ? '1280px' : '960px';
    }
    toggle.addEventListener('change', terapkan);
    terapkan();
  })();

  window.bukaDrawerDisiplin = function (baris) {
    var nip = baris.dataset.nip;
    var nama = baris.dataset.nama;
    fokusSebelumnya = baris;
    document.getElementById('drawer-judul').textContent = nama;
    document.getElementById('drawer-isi').innerHTML = '<p class="text-slate-400">Memuat\u2026</p>';
    tampilkanDrawer(true);

    fetch(baseUrl + '&nip=' + encodeURIComponent(nip))
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) { renderDetail(data); })
      .catch(function () {
        document.getElementById('drawer-isi').innerHTML =
          '<p class="text-rose-600">Gagal memuat detail harian. Coba lagi.</p>';
      });
  };

  window.tutupDrawerDisiplin = function () {
    tampilkanDrawer(false);
  };

  var timerTutup = null;

  function tampilkanDrawer(buka) {
    var d = document.getElementById('drawer-disiplin');
    var o = document.getElementById('drawer-overlay');
    if (timerTutup) {
      clearTimeout(timerTutup);
      timerTutup = null;
    }
    if (buka) {
      o.classList.remove('hidden');
      d.classList.remove('hidden');
      d.classList.add('flex');
      d.style.transform = 'translateX(110%)';
      void d.offsetWidth;
      d.style.transform = 'translateX(0)';
      d.setAttribute('aria-hidden', 'false');
      document.getElementById('drawer-isi').scrollTop = 0;
      setTimeout(function () { document.getElementById('drawer-tutup').focus(); }, 30);
    } else {
      d.style.transform = 'translateX(110%)';
      d.setAttribute('aria-hidden', 'true');
      o.classList.add('hidden');
      timerTutup = setTimeout(function () {
        if (d.getAttribute('aria-hidden') === 'true') {
          d.classList.add('hidden');
          d.classList.remove('flex');
        }
      }, 320);
      if (fokusSebelumnya) {
        fokusSebelumnya.focus();
        fokusSebelumnya = null;
      }
    }
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutupDrawerDisiplin();
  });

  function esc(v) {
    return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function fmt(v) {
    return (v === null || v === '' || v === undefined)
      ? '<span class="text-slate-300">&mdash;</span>' : esc(v);
  }

  function kat(v, satuan, warna) {
    var n = parseInt(v, 10);
    if (isNaN(n) || n === 0) {
      return '<span class="text-slate-500">0</span>';
    }
    var label = satuan
      ? ' <span class="text-[10px] text-slate-500">' + satuan + '</span>' : '';
    return '<span class="font-semibold ' + (warna || 'text-slate-700') + '">' + n + '</span>' + label;
  }

  function statusIjin(v) {
    if (v === 'Approve') {
      return '<span class="badge badge-green">Disetujui</span>';
    }
    if (v === 'Not-Approve') {
      return '<span class="badge badge-red">Tidak disetujui</span>';
    }
    if (v) {
      return '<span class="badge badge-slate">' + esc(v) + '</span>';
    }
    return '<span class="text-slate-300">&mdash;</span>';
  }

  function renderDetail(baris) {
    if (!Array.isArray(baris) || !baris.length) {
      document.getElementById('drawer-isi').innerHTML =
        '<p class="text-slate-400">Tidak ada data untuk periode ini.</p>';
      return;
    }

    var html = '<div class="overflow-x-auto"><table class="w-full border-collapse text-[12px]"'
      + ' style="min-width:900px">'
      + '<thead><tr class="border-b border-slate-200 text-[10px] font-semibold uppercase tracking-wide text-slate-400">'
      + '<th class="pb-2 pr-2 text-left">Tgl</th>'
      + '<th class="pb-2 pr-2 text-left">Hari</th>'
      + '<th class="pb-2 pr-2 text-center">Masuk</th>'
      + '<th class="pb-2 pr-2 text-center">Siang</th>'
      + '<th class="pb-2 pr-2 text-center">Keluar</th>'
      + '<th class="pb-2 pr-2 text-center">Kode ijin</th>'
      + '<th class="pb-2 pr-2 text-center">Status ijin</th>'
      + '<th class="pb-2 pr-2 text-center">Tdk masuk</th>'
      + '<th class="pb-2 pr-2 text-center">Lupa</th>'
      + '<th class="pb-2 pr-2 text-center">Apel/Upacara/Senam</th>'
      + '<th class="pb-2 pr-2 text-center">&ge;90</th>'
      + '<th class="pb-2 pr-2 text-center">&lt;90</th>'
      + '<th class="pb-2 text-center">Cuti</th>'
      + '</tr></thead><tbody>';

    baris.forEach(function (r) {
      var k = r.kategori || {};
      var kelas = r.akhir_pekan ? 'text-slate-400' : '';
      var ijinTeks = r.ijin_tampil || r.ijin;
      var ijin = ijinTeks
        ? '<span class="badge badge-slate" title="' + esc(r.ijin) + '">' + esc(ijinTeks) + '</span>'
        : '<span class="text-slate-300">&mdash;</span>';
      var rincianTelat = 'telat flexi ' + (parseInt(r.terlambat_flexi, 10) || 0)
        + ' mnt + pulang cepat ' + (parseInt(r.durasi_pulang_cepat, 10) || 0) + ' mnt';
      var apelJudul = k.jenis_apel
        ? (k.jenis_apel + ' — ' + r.hari + ' ' + String(r.tgl || '').slice(5)
            + ', masuk ' + (r.masuk ? r.masuk : 'kosong'))
        : '';

      html += '<tr class="border-b border-slate-100 ' + kelas + '">'
        + '<td class="py-1.5 pr-2 whitespace-nowrap tabular-nums">'
        + esc(String(r.tgl || '').slice(5)) + '</td>'
        + '<td class="py-1.5 pr-2 whitespace-nowrap">' + esc(r.hari) + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums">' + fmt(r.masuk) + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums">' + fmt(r.siang) + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums">' + fmt(r.keluar) + '</td>'
        + '<td class="py-1.5 pr-2 text-center">' + ijin + '</td>'
        + '<td class="py-1.5 pr-2 text-center">' + statusIjin(r.ijin_approve) + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums">' + kat(k.tidak_masuk, '', 'text-rose-700') + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums">' + kat(k.lupa_absen, '', 'text-amber-700') + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums">' + kat(k.tidak_apel, '', 'text-violet-700') + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums" title="' + esc(rincianTelat) + '">'
        + kat(k.telat90, '', 'text-orange-700') + '</td>'
        + '<td class="py-1.5 pr-2 text-center tabular-nums" title="' + esc(rincianTelat) + '">'
        + kat(k.telat_kurang90, 'mnt', 'text-sky-700') + '</td>'
        + '<td class="py-1.5 text-center tabular-nums">' + kat(k.cuti, '', 'text-emerald-700') + '</td>'
        + '</tr>';
    });

    html += '</tbody></table></div>'
      + '<div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[10px] text-slate-500">'
      + '<span><b>Lupa</b>: jam tidak tercatat (kosong total = 2)</span>'
      + '<span><b>Apel</b>: Senin / Rabu / tanggal upacara</span>'
      + '<span><b>&ge;90</b>: hari dengan total &ge; 90 menit</span>'
      + '<span><b>&lt;90</b>: akumulasi menit</span>'
      + '<span><b>Cuti</b>: kode CS / CM / CT</span>'
      + '</div>';

    document.getElementById('drawer-isi').innerHTML = html;
  }
})();
</script>
