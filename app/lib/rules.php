<?php
/**
 * Fungsi hitung murni (tanpa I/O).
 *
 * Semua waktu direpresentasikan sebagai integer DETIK sejak 00:00.
 * Nilai menit dihitung dengan pembagian bulat ke bawah (intdiv), sama
 * persis dengan operasi floor pada versi Python.
 *
 * Porting ini harus menghasilkan angka IDENTIK dengan versi Python;
 * lihat tests/fixtures/reference.json sebagai acuan pembanding.
 */

declare(strict_types=1);

const GRUP_SENIN_KAMIS = 'Senin-Kamis';
const GRUP_JUMAT = 'Jumat';
const GRUP_AKHIR_PEKAN = 'Sabtu-Minggu';

const HARI_AKHIR_PEKAN = ['Sabtu', 'Minggu'];

const SESI_1 = 'SESI I';
const SESI_2 = 'SESI II';

const STATUS_APPROVE = 'Approve';
const STATUS_NOT_APPROVE = 'Not-Approve';

const KODE_APPROVE = 'Approve';

const SYARAT_SELALU = 'selalu';
const SYARAT_ADA_TIMESTAMP = 'ada_timestamp';
const SYARAT_ADA_MASUK = 'ada_masuk';
const SYARAT_ADA_KELUAR = 'ada_keluar';

const SUMBER_TABEL_IJIN = 'tabel_ijin';
const SUMBER_FALLBACK_5B = 'fallback_5b';
const SUMBER_LUPA_ABSEN = 'lupa_absen_tanpa_surat';
const SUMBER_HITUNG = 'hitung_5c';

/** Trim nilai; null menjadi string kosong. */
function bersih($nilai): string
{
    if ($nilai === null) {
        return '';
    }
    return trim((string) $nilai);
}

/** 'HH:MM' atau 'HH:MM:SS' -> detik. null jika kosong/tidak valid. */
function parse_waktu($teks): ?int
{
    $teks = bersih($teks);
    if ($teks === '') {
        return null;
    }
    $bagian = explode(':', $teks);
    if (count($bagian) !== 2 && count($bagian) !== 3) {
        return null;
    }
    foreach ($bagian as $b) {
        if (!preg_match('/^\d+$/', $b)) {
            return null;
        }
    }
    $jam = (int) $bagian[0];
    $menit = (int) $bagian[1];
    $detik = count($bagian) === 3 ? (int) $bagian[2] : 0;
    if ($jam < 0 || $menit < 0 || $menit > 59 || $detik < 0 || $detik > 59) {
        return null;
    }
    return $jam * 3600 + $menit * 60 + $detik;
}

/** Menit integer -> 'HH:MM'. Nilai negatif dijepit ke 0. */
function format_hhmm($menit): string
{
    if ($menit === null || $menit === '') {
        return '';
    }
    $menit = max(0, (int) $menit);
    return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
}

/** Durasi sumber 'HH:MM' -> menit. Null jika format rusak. */
function parse_durasi_sumber($teks): ?int
{
    $teks = bersih($teks);
    if ($teks === '') {
        return 0;
    }
    $bagian = explode(':', $teks);
    if (count($bagian) < 2) {
        return null;
    }
    if (!preg_match('/^\d+$/', $bagian[0]) || !preg_match('/^\d+$/', $bagian[1])) {
        return null;
    }
    return (int) $bagian[0] * 60 + (int) $bagian[1];
}

/** Angka integer di depan (mis. '2 [H1]' -> 2). 0 jika kosong, null jika tanpa angka. */
function parse_angka_sumber($teks): ?int
{
    $teks = bersih($teks);
    if ($teks === '') {
        return 0;
    }
    if (preg_match('/^\s*(-?\d+)/', $teks, $m)) {
        return (int) $m[1];
    }
    return null;
}

/** Senin..Kamis -> 'Senin-Kamis'; Jumat -> 'Jumat'; Sabtu/Minggu -> 'Sabtu-Minggu'. */
function grup_hari(string $hari): string
{
    if (in_array($hari, HARI_AKHIR_PEKAN, true)) {
        return GRUP_AKHIR_PEKAN;
    }
    return $hari === GRUP_JUMAT ? GRUP_JUMAT : GRUP_SENIN_KAMIS;
}

function akhir_pekan(string $hari): bool
{
    return in_array($hari, HARI_AKHIR_PEKAN, true);
}

/** Ambil pola 'HH:MM:SS s/d HH:MM:SS' -> [mulai_detik, selesai_detik]. */
function ekstrak_waktu_workcode($workcode): ?array
{
    $teks = bersih($workcode);
    if (!preg_match('/(\d{1,2}:\d{2}:\d{2})\s*s\/d\s*(\d{1,2}:\d{2}:\d{2})/i', $teks, $m)) {
        return null;
    }
    $mulai = parse_waktu($m[1]);
    $selesai = parse_waktu($m[2]);
    if ($mulai === null || $selesai === null) {
        return null;
    }
    return [$mulai, $selesai];
}

