<?php
/**
 * Rekap disiplin per pegawai.
 *
 * Tujuh kategori pengurangan mengikuti borang kantor:
 *  1. Tidak masuk tanpa keterangan
 *  2. Lupa absen tanpa pernyataan TTD atasan
 *  3. Tidak apel / upacara / senam
 *  4. Keterlambatan >= 90 menit per hari
 *  5. Akumulasi menit keterlambatan < 90 menit per hari
 *  6. Cuti di luar cuti tahunan
 *  7. Perilaku berakhlak
 *
 * Aturan yang sudah dikonfirmasi pengguna:
 *  - Apel setiap Senin; terlambat/tidak hadir pada Senin = tidak apel.
 *  - Senam setiap Rabu; idem.
 *  - Upacara pada tanggal yang diatur sendiri (tidak tentu tiap bulan).
 *  - Baris berijin DL, LA (lupa absen dengan keterangan), atau cuti dianggap
 *    tetap ikut apel/senam; lihat bebas_apel().
 *  - Lupa absen: hari kerja, tanpa kode ijin, absen tidak lengkap.
 *  - Cuti di luar cuti tahunan: CS, CM, CT.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const KODE_CUTI = ['CS', 'CM', 'CT'];

/**
 * Baris dianggap tetap ikut apel/senam (tidak dihitung pelanggaran) bila:
 *  - berijin DL (DLLK, DLLK-S, DLDK-S, DLDK-P), dengan atau tanpa approve;
 *  - berijin LA (lupa absen dengan surat keterangan);
 *  - cuti (CS/CM/CT), termasuk yang berstatus Not-Approve seperti CM;
 *  - kode ijin lain yang disetujui.
 */
function bebas_apel(string $kode, string $approve): bool
{
    if ($kode === '') {
        return false;
    }
    if (str_starts_with($kode, 'DL') || $kode === 'LA' || in_array($kode, KODE_CUTI, true)) {
        return true;
    }
    return $approve === STATUS_APPROVE;
}

/** Nama hari Indonesia dari tanggal ISO. */
function nama_hari(string $tgl): string
{
    $daftar = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];
    $n = (int) date('N', strtotime($tgl));
    return $daftar[$n] ?? '';
}

/** Semua tanggal dalam bulan (YYYY-MM). */
function tanggal_dalam_bulan(string $bulan): array
{
    $awal = $bulan . '-01';
    $jumlah = (int) date('t', strtotime($awal));
    $hasil = [];
    for ($i = 1; $i <= $jumlah; $i++) {
        $hasil[] = sprintf('%s-%02d', $bulan, $i);
    }
    return $hasil;
}

/** Deteksi tanggal upacara dari workcode data mentah. */
function upacara_deteksi_otomatis(PDO $pdo, string $bulan): array
{
    $sql = "SELECT tgl, workcode, COUNT(*) AS n FROM absensi_mentah
            WHERE substr(tgl, 1, 7) = ? AND workcode LIKE '%pacara%'
            GROUP BY tgl, workcode
            ORDER BY tgl, n DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bulan]);

    // Satu tanggal bisa punya beberapa label workcode. Ambil yang terbanyak
    // (penyebutan mayoritas), bukan yang terakhir terbaca.
    $hasil = [];
    foreach ($stmt as $r) {
        $tgl = $r['tgl'];
        if (isset($hasil[$tgl])) {
            continue; // sudah diisi oleh label dengan jumlah terbanyak
        }
        $hasil[$tgl] = trim(preg_replace('/\s+/', ' ', $r['workcode']));
    }
    return $hasil;
}

function upacara_muat(PDO $pdo, string $bulan): array
{
    $stmt = $pdo->prepare(
        'SELECT tgl, keterangan, sumber FROM upacara_tanggal '
        . 'WHERE substr(tgl, 1, 7) = ? ORDER BY tgl'
    );
    $stmt->execute([$bulan]);
    $hasil = [];
    foreach ($stmt as $r) {
        $hasil[$r['tgl']] = $r;
    }
    return $hasil;
}

function upacara_set(PDO $pdo, string $tgl, string $keterangan, string $sumber = 'manual'): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO upacara_tanggal (tgl, keterangan, sumber) VALUES (?, ?, ?) '
        . 'ON CONFLICT(tgl) DO UPDATE SET keterangan = excluded.keterangan, '
        . 'sumber = excluded.sumber'
    );
    $stmt->execute([$tgl, $keterangan, $sumber]);
}

