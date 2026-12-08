<?php
/**
 * Ekspor rekap bulanan ke .xlsx tanpa library eksternal.
 *
 * Berkas xlsx adalah ZIP berisi XML (OOXML). Ditulis langsung memakai
 * ZipArchive supaya tidak perlu Composer.
 *
 * Layout mengikuti rekap acuan: judul di atas, header tabel di baris 5,
 * lalu satu baris per pegawai per tanggal, dikelompokkan per pegawai.
 */

declare(strict_types=1);

require_once __DIR__ . '/rekap.php';

const HEADER_ROW = 5;

const LEBAR_KOLOM = [
    'NO' => 5, 'NIP' => 20, 'NAMA' => 30, 'TANGGAL' => 12, 'HARI' => 10,
    'MASUK' => 8, 'SIANG' => 8, 'KELUAR' => 8, 'IJIN' => 46,
    'MENIT TERLAMBAT' => 13, 'TOLERANSI GANTI' => 12,
    'DIHITUNG TERLAMBAT MENIT FLEXI' => 16, 'DURASI PULANG CEPAT' => 12,
    'DURASI DIHITUNG JAM' => 12,
];

/** Tinggi baris (poin). Header butuh 3 baris teks; data 2 baris untuk IJIN. */
const TINGGI_BARIS_HEADER = 46;
const TINGGI_BARIS_DATA = 26;

const KOLOM_ANGKA = [
    'NO', 'MENIT TERLAMBAT', 'TOLERANSI GANTI',
    'DIHITUNG TERLAMBAT MENIT FLEXI', 'DURASI PULANG CEPAT',
];

const KOLOM_TENGAH = [
    'NO', 'TANGGAL', 'HARI', 'MASUK', 'SIANG', 'KELUAR',
    'MENIT TERLAMBAT', 'TOLERANSI GANTI', 'DIHITUNG TERLAMBAT MENIT FLEXI',
    'DURASI PULANG CEPAT', 'DURASI DIHITUNG JAM',
];

function nama_bulan(string $bulanIso): string
{
    $daftar = ['', 'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
        'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'];
    $bagian = explode('-', $bulanIso);
    if (count($bagian) !== 2) {
        return $bulanIso;
    }
    $bulan = (int) $bagian[1];
    if ($bulan < 1 || $bulan > 12) {
        return $bulanIso;
    }
    return $daftar[$bulan] . ' ' . $bagian[0];
}

function kolom_letter(int $idx): string
{
    $huruf = '';
    while ($idx > 0) {
        $idx--;
        $huruf = chr(65 + ($idx % 26)) . $huruf;
        $idx = intdiv($idx, 26);
    }
    return $huruf;
}

