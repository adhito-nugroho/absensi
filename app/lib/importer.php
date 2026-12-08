<?php
/**
 * Impor CSV harian (read-only terhadap berkas sumber), idempoten.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const KOLOM_MENTAH = [
    'nip', 'tgl', 'nama_pegawai', 'unit_kerja', 'jenis', 'shift', 'hari',
    'waktu_masuk', 'lokasi_masuk', 'wfo_wfh_masuk', 'waktu_siang',
    'lokasi_siang', 'waktu_keluar', 'lokasi_keluar', 'wfo_wfh_keluar',
    'workcode', 'ijin', 'ijin_approve', 'menit_terlambat', 'toleransi_ganti',
    'dihitung_terlambat_menit_flexi_working', 'durasi_pulang_cepat',
    'durasi_dihitung_jam', 'tidak_apel', 'tidak_senam',
];

const ENCODING_KANDIDAT = ['Windows-1252', 'ISO-8859-1'];

/**
 * Baca CSV dan kembalikan [baris_valid[], hasil_info].
 *
 * Berkas dibuka mode baca saja; encoding latin1/cp1252 (Windows-1252)
 * dengan fallback ISO-8859-1.
 */
function impor_baca_baris(string $path): array
{
    if (!is_file($path)) {
        throw new RuntimeException("Berkas CSV tidak ditemukan: $path");
    }

    $isi = file_get_contents($path);
    if ($isi === false) {
        throw new RuntimeException("Gagal membaca berkas: $path");
    }

    // Konversi ke UTF-8 dari Windows-1252 (superset latin1 untuk byte 0x80-0x9F).
    $utf8 = @mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
    $encoding = 'Windows-1252';
    if ($utf8 === false || mb_check_encoding($utf8, 'UTF-8') === false) {
        $utf8 = mb_convert_encoding($isi, 'UTF-8', 'ISO-8859-1');
        $encoding = 'ISO-8859-1';
    }

    $tmp = fopen('php://temp', 'r+');
    fwrite($tmp, $utf8);
    rewind($tmp);

    $header = fgetcsv($tmp, 0, ';', '"', '\\');
    if ($header === false) {
        fclose($tmp);
        throw new RuntimeException('CSV tidak memiliki header');
    }
    $header = array_map(static fn($h) => bersih($h), $header);

    foreach (['nip', 'tgl'] as $wajib) {
        if (!in_array($wajib, $header, true)) {
            fclose($tmp);
            throw new RuntimeException("Kolom wajib tidak ditemukan: $wajib");
        }
    }
    $idx = array_flip($header);

    $barisValid = [];
    $dibaca = 0;
    $kosong = 0;
    while (($row = fgetcsv($tmp, 0, ';', '"', '\\')) !== false) {
        $dibaca++;
        if (count($row) === 1 && bersih($row[0]) === '') {
            $kosong++;
            continue;
        }
        $baris = [];
        foreach (KOLOM_MENTAH as $kolom) {
            $baris[$kolom] = isset($idx[$kolom]) ? bersih($row[$idx[$kolom]] ?? '') : '';
        }
        if ($baris['nip'] === '' || $baris['tgl'] === '') {
            $kosong++;
            continue;
        }
        $barisValid[] = $baris;
    }
    fclose($tmp);

    return [
        $barisValid,
        [
            'berkas' => basename($path),
            'encoding' => $encoding,
            'sidik_jari' => hash_file('sha256', $path),
            'baris_dibaca' => $dibaca,
            'baris_kosong' => $kosong,
            'baris_valid' => count($barisValid),
        ],
    ];
}

/**
 * Turunkan jadwal awal dari label workcode (nilai terbanyak per sesi/grup).
 * @return array<string, array{sesi:string,grup:string,mulai:string,selesai:string,jumlah:int}>
 */
function impor_turunkan_jadwal(array $barisValid): array
{
    $hitung = [];
    foreach ($barisValid as $b) {
        $waktu = ekstrak_waktu_workcode($b['workcode']);
        if ($waktu === null) {
            continue;
        }
        if (!workcode_punya_label_sesi($b['workcode'])) {
            continue;
        }
        $sesi = deteksi_sesi_dari_workcode([$b['workcode']]);
        $grup = grup_hari($b['hari']);
        $kunci = "$sesi|$grup|{$waktu[0]}|{$waktu[1]}";
        $hitung[$kunci] = ($hitung[$kunci] ?? 0) + 1;
    }
    arsort($hitung);

    $jadwal = [];
    foreach ($hitung as $kunci => $jumlah) {
        [$sesi, $grup, $mulai, $selesai] = explode('|', $kunci);
        $kunciJadwal = "$sesi|$grup";
        if (isset($jadwal[$kunciJadwal])) {
            continue;
        }
        $jadwal[$kunciJadwal] = [
            'sesi' => $sesi,
            'grup' => $grup,
            'mulai' => detik_ke_hhmmss((int) $mulai),
            'selesai' => detik_ke_hhmmss((int) $selesai),
            'jumlah' => $jumlah,
        ];
    }
    return $jadwal;
}

function detik_ke_hhmmss(int $detik): string
{
    $detik = max(0, $detik);
    return sprintf('%02d:%02d:%02d', intdiv($detik, 3600), intdiv($detik % 3600, 60), $detik % 60);
}