/**
 * Tentukan sesi pegawai dari label workcode.
 * 'SESI I' hanya jika ada label SESI I dan tidak ada label SESI II.
 */
function deteksi_sesi_dari_workcode(array $kumpulanWorkcode): string
{
    $ada1 = false;
    $ada2 = false;
    foreach ($kumpulanWorkcode as $wc) {
        $teks = bersih($wc);
        if (preg_match('/SESI\s+I(?!I)\b/i', $teks)) {
            $ada1 = true;
        }
        if (preg_match('/SESI\s+II\b/i', $teks)) {
            $ada2 = true;
        }
    }
    return ($ada1 && !$ada2) ? SESI_1 : SESI_2;
}

/** Apakah workcode punya label sesi (I atau II). */
function workcode_punya_label_sesi($workcode): bool
{
    $teks = bersih($workcode);
    return (bool) (preg_match('/SESI\s+I(?!I)\b/i', $teks) || preg_match('/SESI\s+II\b/i', $teks));
}

/** Ambil kode ijin di depan teks, mis. 'DLLK-S - Melakukan ...' -> 'DLLK-S'. */
function kode_ijin($teksIjin): string
{
    $teks = bersih($teksIjin);
    if ($teks === '') {
        return '';
    }
    $bagian = explode(' - ', $teks, 2);
    return trim($bagian[0]);
}

/** Cek syarat aturan ijin. */
function syarat_terpenuhi(string $syarat, ?int $masuk, ?int $keluar): bool
{
    switch (bersih($syarat)) {
        case SYARAT_SELALU:
            return true;
        case SYARAT_ADA_TIMESTAMP:
            return $masuk !== null || $keluar !== null;
        case SYARAT_ADA_MASUK:
            return $masuk !== null;
        case SYARAT_ADA_KELUAR:
            return $keluar !== null;
        default:
            throw new InvalidArgumentException("Syarat aturan ijin tidak dikenal: '$syarat'");
    }
}

/**
 * Tentukan durasi untuk baris berijin disetujui.
 * Kembalikan [menit|null, sumber].
 */
function durasi_ijin_dari_tabel(?array $aturanIjin, string $teksIjin, ?int $masuk, ?int $keluar): array
{
    $kode = kode_ijin($teksIjin);
    $data = $aturanIjin[$kode] ?? null;
    if ($data === null) {
        return [null, 'tidak_ada_di_tabel'];
    }
    if (syarat_terpenuhi((string) $data['syarat'], $masuk, $keluar)) {
        return [(int) $data['menit'], SUMBER_TABEL_IJIN];
    }
    return [0, SUMBER_TABEL_IJIN];
}

/**
 * Hitung satu baris absensi. Fungsi murni.
 *
 * @param array{
 *   hari:string, ijin_approve:string, waktu_masuk:string, waktu_keluar:string,
 *   sesi_mulai:?int, sesi_selesai:?int, mulai_override:?int, selesai_override:?int,
 *   istirahat_menit:int, batas_toleransi_menit:int, durasi_ijin_menit:int,
 *   aturan_ijin:?array, ijin:string, lupa_absen_menit:int
 * } $p
 * @return array<string,mixed>
 */
