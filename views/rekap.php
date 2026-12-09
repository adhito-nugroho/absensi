<?php
$labelKolom = [
    'NO' => 'No',
    'NIP' => 'NIP',
    'NAMA' => 'Nama',
    'TANGGAL' => 'Tanggal',
    'HARI' => 'Hari',
    'MASUK' => 'Masuk',
    'SIANG' => 'Siang',
    'KELUAR' => 'Keluar',
    'IJIN' => 'Ijin',
    'MENIT TERLAMBAT' => 'Terlambat',
    'TOLERANSI GANTI' => 'Toleransi',
    'DIHITUNG TERLAMBAT MENIT FLEXI' => 'Terlambat flexi',
    'DURASI PULANG CEPAT' => 'Pulang cepat',
    'DURASI DIHITUNG JAM' => 'Durasi',
];
$ketKolom = [
    'MENIT TERLAMBAT' => 'Selisih menit jam masuk terhadap jam mulai sesi.',
    'TOLERANSI GANTI' => 'Menit keterlambatan yang tertutup lembur. Kosong bila baris disetujui (Approve).',
    'DIHITUNG TERLAMBAT MENIT FLEXI' => 'Keterlambatan setelah dikurangi toleransi ganti.',
    'DURASI PULANG CEPAT' => 'Selisih menit pulang sebelum jam selesai sesi.',
    'DURASI DIHITUNG JAM' => 'Total durasi kerja yang dihitung, format jam:menit.',
    'IJIN' => 'Kode/teks ijin dari data sumber.',
];
$rapatKolom = ['NO', 'TANGGAL', 'HARI', 'MASUK', 'SIANG', 'KELUAR'];

$perNip = [];
$tanggalUnik = [];
$total = [
    'MENIT TERLAMBAT' => 0,
    'TOLERANSI GANTI' => 0,
    'DIHITUNG TERLAMBAT MENIT FLEXI' => 0,
    'DURASI PULANG CEPAT' => 0,
];
foreach ($baris as $r) {
    $nip = (string) $r['nip_grup'];
    if (!isset($perNip[$nip])) {
        $perNip[$nip] = ['nama' => (string) $r['NAMA'], 'baris' => 0];
    }
    $perNip[$nip]['baris']++;
    $tanggalUnik[(string) $r['TANGGAL']] = true;
    foreach ($total as $k => $_) {
        $total[$k] += (int) ($r[$k] ?? 0);
    }
}
?>
<div class="page-header">
  <div>
    <div class="page-eyebrow">Laporan</div>
    <h1 class="page-title">Rekap Bulanan</h1>
    <p class="page-description">
      Rincian absensi per pegawai per tanggal dengan urutan baris mengikuti pengaturan di halaman Pegawai &amp; Sesi.
    </p>
  </div>

  <?php if ($bulan_tersedia): ?>
    <form method="get" action="index.php" class="flex flex-wrap items-end gap-2">
      <input type="hidden" name="r" value="rekap">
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
      <?php if ($bulan !== ''): ?>
        <a href="<?= e(url('validasi', ['bulan' => $bulan])) ?>" class="btn btn-secondary">
          <?= ikon('validasi', 'h-4 w-4') ?>
          Cek validasi
        </a>
        <a href="<?= e(url('rekap_xlsx', ['bulan' => $bulan])) ?>" class="btn btn-success">
          <?= ikon('download', 'h-4 w-4') ?>
          Unduh Excel
        </a>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</div>