function upacara_hapus(PDO $pdo, string $tgl): void
{
    $pdo->prepare('DELETE FROM upacara_tanggal WHERE tgl = ?')->execute([$tgl]);
}

/** Isi tanggal upacara otomatis dari workcode menjadi entri 'auto' (tanpa menimpa manual). */
function upacara_isi_otomatis(PDO $pdo, string $bulan): int
{
    $deteksi = upacara_deteksi_otomatis($pdo, $bulan);
    $ada = upacara_muat($pdo, $bulan);

    // Entri 'auto' lama boleh diperbarui bila deteksi berubah (mis. label
    // mayoritas berubah); entri 'manual' tidak pernah disentuh.
    $upd = $pdo->prepare(
        "UPDATE upacara_tanggal SET keterangan = ? WHERE tgl = ? AND sumber = 'auto'"
    );
    $baru = 0;
    foreach ($deteksi as $tgl => $teks) {
        if (isset($ada[$tgl])) {
            if (($ada[$tgl]['sumber'] ?? '') === 'auto'
                && $ada[$tgl]['keterangan'] !== $teks) {
                $upd->execute([$teks, $tgl]);
            }
            continue;
        }
        upacara_set($pdo, $tgl, $teks, 'auto');
        $baru++;
    }
    return $baru;
}

/**
 * Tanggal yang punya lebih dari satu label upacara di workcode.
 * Dipakai untuk memberi peringatan agar pengguna memeriksa manual.
 */
function upacara_label_ganda(PDO $pdo, string $bulan): array
{
    $sql = "SELECT tgl, COUNT(DISTINCT workcode) AS n FROM absensi_mentah
            WHERE substr(tgl, 1, 7) = ? AND workcode LIKE '%pacara%'
            GROUP BY tgl HAVING n > 1 ORDER BY tgl";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bulan]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function disiplin_setting_muat(PDO $pdo): array
{
    $hasil = [];
    foreach ($pdo->query('SELECT kunci, nilai FROM disiplin_setting') as $r) {
        $hasil[$r['kunci']] = $r['nilai'];
    }
    return $hasil;
}

function disiplin_setting_awal(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO disiplin_setting (kunci, nilai, keterangan) VALUES (?, ?, ?)'
    );
    foreach (DISIPLIN_SETTING_AWAL as $kunci => [$nilai, $ket]) {
        $stmt->execute([$kunci, $nilai, $ket]);
    }
}

function disiplin_setting_set(PDO $pdo, string $kunci, $nilai): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO disiplin_setting (kunci, nilai) VALUES (?, ?) '
        . 'ON CONFLICT(kunci) DO UPDATE SET nilai = excluded.nilai'
    );
    $stmt->execute([$kunci, (string) $nilai]);
}

/**
 * Hitung rekap disiplin satu bulan untuk semua pegawai.
 *
 * @return array<int, array<string, mixed>>
 */
