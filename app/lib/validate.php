<?php
/**
 * Validasi hasil hitung terhadap kolom sumber.
 *
 * Prinsip: selisih tidak disembunyikan, tetapi dikelompokkan menurut
 * penyebabnya (TODO terbuka / data sumber rusak).
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const TOLERANSI_DURASI_MENIT = 1;
const BATAS_DURASI_WAJAR_MENIT = 24 * 60;

// [kolom_sumber, kolom_hitung, toleransi_selisih_menit]
const KOLOM_DIBANDING = [
    ['menit_terlambat', 'menit_terlambat', 0],
    ['dihitung_terlambat_menit_flexi_working', 'dihitung_terlambat', 0],
    ['toleransi_ganti', 'toleransi_ganti', 0],
    ['durasi_dihitung_jam', 'durasi_dihitung_menit', TOLERANSI_DURASI_MENIT],
    ['durasi_pulang_cepat', 'durasi_pulang_cepat', TOLERANSI_DURASI_MENIT],
];

class LaporanKolom
{
    public int $cocok = 0;
    public int $dalamToleransi = 0;
    public int $tidakCocok = 0;
    public int $takTerbanding = 0;
    public int $selisihTodo = 0;
    public int $selisihDijelaskan = 0;
    /** @var array<int, array> */
    public array $contoh = [];

    public function __construct(public string $kolom)
    {
    }

    public function totalTerbandingkan(): int
    {
        return $this->cocok + $this->dalamToleransi + $this->tidakCocok;
    }

    public function cocokTotal(): int
    {
        return $this->cocok + $this->dalamToleransi;
    }

    public function persen(): float
    {
        $total = $this->totalTerbandingkan();
        return $total === 0 ? 0.0 : 100.0 * $this->cocokTotal() / $total;
    }

    public function selisihDiluarTodo(): int
    {
        return $this->tidakCocok - $this->selisihTodo - $this->selisihDijelaskan;
    }
}

function validasi_penanda_todo(
    string $kolomSumber,
    string $catatan,
    string $sumberDurasi,
    ?int $nilaiSumber
): string {
    if ($kolomSumber === 'durasi_dihitung_jam' || $kolomSumber === 'durasi_pulang_cepat') {
        if ($nilaiSumber !== null && $nilaiSumber > BATAS_DURASI_WAJAR_MENIT) {
            return 'DATA_RUSAK_sumber';
        }
        if ($sumberDurasi === SUMBER_FALLBACK_5B
            || str_contains($catatan, 'durasi_ijin_fallback_5b')) {
            return 'T2_kode_ijin_belum_dijelaskan';
        }
        if (str_contains($catatan, 'keluar_sebelum_jam_mulai_T5')) {
            return 'T5_keluar_sebelum_jam_mulai';
        }
    }
    return '';
}

