<?php
/**
 * Ekspor rekap disiplin ke .xlsx.
 *
 * Layout mengikuti borang kantor: dua baris header berkelompok
 * (nama kategori digabung), lalu satu baris per pegawai.
 */

declare(strict_types=1);

require_once __DIR__ . '/disiplin.php';
require_once __DIR__ . '/excel.php';

/**
 * Definisi kolom: [judul_grup, sub_judul, kunci_nilai, tipe]
 * tipe: 'teks' | 'angka' | 'rupiah'
 * judul_grup '' berarti kolom berdiri sendiri (digabung 2 baris).
 */
function disiplin_kolom_def(): array
{
    return [
        ['NAMA', '', 'nama', 'teks'],

        ['Tidak Masuk Tanpa Keterangan', 'Kali', 'tidak_masuk', 'angka'],
        ['Tidak Masuk Tanpa Keterangan', 'Bobot (%)', 'tidak_masuk_bobot', 'angka'],
        ['Tidak Masuk Tanpa Keterangan', 'Rp.', 'tidak_masuk_rupiah', 'rupiah'],

        ['Lupa Absen Tanpa Pernyataan TTD Atasan, atau melebihi 5 kali', 'Kali', 'lupa_absen', 'angka'],
        ['Lupa Absen Tanpa Pernyataan TTD Atasan, atau melebihi 5 kali', 'Bobot (%)', 'lupa_absen_bobot', 'angka'],
        ['Lupa Absen Tanpa Pernyataan TTD Atasan, atau melebihi 5 kali', 'Rp.', 'lupa_absen_rupiah', 'rupiah'],

        ['Tidak Apel/Upacara/Senam', 'Kali', 'tidak_apel', 'angka'],
        ['Tidak Apel/Upacara/Senam', 'Bobot (%)', 'apel_bobot', 'angka'],
        ['Tidak Apel/Upacara/Senam', 'Rp.', 'apel_rupiah', 'rupiah'],

        ['Keterlambatan datang dan pulang mendahului 90 menit ke atas @Hari', 'Kali', 'hari_ge90', 'angka'],
        ['Keterlambatan datang dan pulang mendahului 90 menit ke atas @Hari', 'Bobot (%)', 'telat90_bobot', 'angka'],
        ['Keterlambatan datang dan pulang mendahului 90 menit ke atas @Hari', 'Rp.', 'telat90_rupiah', 'rupiah'],

        ['Total menit keterlambatan datang dan pulang lebih awal dalam 1 bulan yang kurang dari 90 menit @hari', 'Menit', 'menit_kurang90', 'angka'],
        ['Total menit keterlambatan datang dan pulang lebih awal dalam 1 bulan yang kurang dari 90 menit @hari', 'Pengali', 'hari_kurang90', 'angka'],
        ['Total menit keterlambatan datang dan pulang lebih awal dalam 1 bulan yang kurang dari 90 menit @hari', 'Bobot (%)', 'telat_kurang90_bobot', 'angka'],
        ['Total menit keterlambatan datang dan pulang lebih awal dalam 1 bulan yang kurang dari 90 menit @hari', 'Rp.', 'telat_kurang90_rupiah', 'rupiah'],

        ['Cuti diluar cuti tahunan yang tidak diambil penuh dalam 1 bulan (cuti sakit, cuti alasan penting, cuti melahirkan)', 'Hari', 'hari_cuti', 'angka'],
        ['Cuti diluar cuti tahunan yang tidak diambil penuh dalam 1 bulan (cuti sakit, cuti alasan penting, cuti melahirkan)', 'Bobot (%)', 'cuti_bobot', 'angka'],
        ['Cuti diluar cuti tahunan yang tidak diambil penuh dalam 1 bulan (cuti sakit, cuti alasan penting, cuti melahirkan)', 'Rp.', 'cuti_rupiah', 'rupiah'],

        ['Perilaku Berakhlak', 'Kriteria', 'berakhlak_kriteria', 'teks'],
        ['Perilaku Berakhlak', 'Bobot (%)', 'berakhlak_bobot', 'angka'],
        ['Perilaku Berakhlak', 'Rp.', 'berakhlak_rupiah', 'rupiah'],
    ];
}