function disiplin_hitung(PDO $pdo, string $bulan): array
{
    $setting = disiplin_setting_muat($pdo);
    $upacara = array_keys(upacara_muat($pdo, $bulan));

    $sql = "SELECT h.nip, COALESCE(p.nama, m.nama_pegawai) AS nama,
                   m.tgl, m.hari, m.waktu_masuk, m.waktu_keluar, m.ijin, m.ijin_approve,
                   h.menit_terlambat, h.dihitung_terlambat, h.durasi_pulang_cepat,
                   COALESCE(p.urutan, 0) AS urutan
            FROM absensi_hitung h
            JOIN absensi_mentah m ON m.nip = h.nip AND m.tgl = h.tgl
            LEFT JOIN pegawai p ON p.nip = h.nip
            WHERE substr(m.tgl, 1, 7) = ?
            ORDER BY CASE WHEN p.urutan IS NULL OR p.urutan = 0 THEN 1 ELSE 0 END,
                     p.urutan, p.nama, m.tgl";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bulan]);

    $per = [];
    $berakhlak = [];
    foreach ($pdo->query(
        'SELECT nip, kriteria, bobot_persen, rupiah FROM disiplin_berakhlak WHERE bulan = '
        . $pdo->quote($bulan)
    ) as $r) {
        $berakhlak[$r['nip']] = $r;
    }

    while ($r = $stmt->fetch()) {
        $nip = $r['nip'];
        if (!isset($per[$nip])) {
            $per[$nip] = [
                'nip' => $nip,
                'nama' => $r['nama'],
                'urutan' => (int) $r['urutan'],
                'tidak_masuk' => 0,
                'lupa_absen' => 0,
                'tidak_apel' => 0,
                'hari_ge90' => 0,
                'menit_kurang90' => 0,
                'hari_kurang90' => 0,
                'hari_cuti' => 0,
                'rincian_apel' => [],
                'rincian_telat' => [],
                'rincian_cuti' => [],
            ];
        }
        $k = &$per[$nip];

        $hari = bersih($r['hari']);
        if (akhir_pekan($hari)) {
            unset($k);
            continue;
        }

        $masuk = bersih($r['waktu_masuk']);
        $keluar = bersih($r['waktu_keluar']);
        $kode = kode_ijin($r['ijin']);
        $adaIjin = $kode !== '' && $r['ijin_approve'] === 'Approve';
        $bebasApel = bebas_apel($kode, (string) $r['ijin_approve']);
        $telat = (int) $r['menit_terlambat'];
        // Kategori keterlambatan memakai dasar DIHITUNG TERLAMBAT MENIT FLEXI
        // (sudah memperhitungkan toleransi ganti).
        $telatFlexi = max(0, (int) ($r['dihitung_terlambat'] ?? 0));
        $pulangCepat = $r['durasi_pulang_cepat'] === null ? 0 : (int) $r['durasi_pulang_cepat'];

        // 1 & 2: tanpa keterangan / lupa absen
        //
        // Lupa absen dihitung PER JAM yang tidak tercatat, bukan per hari.
        // Kosong total (tidak absen masuk DAN tidak absen pulang) = 2 kali,
        // karena dianggap lupa absen masuk + lupa absen pulang.
        if ($kode === '') {
            $hilang = ($masuk === '' ? 1 : 0) + ($keluar === '' ? 1 : 0);
            if ($hilang > 0) {
                $k['lupa_absen'] += $hilang;
                $k['rincian_lupa'][] = [
                    'tgl' => $r['tgl'],
                    'kali' => $hilang,
                    'masuk' => $masuk === '' ? 'kosong' : $masuk,
                    'keluar' => $keluar === '' ? 'kosong' : $keluar,
                ];
            }
        }

        // 3: apel (Senin) / senam (Rabu) / upacara (tanggal khusus)
        $ikutUpacara = in_array($r['tgl'], $upacara, true);
        $ikutApel = $hari === 'Senin';
        $ikutSenam = $hari === 'Rabu';

        if ($ikutUpacara || $ikutApel || $ikutSenam) {
            // Satu hari dihitung sekali, upacara diprioritaskan.
            $label = $ikutUpacara ? 'Upacara' : ($ikutApel ? 'Apel' : 'Senam');
            $melanggar = !$bebasApel && ($telat > 0 || $masuk === '');
            if ($melanggar) {
                $k['tidak_apel']++;
                $k['rincian_apel'][] = ['tgl' => $r['tgl'], 'jenis' => $label,
                    'telat' => $telat, 'masuk' => $masuk];
            }
        }

        // 4 & 5: keterlambatan + pulang mendahului
        if (!$adaIjin) {
            $total = $telatFlexi + $pulangCepat;
            if ($total > 0 && $total >= 90) {
                $k['hari_ge90']++;
                $k['rincian_telat'][] = ['tgl' => $r['tgl'], 'total' => $total,
                    'telat' => $telat, 'pulang_cepat' => $pulangCepat];
            } elseif ($total > 0) {
                $k['hari_kurang90']++;
                $k['menit_kurang90'] += $total;
            }
        }

        // 6: cuti di luar cuti tahunan
        if (in_array($kode, KODE_CUTI, true)) {
            $k['hari_cuti']++;
            $k['rincian_cuti'][] = ['tgl' => $r['tgl'], 'kode' => $kode];
        }

        unset($k);
    }

    // Susun output dengan bobot & rupiah
    $hasil = [];
    foreach ($per as $nip => $k) {
        $bk = $berakhlak[$nip] ?? null;
        $hasil[] = array_merge($k, [
            'tidak_masuk_bobot' => (float) ($setting['tidak_masuk_bobot'] ?? 0),
            'tidak_masuk_rupiah' => $k['tidak_masuk'] * (int) ($setting['tidak_masuk_rupiah'] ?? 0),
            'lupa_absen_bobot' => (float) ($setting['lupa_absen_bobot'] ?? 0),
            'lupa_absen_rupiah' => $k['lupa_absen'] * (int) ($setting['lupa_absen_rupiah'] ?? 0),
            'apel_bobot' => (float) ($setting['apel_bobot'] ?? 0),
            'apel_rupiah' => $k['tidak_apel'] * (int) ($setting['apel_rupiah'] ?? 0),
            'telat90_bobot' => (float) ($setting['telat90_bobot'] ?? 0),
            'telat90_rupiah' => $k['hari_ge90'] * (int) ($setting['telat90_rupiah'] ?? 0),
            'telat_kurang90_bobot' => (float) ($setting['telat_kurang90_bobot'] ?? 0),
            'telat_kurang90_rupiah' => $k['menit_kurang90'] * (int) ($setting['telat_kurang90_rupiah'] ?? 0),
            'cuti_bobot' => (float) ($setting['cuti_bobot'] ?? 0),
            'cuti_rupiah' => $k['hari_cuti'] * (int) ($setting['cuti_rupiah'] ?? 0),
            'berakhlak_kriteria' => $bk['kriteria'] ?? '',
            'berakhlak_bobot' => (float) ($bk['bobot_persen'] ?? $setting['berakhlak_bobot'] ?? 0),
            'berakhlak_rupiah' => (int) ($bk['rupiah'] ?? 0),
        ]);
    }

    usort($hasil, static function ($a, $b) {
        // Pertahankan urutan tampil pegawai (bukan alfabetis).
        return ($a['urutan'] ?? 0) <=> ($b['urutan'] ?? 0);
    });
    return $hasil;
}