/** Kumpulkan identitas pegawai dan sesi hasil turunan label. */
function impor_turunkan_pegawai(array $barisValid): array
{
    $info = [];
    $workcodePerNip = [];

    foreach ($barisValid as $b) {
        $nip = $b['nip'];
        if (!isset($info[$nip])) {
            $info[$nip] = [
                'nip' => $nip,
                'nama' => $b['nama_pegawai'],
                'unit_kerja' => $b['unit_kerja'],
                'jenis' => $b['jenis'],
            ];
        } elseif ($info[$nip]['nama'] === '' && $b['nama_pegawai'] !== '') {
            $info[$nip]['nama'] = $b['nama_pegawai'];
        }
        if ($b['workcode'] !== '') {
            $workcodePerNip[$nip][$b['workcode']] = true;
        }
    }

    foreach ($workcodePerNip as $nip => $kumpulan) {
        $daftar = array_keys($kumpulan);
        $info[$nip]['sesi'] = deteksi_sesi_dari_workcode($daftar);
        $berlabel = false;
        foreach ($daftar as $k) {
            if (workcode_punya_label_sesi($k)) {
                $berlabel = true;
                break;
            }
        }
        $info[$nip]['sumber'] = $berlabel ? 'label_workcode' : 'default';
    }
    foreach ($info as $nip => $data) {
        $info[$nip]['sesi'] = $data['sesi'] ?? SESI_2;
        $info[$nip]['sumber'] = $data['sumber'] ?? 'default';
    }
    return $info;
}

/** Impor idempoten: upsert berdasarkan (nip, tgl). */
function impor_csv(PDO $pdo, string $path): array
{
    [$barisValid, $info] = impor_baca_baris($path);

    db_siapkan($pdo);

    $sebelumnya = [];
    foreach ($pdo->query('SELECT nip, tgl FROM absensi_mentah') as $r) {
        $sebelumnya[$r['nip'] . '|' . $r['tgl']] = true;
    }

    $kolom = array_merge(KOLOM_MENTAH, ['berkas']);
    $tempat = implode(', ', array_fill(0, count($kolom), '?'));
    $perbarui = implode(', ', array_map(static fn($k) => "$k = excluded.$k", KOLOM_MENTAH));
    $sql = 'INSERT INTO absensi_mentah (' . implode(', ', $kolom) . ") VALUES ($tempat) "
        . "ON CONFLICT(nip, tgl) DO UPDATE SET $perbarui, "
        . "berkas = excluded.berkas, diimpor_pada = datetime('now')";
    $stmt = $pdo->prepare($sql);

    $pdo->beginTransaction();
    try {
        foreach ($barisValid as $b) {
            $nilai = [];
            foreach (KOLOM_MENTAH as $k) {
                $nilai[] = $b[$k];
            }
            $nilai[] = $info['berkas'];
            $stmt->execute($nilai);
        }

        $pegawai = impor_turunkan_pegawai($barisValid);
        $stmtPegawai = $pdo->prepare(
            'INSERT INTO pegawai (nip, nama, unit_kerja, jenis) VALUES (?, ?, ?, ?) '
            . 'ON CONFLICT(nip) DO UPDATE SET nama = excluded.nama, '
            . 'unit_kerja = excluded.unit_kerja, jenis = excluded.jenis'
        );
        foreach ($pegawai as $p) {
            $stmtPegawai->execute([$p['nip'], $p['nama'], $p['unit_kerja'], $p['jenis']]);
        }

        $stmtSesi = $pdo->prepare(
            'INSERT INTO pegawai_sesi (nip, sesi, sumber, dikonfirmasi) VALUES (?, ?, ?, 0) '
            . 'ON CONFLICT(nip) DO UPDATE SET sesi = excluded.sesi, sumber = excluded.sumber '
            . 'WHERE pegawai_sesi.dikonfirmasi = 0'
        );
        foreach ($pegawai as $nip => $p) {
            $stmtSesi->execute([$nip, $p['sesi'], $p['sumber']]);
        }

        $jadwal = impor_turunkan_jadwal($barisValid);
        $stmtBanding = $pdo->prepare(
            'INSERT INTO sesi_jadwal_pembanding '
            . '(sesi, grup_hari, jam_mulai, jam_selesai, jumlah_baris) VALUES (?, ?, ?, ?, ?) '
            . 'ON CONFLICT(sesi, grup_hari) DO UPDATE SET '
            . 'jam_mulai = excluded.jam_mulai, jam_selesai = excluded.jam_selesai, '
            . 'jumlah_baris = excluded.jumlah_baris'
        );
        foreach ($jadwal as $j) {
            $stmtBanding->execute([$j['sesi'], $j['grup'], $j['mulai'], $j['selesai'], $j['jumlah']]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $baru = 0;
    foreach ($barisValid as $b) {
        if (!isset($sebelumnya[$b['nip'] . '|' . $b['tgl']])) {
            $baru++;
        }
    }

    $info['baris_baru'] = $baru;
    $info['baris_diperbarui'] = count($barisValid) - $baru;
    $info['pegawai'] = count(impor_turunkan_pegawai($barisValid));
    return $info;
}