/** Bandingkan absensi_hitung dengan kolom sumber. */
function validasi(PDO $pdo, ?string $hanyaBulan = null): array
{
    $sql = <<<'SQL'
        SELECT m.nip, m.tgl, m.nama_pegawai, m.hari, m.ijin_approve,
               m.waktu_masuk, m.waktu_keluar,
               m.menit_terlambat, m.toleransi_ganti,
               m.dihitung_terlambat_menit_flexi_working,
               m.durasi_pulang_cepat, m.durasi_dihitung_jam,
               h.menit_terlambat AS h_terlambat,
               h.toleransi_ganti AS h_toleransi,
               h.dihitung_terlambat AS h_dihitung,
               h.durasi_dihitung_menit AS h_durasi,
               h.durasi_pulang_cepat AS h_pulang_cepat,
               h.sumber_durasi AS h_sumber_durasi,
               h.catatan AS h_catatan
        FROM absensi_mentah m
        JOIN absensi_hitung h ON h.nip = m.nip AND h.tgl = m.tgl
    SQL;
    $params = [];
    if ($hanyaBulan !== null) {
        $sql .= ' WHERE substr(m.tgl, 1, 7) = ?';
        $params[] = $hanyaBulan;
    }
    $sql .= ' ORDER BY m.nip, m.tgl';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $laporan = [];
    foreach (KOLOM_DIBANDING as [$sumber, $_hitung, $_tol]) {
        $laporan[$sumber] = new LaporanKolom($sumber);
    }

    $alias = [
        'menit_terlambat' => 'h_terlambat',
        'dihitung_terlambat' => 'h_dihitung',
        'durasi_dihitung_menit' => 'h_durasi',
        'durasi_pulang_cepat' => 'h_pulang_cepat',
        'toleransi_ganti' => 'h_toleransi',
    ];

    $jumlahBaris = 0;
    $catatanCounter = [];

    while ($r = $stmt->fetch()) {
        $jumlahBaris++;
        foreach (explode(';', (string) $r['h_catatan']) as $c) {
            if ($c !== '') {
                $catatanCounter[$c] = ($catatanCounter[$c] ?? 0) + 1;
            }
        }

        $identitas = [
            'nip' => $r['nip'],
            'nama' => $r['nama_pegawai'],
            'tgl' => $r['tgl'],
            'hari' => $r['hari'],
            'masuk' => $r['waktu_masuk'],
            'keluar' => $r['waktu_keluar'],
            'ijin_approve' => $r['ijin_approve'],
        ];

        foreach (KOLOM_DIBANDING as [$sumberKolom, $hitungKolom, $toleransi]) {
            $lap = $laporan[$sumberKolom];
            $teksSumber = bersih($r[$sumberKolom]);
            $nilaiHitung = $r[$alias[$hitungKolom]];

            if ($hitungKolom === 'durasi_dihitung_menit') {
                $sumber = parse_durasi_sumber($teksSumber);
                $sumberTampil = $sumber !== null ? format_hhmm($sumber) : $teksSumber;
                $hitungTampil = format_hhmm($nilaiHitung);
            } elseif ($hitungKolom === 'dihitung_terlambat') {
                $sumber = parse_angka_sumber($teksSumber);
                $sumberTampil = $teksSumber;
                $hitungTampil = $nilaiHitung === null ? '' : (string) $nilaiHitung;
                if ($sumber === null) {
                    $lap->takTerbanding++;
                    continue;
                }
                if ($teksSumber === '') {
                    $sumber = 0;
                }
                if ($nilaiHitung === null) {
                    $lap->takTerbanding++;
                    continue;
                }
            } else {
                $sumber = parse_angka_sumber($teksSumber);
                $sumberTampil = $teksSumber;
                $hitungTampil = $nilaiHitung === null ? '' : (string) $nilaiHitung;
                if ($nilaiHitung === null || $sumber === null) {
                    $lap->takTerbanding++;
                    continue;
                }
            }

            $selisih = abs((int) $nilaiHitung - (int) $sumber);
            $item = array_merge($identitas, [
                'kolom' => $sumberKolom,
                'sumber' => $sumberTampil,
                'hitung' => $hitungTampil,
                'selisih_menit' => $selisih,
                'todo' => '',
                'dalam_toleransi' => false,
            ]);

            if ($selisih === 0) {
                $lap->cocok++;
                continue;
            }

            $tanda = validasi_penanda_todo(
                $sumberKolom,
                (string) $r['h_catatan'],
                (string) $r['h_sumber_durasi'],
                $sumber
            );
            $item['todo'] = $tanda;

            if ($selisih <= $toleransi) {
                $item['dalam_toleransi'] = true;
                $lap->dalamToleransi++;
            } else {
                $lap->tidakCocok++;
                if ($tanda === 'DATA_RUSAK_sumber') {
                    $lap->selisihDijelaskan++;
                } elseif ($tanda !== '') {
                    $lap->selisihTodo++;
                }
            }
            $lap->contoh[] = $item;
        }
    }

    arsort($catatanCounter);

    return [
        'jumlah_baris' => $jumlahBaris,
        'bulan' => $hanyaBulan,
        'kolom' => $laporan,
        'catatan_terkumpul' => $catatanCounter,
    ];
}