function disiplin_simpan_berakhlak(
    PDO $pdo, string $nip, string $bulan, string $kriteria, float $bobot, int $rupiah
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO disiplin_berakhlak (nip, bulan, kriteria, bobot_persen, rupiah) '
        . 'VALUES (?, ?, ?, ?, ?) '
        . 'ON CONFLICT(nip, bulan) DO UPDATE SET kriteria = excluded.kriteria, '
        . 'bobot_persen = excluded.bobot_persen, rupiah = excluded.rupiah'
    );
    $stmt->execute([$nip, $bulan, $kriteria, $bobot, $rupiah]);
}

/**
 * Nilai kategori untuk SATU baris harian.
 *
 * Fungsi ini adalah cermin baca-saja dari aturan di disiplin_hitung(); dipakai
 * drawer detail agar angka per hari bisa dibandingkan dengan angka bulanan.
 * Tidak mengubah data dan tidak dipakai oleh perhitungan bulanan.
 *
 * @return array<string, int|string>
 */
function disiplin_kategori_harian(array $r, array $upacara): array
{
    $k = [
        'tidak_masuk' => 0,
        'lupa_absen' => 0,
        'tidak_apel' => 0,
        'jenis_apel' => '',
        'telat90' => 0,
        'telat_kurang90' => 0,
        'cuti' => 0,
    ];

    $hari = bersih($r['hari'] ?? '');
    if (akhir_pekan($hari)) {
        return $k;
    }

    $masuk = bersih($r['masuk'] ?? '');
    $keluar = bersih($r['keluar'] ?? '');
    $kode = kode_ijin($r['ijin'] ?? '');
    $adaIjin = $kode !== '' && ($r['ijin_approve'] ?? '') === 'Approve';
    $bebasApel = bebas_apel($kode, (string) ($r['ijin_approve'] ?? ''));
    $telat = (int) ($r['menit_terlambat'] ?? 0);
    if (array_key_exists('terlambat_flexi', $r)) {
        $telatFlexi = max(0, (int) ($r['terlambat_flexi'] ?? 0));
    } elseif (array_key_exists('dihitung_terlambat', $r)) {
        $telatFlexi = max(0, (int) ($r['dihitung_terlambat'] ?? 0));
    } else {
        $telatFlexi = $telat;
    }
    $pulangCepat = ($r['durasi_pulang_cepat'] ?? null) === null
        ? 0 : (int) $r['durasi_pulang_cepat'];

    // 1 & 2: tidak masuk / lupa absen (per jam yang tidak tercatat).
    if ($kode === '') {
        $k['lupa_absen'] = ($masuk === '' ? 1 : 0) + ($keluar === '' ? 1 : 0);
    }

    // 3: apel (Senin) / senam (Rabu) / upacara (tanggal yang diatur).
    $ikutUpacara = in_array($r['tgl'] ?? '', $upacara, true);
    $ikutApel = $hari === 'Senin';
    $ikutSenam = $hari === 'Rabu';
    if ($ikutUpacara || $ikutApel || $ikutSenam) {
        $melanggar = !$bebasApel && ($telat > 0 || $masuk === '');
        if ($melanggar) {
            $k['tidak_apel'] = 1;
            $k['jenis_apel'] = $ikutUpacara ? 'Upacara' : ($ikutApel ? 'Apel' : 'Senam');
        }
    }

    // 4 & 5: keterlambatan + pulang mendahului (dasar: DIHITUNG TERLAMBAT MENIT FLEXI).
    if (!$adaIjin) {
        $total = $telatFlexi + $pulangCepat;
        if ($total > 0 && $total >= 90) {
            $k['telat90'] = 1;
        } elseif ($total > 0) {
            $k['telat_kurang90'] = $total;
        }
    }

    // 6: cuti di luar cuti tahunan.
    if (in_array($kode, KODE_CUTI, true)) {
        $k['cuti'] = 1;
    }

    return $k;
}