<?php if ($baris): ?>
  <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <div class="stat-card">
      <div class="stat-top">
        <div>
          <div class="stat-value"><?= number_format(count($perNip), 0, ',', '.') ?></div>
          <div class="stat-label">Pegawai dalam rekap</div>
        </div>
        <div class="stat-icon stat-icon-brand"><?= ikon('pegawai', 'h-5 w-5') ?></div>
      </div>
      <div class="stat-hint">Grup nama mengikuti urutan tampil yang Anda atur.</div>
    </div>
    <div class="stat-card">
      <div class="stat-top">
        <div>
          <div class="stat-value"><?= number_format(count($tanggalUnik), 0, ',', '.') ?></div>
          <div class="stat-label">Hari dalam periode</div>
        </div>
        <div class="stat-icon stat-icon-sky"><?= ikon('kalender', 'h-5 w-5') ?></div>
      </div>
      <div class="stat-hint">Termasuk akhir pekan bila ada barisnya di data sumber.</div>
    </div>
    <div class="stat-card">
      <div class="stat-top">
        <div>
          <div class="stat-value"><?= number_format(count($baris), 0, ',', '.') ?></div>
          <div class="stat-label">Total baris</div>
        </div>
        <div class="stat-icon stat-icon-emerald"><?= ikon('rekap', 'h-5 w-5') ?></div>
      </div>
      <div class="stat-hint">Satu baris = satu pegawai pada satu tanggal.</div>
    </div>
    <div class="stat-card">
      <div class="stat-top">
        <div>
          <div class="stat-value"><?= number_format($total['MENIT TERLAMBAT'], 0, ',', '.') ?></div>
          <div class="stat-label">Total menit terlambat</div>
        </div>
        <div class="stat-icon stat-icon-amber"><?= ikon('clock', 'h-5 w-5') ?></div>
      </div>
      <div class="stat-hint">Sebelum dikurangi toleransi ganti.</div>
    </div>
  </div>

  <div class="card mt-5">
    <div class="card-header">
      <div>
        <h2 class="section-title">Rincian absensi</h2>
        <p class="help mt-0.5">
          Arahkan kursor ke judul kolom untuk melihat penjelasannya.
        </p>
      </div>
      <div class="filter-box">
        <?= ikon('search', 'filter-icon') ?>
        <input type="search" class="input input-search" placeholder="Cari nama, NIP, atau tanggal..."
               data-table-filter="#tabel-rekap" data-filter-empty="#rekap-kosong"
               aria-label="Cari di rekap">
      </div>
    </div>

    <div class="table-scroll overflow-auto" data-scroll-x="rekap">
      <table id="tabel-rekap" class="data-table table-sticky min-w-[1180px]">
        <thead>
          <tr>
            <?php foreach ($kolom as $k): ?>
              <?php
              $tengah = in_array($k, KOLOM_REKAP_TENGAH, true);
              $rapat = in_array($k, $rapatKolom, true);
              ?>
              <th class="<?= $tengah ? 'text-center' : '' ?> <?= $rapat ? 'whitespace-nowrap' : '' ?>"
                  title="<?= e($ketKolom[$k] ?? $k) ?>">
                <?= e($labelKolom[$k] ?? $k) ?>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php $nipSebelum = null; foreach ($baris as $r): ?>
            <?php if ($r['nip_grup'] !== $nipSebelum): $nipSebelum = $r['nip_grup']; ?>
              <tr class="bg-brand-50/70" data-group data-group-id="<?= e($r['nip_grup']) ?>">
                <td colspan="<?= count($kolom) ?>" class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <span class="avatar" title="NIP <?= e($r['NIP']) ?>"><?= e(avatar_nip((string) $r['NIP'], (string) $r['NAMA'])) ?></span>
                    <div class="min-w-0">
                      <div class="truncate text-sm font-semibold text-slate-800"><?= e($r['NAMA']) ?></div>
                      <div class="text-[11px] text-slate-500">
                        NIP <?= e($r['NIP']) ?> &middot;
                        <?= (int) ($perNip[(string) $r['nip_grup']]['baris'] ?? 0) ?> baris
                      </div>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endif; ?>

            <?php
            $akhirPekan = in_array($r['HARI'], ['Sabtu', 'Minggu'], true);
            ?>
            <tr data-row data-group-id="<?= e($r['nip_grup']) ?>"
                class="<?= $akhirPekan ? 'bg-slate-50/70 text-slate-500' : '' ?>">
              <?php foreach ($kolom as $k): ?>
                <?php
                $nilai = $r[$k] ?? '';
                $teks = (string) $nilai;
                $kosong = trim($teks) === '';
                $tengah = in_array($k, KOLOM_REKAP_TENGAH, true);
                $rapat = in_array($k, $rapatKolom, true);
                $kelas = 'border-b border-slate-100 px-3 py-1.5';
                $kelas .= $tengah ? ' text-center tabular-nums' : '';
                $kelas .= $rapat ? ' whitespace-nowrap' : '';
                ?>
                <td class="<?= $kelas ?>">
                  <?php if ($k === 'TANGGAL'): ?>
                    <span class="tabular-nums" title="<?= e($teks) ?>"><?= e(label_tanggal_singkat($teks)) ?></span>
                  <?php elseif ($k === 'HARI'): ?>
                    <span class="<?= $akhirPekan ? 'text-slate-400' : 'text-slate-600' ?>"><?= e($teks) ?></span>
                  <?php elseif (in_array($k, ['MASUK', 'SIANG', 'KELUAR'], true)): ?>
                    <?php if ($kosong): ?>
                      <span class="cell-muted">&mdash;</span>
                    <?php elseif (preg_match('/^\d{1,2}:\d{2}/', $teks)): ?>
                      <span class="tabular-nums"><?= e($teks) ?></span>
                    <?php else: ?>
                      <span class="badge badge-amber" title="<?= e($teks) ?>"><?= e($teks) ?></span>
                    <?php endif; ?>
                  <?php elseif ($k === 'IJIN'): ?>
                    <?php if ($kosong): ?>
                      <span class="cell-muted">&mdash;</span>
                    <?php else: ?>
                      <?php $kode = kode_ijin($teks); ?>
                      <span class="badge badge-slate" title="<?= e($teks) ?>">
                        <?= e($kode !== '' ? $kode : mb_substr($teks, 0, 18)) ?>
                      </span>
                    <?php endif; ?>
                  <?php elseif ($k === 'NIP'): ?>
                    <span class="mono text-slate-500"><?= e($teks) ?></span>
                  <?php elseif ($k === 'NO'): ?>
                    <span class="text-slate-400"><?= e($teks) ?></span>
                  <?php elseif ($kosong): ?>
                    <span class="cell-muted">&mdash;</span>
                  <?php elseif (in_array($k, ['MENIT TERLAMBAT', 'TOLERANSI GANTI', 'DIHITUNG TERLAMBAT MENIT FLEXI', 'DURASI PULANG CEPAT'], true)): ?>
                    <span class="<?= (int) $nilai > 0 ? 'font-semibold text-amber-700' : 'text-slate-500' ?>">
                      <?= e($teks) ?>
                    </span>
                  <?php else: ?>
                    <span class="<?= $k === 'DURASI DIHITUNG JAM' ? 'tabular-nums' : '' ?>"><?= e($teks) ?></span>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
          <tr id="rekap-kosong" class="hidden">
            <td colspan="<?= count($kolom) ?>" class="px-4 py-10 text-center text-sm text-slate-400">
              Tidak ada baris yang cocok dengan pencarian.
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <?php foreach ($kolom as $k): ?>
              <?php
              $tengah = in_array($k, KOLOM_REKAP_TENGAH, true);
              $nilaiTotal = $total[$k] ?? null;
              ?>
              <td class="<?= $tengah ? 'text-center' : '' ?> border-b-0 text-xs font-semibold">
                <?php if ($k === 'NAMA'): ?>
                  TOTAL <span class="font-normal text-slate-400">(<?= count($perNip) ?> pegawai)</span>
                <?php elseif ($nilaiTotal !== null): ?>
                  <?= number_format($nilaiTotal, 0, ',', '.') ?>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        </tfoot>
      </table>
    </div>

    <div class="card-footer">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <span><?= number_format(count($baris), 0, ',', '.') ?> baris untuk <?= e(label_bulan((string) $bulan)) ?>.</span>
        <span>Ekspor Excel mengikuti urutan dan kolom yang sama.</span>
      </div>
    </div>
  </div>

  <details class="card mt-4">
    <summary class="detail-summary px-5 py-4">
      <?= ikon('info', 'h-4 w-4 text-slate-400') ?>
      Arti kolom teknis
      <span class="ml-auto text-xs font-normal text-slate-400">klik untuk membuka</span>
    </summary>
    <div class="grid gap-3 border-t border-slate-100 px-5 py-4 sm:grid-cols-2">
      <?php foreach ($ketKolom as $k => $ket): ?>
        <div class="flex gap-2">
          <span class="rule-dot"></span>
          <div>
            <div class="text-xs font-semibold text-slate-700"><?= e($labelKolom[$k] ?? $k) ?></div>
            <div class="text-[11px] leading-relaxed text-slate-500"><?= e($ket) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </details>
<?php else: ?>
  <div class="card">
    <div class="card-body">
      <div class="empty-state border-0 bg-transparent">
        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400">
          <?= ikon('rekap', 'h-6 w-6') ?>
        </div>
        <div class="text-sm font-semibold text-slate-800">Tidak ada data untuk periode ini</div>
        <p class="max-w-md text-xs leading-relaxed text-slate-500">
          <?= $bulan !== ''
              ? 'Belum ada baris absensi pada ' . e(label_bulan($bulan)) . '.'
              : 'Unggah CSV terlebih dahulu untuk membuat rekap.' ?>
        </p>
        <a href="<?= e(url('beranda')) ?>#unggah" class="btn btn-primary btn-sm mt-1">
          <?= ikon('upload', 'h-3.5 w-3.5') ?> Ke halaman unggah
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>
