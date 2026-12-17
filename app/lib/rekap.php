<?php
/**
 * Penyusunan baris rekap bulanan (dipakai web dan ekspor Excel).
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const KOLOM_REKAP = [
    'NO', 'NIP', 'NAMA', 'TANGGAL', 'HARI', 'MASUK', 'SIANG', 'KELUAR',
    'IJIN', 'MENIT TERLAMBAT', 'TOLERANSI GANTI',
    'DIHITUNG TERLAMBAT MENIT FLEXI', 'DURASI PULANG CEPAT',
    'DURASI DIHITUNG JAM',
];

/** Kolom yang ditampilkan rata tengah di tampilan web. */
const KOLOM_REKAP_TENGAH = [
    'NO', 'TANGGAL', 'HARI', 'MASUK', 'SIANG', 'KELUAR',
    'MENIT TERLAMBAT', 'TOLERANSI GANTI', 'DIHITUNG TERLAMBAT MENIT FLEXI',
    'DURASI PULANG CEPAT', 'DURASI DIHITUNG JAM',
];

/**
 * Baris rekap per pegawai per tanggal, urut pegawai lalu tanggal.
 * Nomor (NO) dimulai ulang dari 1 untuk setiap pegawai.
 *
 * Kolom MASUK/KELUAR berisi jam bila ada; bila kosong diisi keterangan
 * kode ijin (mis. 'DL' / 'LA(Suket)'). Hari kerja yang salah satu atau
 * kedua jamnya kosong tanpa ijin diisi 'LA'.
 */
function ambil_rekap(PDO $pdo, string $bulan): array
{
    $aturanIjin = db_muat_aturan_ijin($pdo);

    $sql = <<<'SQL'
        SELECT h.nip, COALESCE(p.nama, m.nama_pegawai) AS nama,
               h.tgl, m.hari, m.waktu_masuk, m.waktu_siang, m.waktu_keluar,
               m.ijin, h.menit_terlambat, h.toleransi_ganti, h.dihitung_terlambat,
               h.durasi_pulang_cepat, h.durasi_dihitung_menit
        FROM absensi_hitung h
        JOIN absensi_mentah m ON m.nip = h.nip AND m.tgl = h.tgl
        LEFT JOIN pegawai p ON p.nip = h.nip
        WHERE substr(h.tgl, 1, 7) = ?
        ORDER BY CASE WHEN p.urutan IS NULL OR p.urutan = 0 THEN 1 ELSE 0 END,
                 p.urutan, p.nama, h.tgl
    SQL;
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bulan]);

    $hasil = [];
    $nomor = 0;
    $nipTerakhir = null;
    while ($r = $stmt->fetch()) {
        if ($r['nip'] !== $nipTerakhir) {
            $nomor = 0;
            $nipTerakhir = $r['nip'];
        }
        $nomor++;

        $kode = kode_ijin($r['ijin']);
        $keterangan = teks_keterangan($aturanIjin, $kode);
        $masuk = bersih($r['waktu_masuk']);
        $keluar = bersih($r['waktu_keluar']);
        // Hari kerja yang jam masuk atau keluarnya kosong tanpa ijin -> LA.
        if ($keterangan === '' && ($masuk === '' || $keluar === '')
            && !akhir_pekan(bersih($r['hari']))) {
            $keterangan = 'LA';
        }

        $hasil[] = [
            'NO' => $nomor,
            'NIP' => $r['nip'],
            'NAMA' => $r['nama'],
            'TANGGAL' => $r['tgl'],
            'HARI' => bersih($r['hari']),
            'MASUK' => $masuk !== '' ? $masuk : $keterangan,
            'SIANG' => $r['waktu_siang'],
            'KELUAR' => $keluar !== '' ? $keluar : $keterangan,
            'IJIN' => teks_ijin_tampil($aturanIjin, $r['ijin']),
            'MENIT TERLAMBAT' => $r['menit_terlambat'],
            'TOLERANSI GANTI' => $r['toleransi_ganti'] === null ? '' : $r['toleransi_ganti'],
            'DIHITUNG TERLAMBAT MENIT FLEXI' =>
                $r['dihitung_terlambat'] === null ? '' : $r['dihitung_terlambat'],
            'DURASI PULANG CEPAT' =>
                $r['durasi_pulang_cepat'] === null ? '' : $r['durasi_pulang_cepat'],
            'DURASI DIHITUNG JAM' => format_hhmm($r['durasi_dihitung_menit']),
            'nip_grup' => $r['nip'],
        ];
    }
    return $hasil;
}