function disiplin_buat_xlsx(PDO $pdo, string $bulan, string $tujuan): void
{
    $baris = disiplin_hitung($pdo, $bulan);
    $total = disiplin_total($baris);
    $kolom = disiplin_kolom_def();
    $jumlahKolom = count($kolom);

    // sharedStrings
    $strings = [];
    $stringIdx = [];
    $str = static function (string $s) use (&$strings, &$stringIdx): int {
        if (!isset($stringIdx[$s])) {
            $stringIdx[$s] = count($strings);
            $strings[] = $s;
        }
        return $stringIdx[$s];
    };

    $colLetter = static fn(int $i): string => kolom_letter($i);
    $xmlEsc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');

    // ---- Baris judul (1-3) ----
    $rows = [];
    $judul = $str('RINCIAN PENGURANGAN DISIPLIN KERJA');
    $rows[] = '<row r="1"><c r="A1" s="1" t="s"><v>' . $judul . '</v></c></row>';
    $namaBulan = nama_bulan($bulan);
    $sub = $str('PERIODE: ' . $namaBulan);
    $rows[] = '<row r="2"><c r="A2" t="s"><v>' . $sub . '</v></c></row>';

    // ---- Header 2 baris (row 4 dan 5) ----
    $rowHeader1 = 4;
    $rowHeader2 = 5;

    // Baris 4: judul grup, gabung kolom
    $merges = [];
    $r1 = '<row r="' . $rowHeader1 . '" ht="46" customHeight="1">';
    $i = 1;
    $n = count($kolom);
    while ($i <= $n) {
        $grup = $kolom[$i - 1][0];
        // hitung span
        $j = $i;
        while ($j < $n && $kolom[$j][0] === $grup) {
            $j++;
        }
        $akhir = $j; // 1-based inklusif
        $ref = $colLetter($i) . $rowHeader1;
        $idx = $str($grup === '' ? $kolom[$i - 1][1] : $grup);
        // kalau grup kosong (kolom tunggal), gabung 2 baris
        if ($grup === '') {
            $r1 .= "<c r=\"$ref\" s=\"2\" t=\"s\"><v>$idx</v></c>";
            $merges[] = $colLetter($i) . $rowHeader1 . ':' . $colLetter($i) . $rowHeader2;
        } else {
            $r1 .= "<c r=\"$ref\" s=\"2\" t=\"s\"><v>$idx</v></c>";
            if ($akhir > $i) {
                $merges[] = $colLetter($i) . $rowHeader1 . ':' . $colLetter($akhir) . $rowHeader1;
            }
        }
        $i = $akhir + 1;
    }
    $r1 .= '</row>';
    $rows[] = $r1;

    // Baris 5: sub judul
    $r2 = '<row r="' . $rowHeader2 . '" ht="22" customHeight="1">';
    foreach ($kolom as $k => $def) {
        if ($def[0] === '') {
            continue; // sudah digabung vertikal
        }
        $ref = $colLetter($k + 1) . $rowHeader2;
        $idx = $str($def[1]);
        $r2 .= "<c r=\"$ref\" s=\"2\" t=\"s\"><v>$idx</v></c>";
    }
    $r2 .= '</row>';
    $rows[] = $r2;

    // ---- Data ----
    $nomorBaris = $rowHeader2;
    foreach ($baris as $b) {
        $nomorBaris++;
        $rx = '<row r="' . $nomorBaris . '" ht="16" customHeight="1">';
        foreach ($kolom as $k => $def) {
            [$grup, $subJudul, $kunci, $tipe] = $def;
            $ref = $colLetter($k + 1) . $nomorBaris;
            $nilai = $b[$kunci] ?? '';
            $style = $tipe === 'teks' ? '4' : '3';

            if ($nilai === '' || $nilai === null) {
                $rx .= "<c r=\"$ref\" s=\"$style\"/>";
                continue;
            }
            if ($tipe === 'teks') {
                $idx = $str((string) $nilai);
                $rx .= "<c r=\"$ref\" s=\"$style\" t=\"s\"><v>$idx</v></c>";
            } elseif (is_float($nilai) || (is_string($nilai) && str_contains($nilai, '.'))) {
                $rx .= "<c r=\"$ref\" s=\"$style\"><v>" . (0 + $nilai) . '</v></c>';
            } else {
                $rx .= "<c r=\"$ref\" s=\"$style\"><v>" . (int) $nilai . '</v></c>';
            }
        }
        $rx .= '</row>';
        $rows[] = $rx;
    }

    // ---- Baris TOTAL ----
    $nomorBaris++;
    $totalNilai = [
        'nama' => 'TOTAL',
        'tidak_masuk' => $total['tidak_masuk'],
        'lupa_absen' => $total['lupa_absen'],
        'tidak_apel' => $total['tidak_apel'],
        'hari_ge90' => $total['hari_ge90'],
        'menit_kurang90' => $total['menit_kurang90'],
        'hari_cuti' => $total['hari_cuti'],
        'tidak_masuk_rupiah' => $total['rupiah'],
    ];
    $rx = '<row r="' . $nomorBaris . '" ht="18" customHeight="1">';
    foreach ($kolom as $k => $def) {
        [$grup, $subJudul, $kunci, $tipe] = $def;
        $ref = $colLetter($k + 1) . $nomorBaris;
        $nilai = $totalNilai[$kunci] ?? '';
        if ($nilai === '' || $nilai === null) {
            $rx .= "<c r=\"$ref\" s=\"3\"/>";
            continue;
        }
        if (is_string($nilai) && !preg_match('/^-?\d+$/', $nilai)) {
            $idx = $str($nilai);
            $rx .= "<c r=\"$ref\" s=\"3\" t=\"s\"><v>$idx</v></c>";
        } else {
            $rx .= "<c r=\"$ref\" s=\"3\"><v>" . (int) $nilai . '</v></c>';
        }
    }
    $rx .= '</row>';
    $rows[] = $rx;

    // ---- cols ----
    $colsXml = '<cols>';
    foreach ($kolom as $k => $def) {
        $lebar = $def[0] === '' ? 26 : 11;
        if ($def[3] === 'teks' && $def[0] !== '') {
            $lebar = 26;
        }
        $n2 = $k + 1;
        $colsXml .= "<col min=\"$n2\" max=\"$n2\" width=\"$lebar\" customWidth=\"1\"/>";
    }
    $colsXml .= '</cols>';

    $mergeXml = '';
    if ($merges) {
        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $m) {
            $mergeXml .= '<mergeCell ref="' . $m . '"/>';
        }
        $mergeXml .= '</mergeCells>';
    }

    $dimension = 'A1:' . $colLetter($jumlahKolom) . $nomorBaris;
    $sheetData = implode('', $rows);

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . "<dimension ref=\"$dimension\"/>"
        . '<sheetViews><sheetView workbookViewId="0">'
        . '<pane ySplit="' . $rowHeader2 . '" topLeftCell="A' . ($rowHeader2 + 1) . '" '
        . 'activePane="bottomLeft" state="frozen"/>'
        . '</sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . $colsXml
        . "<sheetData>$sheetData</sheetData>"
        . $mergeXml
        . '</worksheet>';

    // sharedStrings
    $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'count="' . count($strings) . '" uniqueCount="' . count($strings) . '">';
    foreach ($strings as $s) {
        $sstXml .= '<si><t xml:space="preserve">' . $xmlEsc($s) . '</t></si>';
    }
    $sstXml .= '</sst>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="3">'
        . '<font><sz val="9"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="9"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="4">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFD966"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF808080"/></left>'
        . '<right style="thin"><color rgb="FF808080"/></right>'
        . '<top style="thin"><color rgb="FF808080"/></top>'
        . '<bottom style="thin"><color rgb="FF808080"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="5">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" '
        . 'applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" '
        . 'applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" '
        . 'applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Disiplin ' . $xmlEsc(substr($namaBulan, 0, 20)) . '" '
        . 'sheetId="1" r:id="rId1"/></sheets></workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
        . '</Relationships>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
        . '</Types>';

    $zip = new ZipArchive();
    if ($zip->open($tujuan, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException("Gagal membuat berkas xlsx: $tujuan");
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/sharedStrings.xml', $sstXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();
}

function excel_kirim_disiplin(PDO $pdo, string $bulan): void
{
    $tmp = tempnam(sys_get_temp_dir(), 'disiplin');
    try {
        disiplin_buat_xlsx($pdo, $bulan, $tmp);
        $nama = "rincian_disiplin_$bulan.xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument'
            . '.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nama . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: max-age=0');
        readfile($tmp);
    } finally {
        if (is_file($tmp)) {
            unlink($tmp);
        }
    }
}