function hitung_baris(array $p): array
{
    $hari = bersih($p['hari']);
    $status = bersih($p['ijin_approve']);
    $disetujui = $status === STATUS_APPROVE;

    $masuk = parse_waktu($p['waktu_masuk']);
    $keluar = parse_waktu($p['waktu_keluar']);

    $sesiMulai = $p['sesi_mulai'];
    $sesiSelesai = $p['sesi_selesai'];
    $mulaiOverride = $p['mulai_override'] ?? null;
    $selesaiOverride = $p['selesai_override'] ?? null;

    $tanpaJadwal = $sesiMulai === null || $sesiSelesai === null;
    $mulai = $mulaiOverride !== null ? $mulaiOverride : $sesiMulai;

    $istirahat = (int) $p['istirahat_menit'];
    $batas = (int) $p['batas_toleransi_menit'];
    $durasiIjin = (int) $p['durasi_ijin_menit'];
    $lupaAbsen = (int) ($p['lupa_absen_menit'] ?? 0);
    $aturanIjin = $p['aturan_ijin'] ?? null;
    $ijin = (string) ($p['ijin'] ?? '');

    $catatan = [];
    if ($tanpaJadwal) {
        $catatan[] = 'tanpa_jadwal';
    }
    if ($mulaiOverride !== null) {
        $catatan[] = 'override_workcode';
    }
    if ($status === STATUS_NOT_APPROVE) {
        $catatan[] = 'not_approve_T4';
    }
    if ($disetujui) {
        $catatan[] = 'ijin_disetujui_T2';
    }
    if (!$tanpaJadwal && $keluar !== null && $mulai !== null && $keluar < $mulai) {
        $catatan[] = 'keluar_sebelum_jam_mulai_T5';
    }
    if ($masuk !== null && $keluar !== null && $keluar < $masuk) {
        $catatan[] = 'keluar_sebelum_masuk';
    }

    // Aturan 1: menit terlambat
    if ($tanpaJadwal || $masuk === null || $mulai === null) {
        $menitTerlambat = 0;
    } else {
        $menitTerlambat = max(0, intdiv($masuk - $mulai, 60));
    }

    // Aturan 3: toleransi ganti
    $toleransi = null;
    if (!$disetujui) {
        if ($menitTerlambat > 0 && $keluar !== null && $sesiSelesai !== null) {
            $lembur = max(0, intdiv($keluar - $sesiSelesai, 60));
            $toleransi = min($menitTerlambat, $lembur, $batas);
        } else {
            $toleransi = 0;
        }
    }

    // Aturan 4
    if ($disetujui) {
        $dihitungTerlambat = null;
    } else {
        $dihitungTerlambat = max(0, $menitTerlambat - ($toleransi ?? 0));
    }

    // Lupa absen tanpa surat
    $lupaAbsenTanpaSurat = (
        !$tanpaJadwal
        && !$disetujui
        && kode_ijin($ijin) === ''
        && !($masuk !== null && $keluar !== null)
    );

    // Aturan 5: durasi dihitung
    if ($tanpaJadwal) {
        $durasi = 0;
        $sumberDurasi = '';
    } elseif ($disetujui) {
        [$menitTabel, $sumberDurasi] = durasi_ijin_dari_tabel($aturanIjin, $ijin, $masuk, $keluar);
        if ($menitTabel !== null) {
            $durasi = $menitTabel;
        } else {
            $durasi = $masuk !== null ? $durasiIjin : 0;
            $sumberDurasi = SUMBER_FALLBACK_5B;
            $catatan[] = 'durasi_ijin_fallback_5b';
        }
    } elseif ($lupaAbsenTanpaSurat) {
        $durasi = $lupaAbsen;
        $sumberDurasi = SUMBER_LUPA_ABSEN;
        $catatan[] = 'lupa_absen_tanpa_surat';
    } elseif ($masuk !== null && $keluar !== null && $mulai !== null) {
        $durasi = max(0, intdiv($keluar - max($masuk, $mulai) - $istirahat * 60, 60));
        $sumberDurasi = SUMBER_HITUNG;
    } else {
        $durasi = 0;
        $sumberDurasi = '';
    }

    // Aturan 6: pulang cepat (T5: hanya bila keluar >= jam mulai)
    $pulangCepat = null;
    if (
        !$disetujui
        && !$tanpaJadwal
        && $masuk !== null
        && $keluar !== null
        && $mulai !== null
        && $sesiSelesai !== null
        && $keluar >= $mulai
        && $keluar < $sesiSelesai
    ) {
        $pulangCepat = intdiv($sesiSelesai - $keluar, 60);
    }

    return [
        'menit_terlambat' => $menitTerlambat,
        'toleransi_ganti' => $toleransi,
        'dihitung_terlambat' => $dihitungTerlambat,
        'durasi_dihitung_menit' => $durasi,
        'durasi_pulang_cepat' => $pulangCepat,
        'sumber_durasi' => $sumberDurasi,
        'mulai_detik' => $mulai,
        'selesai_standar_detik' => $sesiSelesai,
        'selesai_override_detik' => $selesaiOverride,
        'catatan' => implode(';', $catatan),
    ];
}

/** Teks singkat untuk kolom MASUK/KELUAR bila jamnya kosong. */
function teks_keterangan(array $aturanIjin, string $kode): string
{
    if ($kode === '') {
        return '';
    }
    $data = $aturanIjin[$kode] ?? null;
    $ket = $data !== null ? bersih($data['keterangan'] ?? '') : '';
    return $ket !== '' ? $ket : $kode;
}

/**
 * Teks ijin lengkap untuk tampilan: kode di depan dipetakan memakai
 * keterangan aturan ijin (mis. 'KTL - ...' -> 'DL - ...').
 */
function teks_ijin_tampil(array $aturanIjin, $ijin): string
{
    $teks = bersih($ijin);
    if ($teks === '') {
        return '';
    }
    $kode = kode_ijin($teks);
    if ($kode === '') {
        return $teks;
    }
    $ket = teks_keterangan($aturanIjin, $kode);
    if ($ket === $kode) {
        return $teks;
    }
    $bagian = explode(' - ', $teks, 2);
    return isset($bagian[1]) ? $ket . ' - ' . bersih($bagian[1]) : $ket;
}
