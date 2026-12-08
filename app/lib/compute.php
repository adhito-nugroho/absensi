<?php
/**
 * Hitung ulang seluruh baris mentah menjadi absensi_hitung.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

class JadwalHilangException extends RuntimeException
{
}

/**
 * Hitung ulang dan simpan ke absensi_hitung.
 *
 * @param string|null $hanyaBulan format 'YYYY-MM'
 */
function hitung_semua(PDO $pdo, ?string $hanyaBulan = null): array
{
    $konfig = db_baca_konfigurasi_int($pdo);
    $istirahat = $konfig['istirahat_menit'];
    $batas = $konfig['batas_toleransi_menit'];
    $durasiIjin = $konfig['durasi_ijin_menit'];
    $lupaAbsen = $konfig['lupa_absen_tanpa_surat_menit'] ?? 0;

    $jadwal = db_muat_jadwal($pdo);
    $pegawaiSesi = db_muat_pegawai_sesi($pdo);
    $aturanIjin = db_muat_aturan_ijin($pdo);

    $sql = 'SELECT * FROM absensi_mentah';
    $params = [];
    if ($hanyaBulan !== null) {
        $sql .= " WHERE substr(tgl, 1, 7) = ?";
        $params[] = $hanyaBulan;
    }
    $sql .= ' ORDER BY nip, tgl';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $hilang = [];
    $hasil = [];
    while ($baris = $stmt->fetch()) {
        $nip = $baris['nip'];
        $sesi = $pegawaiSesi[$nip] ?? SESI_2;
        $grup = grup_hari($baris['hari']);
        $kunci = "$sesi|$grup";

        if (akhir_pekan($baris['hari'])) {
            $mulaiSesi = null;
            $selesaiSesi = null;
        } elseif (isset($jadwal[$kunci])) {
            $mulaiSesi = $jadwal[$kunci]['mulai'];
            $selesaiSesi = $jadwal[$kunci]['selesai'];
        } else {
            $hilang[$kunci] = true;
            continue;
        }

        $override = ekstrak_waktu_workcode($baris['workcode']);

        $h = hitung_baris([
            'hari' => $baris['hari'],
            'ijin_approve' => $baris['ijin_approve'],
            'waktu_masuk' => $baris['waktu_masuk'],
            'waktu_keluar' => $baris['waktu_keluar'],
            'sesi_mulai' => $mulaiSesi,
            'sesi_selesai' => $selesaiSesi,
            'mulai_override' => $override[0] ?? null,
            'selesai_override' => $override[1] ?? null,
            'istirahat_menit' => $istirahat,
            'batas_toleransi_menit' => $batas,
            'durasi_ijin_menit' => $durasiIjin,
            'aturan_ijin' => $aturanIjin,
            'ijin' => $baris['ijin'],
            'lupa_absen_menit' => $lupaAbsen,
        ]);

        $hasil[] = [
            $nip, $baris['tgl'], $sesi, $grup,
            $h['mulai_detik'], $h['selesai_standar_detik'], $h['selesai_override_detik'],
            $h['menit_terlambat'], $h['toleransi_ganti'], $h['dihitung_terlambat'],
            $h['durasi_dihitung_menit'], $h['durasi_pulang_cepat'],
            $h['sumber_durasi'], $h['catatan'],
        ];
    }

    if ($hilang) {
        $daftar = implode(', ', array_map(
            static fn($k) => str_replace('|', '/', $k),
            array_keys($hilang)
        ));
        throw new JadwalHilangException(
            "Jadwal belum lengkap untuk: $daftar. "
            . 'Lengkapi tabel sesi_jadwal (termasuk Sabtu/Minggu bila perlu).'
        );
    }

    $pdo->beginTransaction();
    try {
        if ($hanyaBulan !== null) {
            $del = $pdo->prepare('DELETE FROM absensi_hitung WHERE substr(tgl, 1, 7) = ?');
            $del->execute([$hanyaBulan]);
        } else {
            $pdo->exec('DELETE FROM absensi_hitung');
        }

        $kolom = implode(', ', HITUNG_KOLOM);
        $tempat = implode(', ', array_fill(0, count(HITUNG_KOLOM), '?'));
        $ins = $pdo->prepare("INSERT INTO absensi_hitung ($kolom) VALUES ($tempat)");
        foreach ($hasil as $row) {
            $ins->execute($row);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['baris_dihitung' => count($hasil)];
}