function xml_teks($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** Bangkitkan berkas .xlsx ke path tujuan. */
function excel_buat_rekap(PDO $pdo, string $bulan, array $kolom, string $tujuan): void
{
    $baris = ambil_rekap($pdo, $bulan);
    $jumlahKolom = count($kolom);

    // --- sharedStrings ---
    $strings = [];
    $stringIdx = [];
    $daftarString = static function (string $s) use (&$strings, &$stringIdx): int {
        if (!isset($stringIdx[$s])) {
            $stringIdx[$s] = count($strings);
            $strings[] = $s;
        }
        return $stringIdx[$s];
    };

    $sel = static function (int $row, int $col, $nilai, string $style = '') use (
        $daftarString, $kolom
    ): string {
        $ref = kolom_letter($col) . $row;
        $attr = $style !== '' ? ' s="' . $style . '"' : '';

        // Sel kosong TETAP ditulis supaya border tabel tidak bolong.
        // Tanpa ini, sel tanpa nilai tidak muncul di Excel dan garisnya hilang.
        if ($nilai === null || $nilai === '') {
            return "<c r=\"$ref\"$attr/>";
        }

        $judul = $kolom[$col - 1] ?? '';
        if (in_array($judul, KOLOM_ANGKA, true) && preg_match('/^-?\d+$/', (string) $nilai)) {
            return "<c r=\"$ref\"$attr><v>" . (int) $nilai . '</v></c>';
        }
        $idx = $daftarString((string) $nilai);
        return "<c r=\"$ref\"$attr t=\"s\"><v>$idx</v></c>";
    };

    // Gaya sel data: rata tengah untuk kolom angka/jam, rata kiri untuk teks.
    // Blok pegawai bergantian mendapat latar abu sangat muda (gaya 6/7).
    $gayaSel = static function (string $judul, bool $blokGanjil): string {
        $tengah = in_array($judul, KOLOM_TENGAH, true);
        if ($blokGanjil) {
            return $tengah ? '3' : '4';
        }
        return $tengah ? '6' : '7';
    };

    // --- sheet ---
    $rowsXml = [];

    // Judul
    $judulBesar = $daftarString('REKAP ABSENSI PEGAWAI');
    $rowsXml[] = '<row r="1"><c r="A1" s="1" t="s"><v>' . $judulBesar . '</v></c></row>';
    $subJudul = $daftarString('CABANG DINAS KEHUTANAN WILAYAH BOJONEGORO');
    $rowsXml[] = '<row r="2"><c r="A2" t="s"><v>' . $subJudul . '</v></c></row>';
    $periode = $daftarString('PERIODE: ' . nama_bulan($bulan));
    $rowsXml[] = '<row r="3"><c r="A3" t="s"><v>' . $periode . '</v></c></row>';

    // Header tabel di baris 5
    $headerXml = '<row r="' . HEADER_ROW . '" ht="' . TINGGI_BARIS_HEADER
        . '" customHeight="1">';
    foreach ($kolom as $i => $judul) {
        $ref = kolom_letter($i + 1) . HEADER_ROW;
        $idx = $daftarString($judul);
        $headerXml .= "<c r=\"$ref\" s=\"2\" t=\"s\"><v>$idx</v></c>";
    }
    $headerXml .= '</row>';
    $rowsXml[] = $headerXml;

    // Data: satu baris pemisah saat berganti pegawai, lalu baris-barisnya.
    // Blok pegawai selang-seling (putih / abu sangat muda) supaya batas
    // antar pegawai terlihat jelas saat digulir.
    $nomorBaris = HEADER_ROW;
    $grupSebelumnya = null;
    $grupKe = 0;
    $jumlahTanggalGrup = [];
    foreach ($baris as $data) {
        $grup = (string) $data['nip_grup'];
        $jumlahTanggalGrup[$grup] = ($jumlahTanggalGrup[$grup] ?? 0) + 1;
    }

    $mergeRefs = [];
    foreach ($baris as $data) {
        $grup = (string) $data['nip_grup'];
        if ($grup !== $grupSebelumnya) {
            $grupSebelumnya = $grup;
            $grupKe++;

            // Baris pemisah pegawai: gabungan seluruh kolom.
            $nomorBaris++;
            $label = ($data['NAMA'] ?? '') . '  —  NIP ' . ($data['NIP'] ?? $grup)
                . '  (' . $jumlahTanggalGrup[$grup] . ' hari)';
            $idxLabel = $daftarString((string) $label);
            $barisPemisah = '<row r="' . $nomorBaris . '" ht="20" customHeight="1">';
            foreach ($kolom as $i => $judul2) {
                $ref = kolom_letter($i + 1) . $nomorBaris;
                if ($i === 0) {
                    $barisPemisah .= "<c r=\"$ref\" s=\"5\" t=\"s\"><v>$idxLabel</v></c>";
                } else {
                    $barisPemisah .= "<c r=\"$ref\" s=\"5\"/>";
                }
            }
            $barisPemisah .= '</row>';
            $rowsXml[] = $barisPemisah;
            $mergeRefs[] = 'A' . $nomorBaris . ':' . kolom_letter($jumlahKolom) . $nomorBaris;
        }

        $nomorBaris++;
        $rowXml = '<row r="' . $nomorBaris . '" ht="' . TINGGI_BARIS_DATA
            . '" customHeight="1">';
        foreach ($kolom as $i => $judul) {
            $nilai = $data[$judul] ?? '';
            $rowXml .= $sel($nomorBaris, $i + 1, $nilai, $gayaSel($judul, $grupKe % 2 === 1));
        }
        $rowXml .= '</row>';
        $rowsXml[] = $rowXml;
    }

    $colsXml = '<cols>';
    foreach ($kolom as $i => $judul) {
        $lebar = LEBAR_KOLOM[$judul] ?? 12;
        $n = $i + 1;
        $colsXml .= "<col min=\"$n\" max=\"$n\" width=\"$lebar\" customWidth=\"1\"/>";
    }
    $colsXml .= '</cols>';

    $sheetData = implode('', $rowsXml);
    $dimension = 'A1:' . kolom_letter($jumlahKolom) . max($nomorBaris, HEADER_ROW);

    $mergeXml = '';
    if ($mergeRefs) {
        $mergeXml = '<mergeCells count="' . count($mergeRefs) . '">'
            . implode('', array_map(
                static fn($ref) => "<mergeCell ref=\"$ref\"/>",
                $mergeRefs
            ))
            . '</mergeCells>';
    }

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . "<dimension ref=\"$dimension\"/>"
        . '<sheetViews><sheetView workbookViewId="0">'
        . '<pane ySplit="' . HEADER_ROW . '" topLeftCell="A' . (HEADER_ROW + 1) . '" '
        . 'activePane="bottomLeft" state="frozen"/>'
        . '</sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . $colsXml
        . "<sheetData>$sheetData</sheetData>"
        . $mergeXml
        . '</worksheet>';

    // sharedStrings.xml
    $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'count="' . count($strings) . '" uniqueCount="' . count($strings) . '">';
    foreach ($strings as $s) {
        $sstXml .= '<si><t xml:space="preserve">' . xml_teks($s) . '</t></si>';
    }
    $sstXml .= '</sst>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4">'
        . '<font><sz val="10"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FF17479C"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDDDDDD"/>'
        . '<bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCE7FA"/>'
        . '<bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF5F7FA"/>'
        . '<bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF999999"/></left>'
        . '<right style="thin"><color rgb="FF999999"/></right>'
        . '<top style="thin"><color rgb="FF999999"/></top>'
        . '<bottom style="thin"><color rgb="FF999999"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="8">'
        // 0: sel biasa bergaris
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
        // 1: judul besar (bold, tanpa garis)
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        // 2: header tabel (bold, abu-abu, bergaris, rata tengah + wrap)
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" '
        . 'applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        // 3: sel data rata tengah + bergaris
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" '
        . 'applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center"/></xf>'
        // 4: sel data rata kiri + bergaris (wrap 2 baris untuk teks IJIN)
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" '
        . 'applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        // 5: baris pemisah pegawai (bold biru di atas biru muda, bergaris)
        . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" '
        . 'applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="left" vertical="center" indent="1"/></xf>'
        // 6: sel data blok genap, rata tengah (latar abu sangat muda)
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" '
        . 'applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center"/></xf>'
        // 7: sel data blok genap, rata kiri + wrap (latar abu sangat muda)
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" '
        . 'applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . xml_teks(substr(nama_bulan($bulan), 0, 31)) . '" '
        . 'sheetId="1" r:id="rId1"/></sheets></workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" '
        . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" '
        . 'Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" '
        . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" '
        . 'Target="styles.xml"/>'
        . '<Relationship Id="rId3" '
        . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" '
        . 'Target="sharedStrings.xml"/>'
        . '</Relationships>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" '
        . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" '
        . 'Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" '
        . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" '
        . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" '
        . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" '
        . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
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

/** Kirim berkas .xlsx ke browser. */
function excel_kirim_rekap(PDO $pdo, string $bulan, array $kolom): void
{
    $tmp = tempnam(sys_get_temp_dir(), 'rekap');
    try {
        excel_buat_rekap($pdo, $bulan, $kolom, $tmp);
        $nama = "rekap_absensi_$bulan.xlsx";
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