/**
 * Ambil data harian satu pegawai untuk drawer detail (read-only).
 * Tidak memengaruhi perhitungan apa pun.
 *
 * @return array<int, array<string, mixed>>
 */
function disiplin_detail_harian(PDO $pdo, string $nip, string $bulan): array
{
    $upacara = array_keys(upacara_muat($pdo, $bulan));
    $aturanIjin = db_muat_aturan_ijin($pdo);
    $sql = "SELECT
                m.tgl, m.hari,
                m.waktu_masuk  AS masuk,
                m.waktu_siang  AS siang,
                m.waktu_keluar AS keluar,
                m.ijin, m.ijin_approve,
                h.menit_terlambat,
                h.toleransi_ganti,
                h.dihitung_terlambat AS terlambat_flexi,
                h.durasi_pulang_cepat,
                h.durasi_dihitung_menit
            FROM absensi_mentah m
            JOIN absensi_hitung h ON h.nip = m.nip AND h.tgl = m.tgl
            WHERE m.nip = ? AND substr(m.tgl, 1, 7) = ?
            ORDER BY m.tgl";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nip, $bulan]);

    $hasil = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $r['kategori'] = disiplin_kategori_harian($r, $upacara);
        $r['akhir_pekan'] = akhir_pekan(bersih($r['hari']));
        $r['ijin_tampil'] = teks_ijin_tampil($aturanIjin, $r['ijin']);
        $hasil[] = $r;
    }
    return $hasil;
}

/** Ringkasan total satu bulan (untuk baris TOTAL). */
function disiplin_total(array $baris): array
{
    $t = [
        'tidak_masuk' => 0, 'lupa_absen' => 0, 'tidak_apel' => 0,
        'hari_ge90' => 0, 'menit_kurang90' => 0, 'hari_cuti' => 0,
        'rupiah' => 0,
    ];
    foreach ($baris as $b) {
        $t['tidak_masuk'] += $b['tidak_masuk'];
        $t['lupa_absen'] += $b['lupa_absen'];
        $t['tidak_apel'] += $b['tidak_apel'];
        $t['hari_ge90'] += $b['hari_ge90'];
        $t['menit_kurang90'] += $b['menit_kurang90'];
        $t['hari_cuti'] += $b['hari_cuti'];
        $t['rupiah'] += $b['tidak_masuk_rupiah'] + $b['lupa_absen_rupiah']
            + $b['apel_rupiah'] + $b['telat90_rupiah']
            + $b['telat_kurang90_rupiah'] + $b['cuti_rupiah']
            + $b['berakhlak_rupiah'];
    }
    return $t;
}
