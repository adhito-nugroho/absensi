# Rekap Absensi CDK Wilayah Bojonegoro

Aplikasi lokal **PHP native procedural** + **SQLite** + **Tailwind CSS** yang
membaca CSV laporan absen harian dari aplikasi absen pihak lain, menghitung
ulang, memvalidasi, lalu mengekspor rekap bulanan ke Excel.

Berkas sumber **tidak pernah diubah** (dibaca saja; unggahan disalin ke
`data/unggahan/`).

## Cara menjalankan

Aplikasi ini berjalan di **Laragon (Apache)**, jadi cukup:

1. Pastikan Laragon jalan (tombol **Start All**).
2. Buka **<http://absensi.test:8000>** atau **<http://localhost:8000/absensi/>**.

Tidak perlu `composer`, tidak perlu `npm`, tidak perlu server Python.
`assets/app.css` sudah dibangun dan ikut di dalam folder.

## Kebutuhan

- Laragon dengan PHP 8.1+ (diuji PHP 8.3.6)
- Ekstensi PHP: `pdo_sqlite`, `sqlite3`, `zip`, `mbstring` (semua sudah aktif
  di bawaan Laragon)

## Alur pakai

**Beranda** unggah CSV &rarr; **Rekap** periksa & unduh .xlsx &rarr; **Validasi**
cek selisih &rarr; **Jadwal / Pegawai / Aturan Ijin / Konfigurasi** untuk
menyunting parameter.

Halaman:

| Halaman | Fungsi |
| --- | --- |
| Beranda | Unggah CSV, ringkasan data |
| Rekap | Tabel rekap bulanan + unduh .xlsx |
| **Disiplin** | **Rekap pengurangan disiplin per pegawai** + setting tanggal upacara, bobot & rupiah |
| Validasi | Perbandingan hasil hitung vs kolom sumber, dikelompokkan per penyebab |
| Jadwal | Jam tiap sesi (dipakai menghitung) + pembanding dari workcode |
| Pegawai | Sesi per pegawai + **urutan tampil** (menentukan urutan di Rekap & Disiplin) |
| Aturan Ijin | Durasi per kode ijin + teks keterangan MASUK/KELUAR |
| Konfigurasi | `istirahat_menit`, `batas_toleransi_menit`, dll. |

## Rekap Disiplin (per pegawai)

Halaman **Disiplin** menghitung 7 kategori pengurangan mengikuti borang kantor:

| Kategori | Aturan yang dipakai |
| --- | --- |
| Tidak masuk tanpa keterangan | **Selalu 0** — hari kosong total dihitung sebagai 2x lupa absen (lihat bawah) |
| Lupa absen tanpa pernyataan TTD | Hari kerja tanpa kode ijin. Dihitung **per jam yang tidak tercatat**: tidak absen masuk = 1, tidak absen pulang = 1, kosong total = **2** |
| Tidak Apel/Upacara/Senam | Senin (apel), Rabu (senam), + tanggal upacara. Terlambat **atau** tidak ada jam masuk |
| Telat &ge; 90 menit/hari | Keterlambatan datang + pulang mendahului, dasar **DIHITUNG TERLAMBAT MENIT FLEXI**, total &ge; 90 menit dalam satu hari |
| Telat &lt; 90 menit (akumulasi) | Hal sama, total &lt; 90 menit; **menitnya diakumulasi** sebulan |
| Cuti di luar cuti tahunan | Kode `CS`, `CM`, `CT` |
| Perilaku berakhlak | Diisi manual per pegawai |

Poin penting yang sudah dikonfirmasi:

- **Lupa absen dihitung per jam, bukan per hari.** Hari yang kosong total
  (tidak absen masuk dan tidak absen pulang) bernilai **2 kali**, karena
  dianggap lupa absen masuk + lupa absen pulang.
- **Baris yang punya kode ijin (DLLK/KTL/dll) TIDAK dihitung pelanggaran
  apel/upacara/senam.** Orang yang dinas luar tidak dianggap tidak apel.
- **Akhir pekan tidak dihitung** di semua kategori.
- Kategori **Telat &lt; 90 menit** memakai akumulasi menit, bukan jumlah hari.
  Kolom "Pengali" pada Excel berisi jumlah hari.
- Semua **bobot & rupiah default 0** — aplikasi tidak mengarang nilai.
  Isi di bagian bawah halaman Disiplin.

### Tanggal upacara

Upacara tidak tentu tiap bulan, jadi diatur di halaman **Disiplin**:

- Tombol **Deteksi dari workcode** mencari baris yang workcode-nya mengandung
  "Upacara" dan menyimpannya sebagai sumber `auto`.
- Bisa **tambah manual** (sumber `manual`) dan **hapus** per tanggal.
- Deteksi otomatis **tidak menimpa** entri manual.
- Bila satu tanggal punya beberapa label upacara (mis. 30 Nov 2026: HUT KORPRI
  untuk mayoritas, "Hari Pahlawan" untuk 2 orang), dipakai label terbanyak dan
  muncul peringatan kuning.

Hasil untuk data contoh November 2026:

| Kategori | Total |
| --- | --- |
| Tidak masuk tanpa keterangan | 0 (semua jadi lupa absen) |
| Lupa absen tanpa pernyataan TTD | **38 kali** (20 hari absen sebagian + 9 hari kosong total x2) |
| Tidak apel/upacara/senam | 21 |
| Telat &ge; 90 menit/hari | 0 |
| Telat &lt; 90 menit (akumulasi) | 181 menit |
| Cuti di luar cuti tahunan | 8 hari |

Ekspor Excel mengikuti borang: header kuning dua baris berkelompok (merge),
lalu satu baris per pegawai dan baris TOTAL. Unduh lewat tombol **Unduh .xlsx**
di halaman Disiplin.

## Urutan pegawai

Urutan tampil pegawai di **Rekap** dan **Rekap Disiplin** diatur di halaman
**Pegawai**, disimpan di kolom `pegawai.urutan`.

- Tombol **&uarr;** / **&darr;** menggeser satu posisi dan langsung tersimpan.
- Urutan **bukan alfabetis** dan bukan per NIP — sepenuhnya mengikuti keinginan
  pengguna (mis. pejabat lebih dulu, lalu staf).
- Pegawai dengan `urutan = 0` (belum diatur) otomatis ditaruh paling akhir,
  urut nama.
- Urutan ini juga berlaku untuk ekspor Excel rekap dan disiplin.

## Deploy ke server

Repository: <https://github.com/adhito-nugroho/absensi.git>

**Lokasi di server:** `C:\laragon\www\website-cdk\absensi`
**URL:** <http://localhost/website-cdk/absensi/>

Aplikasi ini **subfolder dari website induk** (`website-cdk`), bukan situs
tersendiri. Ini penting karena website induk punya `.htaccess` di root dengan
rewrite rules agresif.

### Sudah diuji: aman di dalam subfolder

Disimulasikan dengan `.htaccess` asli milik `website-cdk`:

| Uji | Hasil |
| --- | --- |
| `/_ujisub/` (website induk) | 200 — tetap normal |
| `/_ujisub/absensi/` | 200 |
| `/_ujisub/absensi/index.php?r=disiplin` | 200 |
| `/_ujisub/absensi/assets/app.css` | 200 |
| `/_ujisub/absensi/README.md` | 403 |
| `/_ujisub/absensi/data/absensi.db` | 403 |
| `/_ujisub/absensi/app/lib/db.php` | 403 |

Catatan penting: `.htaccess` aplikasi **tidak** memakai `Require all denied`
global (itu akan mematikan website induk), hanya `<FilesMatch>` untuk berkas
dokumentasi/data. Aplikasi memakai URL relatif (`index.php?r=...`) sehingga
tidak bertabrakan dengan rewrite milik induk.

### Cara kerja deploy

Perintah git **tidak** ditulis sebagai satu baris panjang lewat ssh. cmd.exe
memotong perintah pada karakter `&`, sehingga muncul error seperti
`> was unexpected at this time`.

Sebagai gantinya, skrip bantu **dikirim ke server lewat `scp`** ke folder
`<aplikasi>\.deploy\`, lalu dijalankan di sana:

| Skrip server | Dipanggil oleh | Tugas |
| --- | --- | --- |
| `deploy-server.bat` | `deploy-git.bat` | fetch, checkout path kode, rapikan HEAD |
| `siapkan-skema.bat` | `deploy-git.bat` | buat skema database bila belum ada |
| `pasang-database.bat` | `deploy-db.bat` | cadangkan lalu pasang database baru |
| `aktifkan-sqlite-server.bat` | `aktifkan-sqlite.bat` | hapus komentar di php.ini |

**Kenapa dikirim lewat scp, bukan dipanggil dari `app\`?**
Skrip deploy ada di dalam `app\`, dan `app\` ikut di-checkout oleh skrip itu
sendiri. Saat `git checkout` menimpa `deploy-server.bat` yang **sedang
berjalan**, cmd.exe langsung berhenti di tengah jalan — sisa perintah tidak
pernah dieksekusi. Sudah diuji: batch yang menimpa dirinya sendiri berhenti
setelah baris pertama. Karena itu skrip disalin ke `.deploy\` yang berada di
luar `DEPLOY_PATHS`.

Masalah clone baru yang sudah ditangani:

| Masalah | Penyebab | Perbaikan |
| --- | --- | --- |
| `Not a valid object name HEAD` | Clone baru: HEAD belum menunjuk commit | `read-tree origin/main`, bukan `read-tree HEAD` |
| `Refusing to point HEAD outside of refs` | HEAD menunjuk `master` yang belum ada | `.git/HEAD` diarahkan ke `main` lebih dulu |
| `The system cannot find the path specified` | Skrip dipanggil dari `app\` padahal folder belum ter-clone | Skrip dikirim lewat scp ke `.deploy\` |
| `> was unexpected at this time` | `if ... mkdir ... & git clone ...` — bagian setelah `&` selalu jalan | Semua cabang memakai blok `( )` atau `goto` |

Sudah diuji pada repo kosong dan pada deploy berulang: kode ter-update,
`data/` selalu utuh, HEAD valid, skrip tidak tertimpa.

### `setup-server.bat` tidak menghapus apa pun

Bila folder di server **sudah ada tapi bukan repo git**, skrip akan:

1. Menampilkan lokasi folder tersebut.
2. Menawarkan **Batal** (default) atau **pindahkan ke nama cadangan** lalu clone.

Folder lama **tidak pernah dihapus**, hanya dipindah ke
`absensi_lama_YYYYMMDDHHMMSS` bila Anda memilih opsi 2.

### Skrip deploy

Skrip deploy tersedia (Windows, SSH lewat Cloudflare Tunnel):

| Skrip | Kapan dipakai |
| --- | --- |
| `cek-server.bat` | **Sekali**, sebelum deploy pertama. Cek prasyarat server (read-only) |
| `setup-lokal.bat` | **Sekali**. Menjadikan folder ini repo git + push pertama ke GitHub |
| `setup-server.bat` | **Sekali**. Clone repository ke server |
| `aktifkan-sqlite.bat` | **Sekali di server**. Mengaktifkan `pdo_sqlite` di `php.ini` |
| `deploy-git.bat` | **Setiap update kode** |
| `deploy-db.bat` | Bila perlu memindahkan database lokal ↔ server |

### PENTING: ekstensi `pdo_sqlite` di server

Laragon PHP 8.1 mengirim `php.ini` dengan dua baris ini **dikomentari**:

```ini
;extension=pdo_sqlite
;extension=sqlite3
```

Tanpa itu aplikasi gagal dengan pesan **"could not find driver"**.
`aktifkan-sqlite.bat` mengaktifkannya otomatis (dengan cadangan `php.ini.bak`),
lalu **restart Apache** dari menu Laragon.

Sudah diuji: seluruh 151 test lulus pada PHP 8.1.10 setelah ekstensi aktif.

### Yang sengaja TIDAK di-deploy

`deploy-git.bat` hanya meng-update path kode:

```
app  assets  views  src  tests  index.php  README.md  .gitignore
package.json  package-lock.json  *.bat
```

Folder **`data/` tidak pernah disentuh**, karena berisi database SQLite dan
berkas unggahan milik kantor. Ini berbeda dari proyek MySQL: tidak ada dump
SQL, dan `deploy-db.bat` memindahkan berkas `.db` secara langsung.

Perintah deploy memakai `git read-tree HEAD` lalu `git checkout origin/main --
<path>` sehingga index bersih tanpa menghapus berkas di luar path tersebut.
Sudah disimulasikan: database di `data/` tetap utuh setelah deploy.

### Data pribadi tidak masuk repository

`.gitignore` mengecualikan:

- `data/*.db` — database berisi nama, NIP, dan jam absen pegawai
- `data/*.csv` — CSV mentah dari aplikasi absen pihak lain
- `data/unggahan/` — berkas unggahan
- `*.xlsx`, `*.xls` — hasil ekspor
- `node_modules/` — dependensi build CSS

`data/.htaccess` **tetap** di-commit karena melindungi database dari unduhan.

Karena CSV tidak ada di repo, test integrasi & parity **dilewati otomatis**
di server (69 test tetap berjalan); di lokal dengan CSV tersedia, semua 151
test berjalan.

### Alur aman untuk update

```bat
deploy-git.bat      :: commit + push + tarik kode ke server
```

Bila ada perubahan skema database, skema dibuat otomatis saat aplikasi dibuka
(`CREATE TABLE IF NOT EXISTS` + migrasi kolom), tidak perlu langkah manual.

Untuk mengirim database dari lokal ke server (atau sebaliknya):

```bat
deploy-db.bat       :: pilih arah 1 (lokal->server) atau 2 (server->lokal)
```

Arah 2 **tidak** menimpa database lokal. Berkas hasil unduhan disimpan sebagai
`data/absensi_dari_server.db`, dan isinya **diperiksa lebih dulu**:

- Bila database server berisi data, jumlah pegawai dan barisnya ditampilkan
  sebagai pembanding sebelum Anda memutuskan.
- Bila database server **kosong** (0 pegawai — CSV belum pernah diunggah di
  server), muncul peringatan bahwa memakainya akan menghapus data lokal.

### Jebakan cmd.exe pada skrip deploy

Beberapa kesalahan yang sudah diperbaiki dan diuji, agar tidak terulang:

| Gejala | Penyebab |
| --- | --- |
| `> was unexpected at this time` | `if ... mkdir ... & git clone ...` — bagian setelah `&` selalu dijalankan |
| `. was unexpected at this time` | Panah `->` di dalam `echo` dibaca sebagai operator redirect `>`, sehingga teks menu ditulis ke **berkas** bernama `SERVER` dan baris tidak tampil |
| `The system cannot find the path specified` | Skrip bantu dipanggil dari `app\` yang belum ter-clone |
| Skrip berhenti di tengah jalan | Batch menimpa dirinya sendiri saat berjalan (cmd berhenti seketika) |
| `call :label` gagal dari dalam `for /f` | Label batch tidak bisa dipanggil dari sub-shell |
| Hasil `for /f` kosong | Tanda kutip ganda di dalam `for /f "... in ('...')"` memotong perintah; gunakan `usebackq` + backtick |

Semua panah pada teks menu harus ditulis `-^>` di dalam `echo`.

## Struktur

```
index.php            titik masuk + routing (?r=...)
app/
  cli.php            CLI: all / validate / parity
  lib/
    rules.php        fungsi rumus murni (tanpa I/O)  <- inti perhitungan
    db.php           skema SQLite, konfigurasi, jadwal & aturan ijin resmi
    importer.php     baca CSV (latin1/cp1252), upsert idempoten
    compute.php      orkestrasi rumus per baris -> absensi_hitung
    validate.php     bandingkan hasil hitung vs kolom sumber
    rekap.php        penyusunan baris rekap (web + Excel)
    excel.php        ekspor .xlsx (ZipArchive, tanpa library)
    view.php         helper view/flash/redirect
  .htaccess          menolak akses langsung ke kode internal
views/               halaman (Tailwind)
assets/app.css       hasil build Tailwind
src/input.css        sumber Tailwind
data/
  absensi.db         database
  .htaccess          menolak unduhan database
tests/php/run.php    test (termasuk parity terhadap acuan Python)
tests/fixtures/      reference.json = acuan angka dari implementasi lama
```

## Menjalankan test

```bat
php tests\php\run.php
php tests\php\test_disiplin.php
```

100 test inti: rumus murni, lima kasus wajib, toleransi, ijin, akhir pekan, T5,
lupa absen, parser, impor idempoten, angka validasi, keterangan MASUK/KELUAR,
Excel (termasuk **border & tinggi baris**), dan **parity 0-perbedaan terhadap
acuan Python** (1020 baris).

51 test disiplin: deteksi & pengelolaan tanggal upacara, hitungan
7 kategori (termasuk lupa absen per jam), pengaruh ijin terhadap apel,
bobot/rupiah, perilaku berakhlak, **urutan pegawai**, ekspor Excel.

Membandingkan ulang dengan acuan kapan saja:

```bat
php app\cli.php parity tests\fixtures\reference.json
```

## CLI

```bat
php app\cli.php all "data\absen_harian_2026-11.csv"
php app\cli.php validate
```

## Database

`D:\laragon\www\absensi\data\absensi.db`

Override dengan variabel lingkungan `ABSENSI_DB`.

Skema **identik** dengan implementasi Python sebelumnya, jadi database lama
tetap terbaca (tabel `absensi_hitung` dan `ijin_aturan_durasi` dimigrasi
otomatis untuk kolom baru).

## Membangun ulang CSS (hanya bila mengubah tampilan)

```bat
npm install
npx @tailwindcss/cli -i src/input.css -o assets/app.css --minify
```

`node_modules/` tidak wajib ada saat aplikasi berjalan.

## Aturan perhitungan

Mengikuti spesifikasi, dengan dua detail yang **dibuktikan data**:

- **Batas lembur untuk `toleransi_ganti` memakai jam selesai sesi standar**,
  bukan jam selesai override workcode. Ini wajib agar kasus uji (e) —
  Senin 30 Nov, masuk 06:51, workcode `06:00:00 s/d 23:00:00` — menghasilkan
  terlambat 51 / toleransi 30 / dihitung 21.
- `mulai` (pembanding keterlambatan) **memakai** jam mulai override workcode.
- Sabtu/Minggu tidak punya jadwal sesi: semua kolom terlambat 0, durasi 0.

## Hasil validasi data contoh (1.020 baris, November 2026)

| Kolom sumber | Cocok | Toleransi ±1 | Tidak cocok | Tak terbanding |
| --- | --- | --- | --- | --- |
| `menit_terlambat` | 1020 | 0 | 0 | 0 |
| `dihitung_terlambat_menit_flexi_working` | 664 | 0 | 0 | 356 (`Approve`) |
| `toleransi_ganti` | 664 | 0 | 0 | 356 (`Approve`) |
| `durasi_dihitung_jam` | 1005 | 14 | 1 | 0 |
| `durasi_pulang_cepat` | 0 | 0 | 0 | 1019 |

**Selisih di luar toleransi dan di luar penyebab bernama: 0.**

Satu-satunya selisih `durasi` adalah data sumber rusak: DEDI JUNAEDI 10 Nov,
`durasi` sumber `498420:56` (mustahil, ~34 tahun). Ditandai
`DATA_RUSAK_sumber`, bukan akibat rumus.

## Keputusan yang sudah diterapkan

### Jadwal sesi

Semua pegawai SESI II, kecuali ANDIKA ADI SANJAYA PUTRA, AZIS NORMALA PUTRI,
MARIANTO (SESI I).

| Sesi | Senin-Kamis | Jumat |
| --- | --- | --- |
| SESI I | 07:30-15:30 | 07:30-16:30 |
| SESI II | 08:00-16:00 | 07:30-16:30 |

Nilai dari label workcode hanya pembanding (`sesi_jadwal_pembanding`).

### Aturan durasi ijin

| Kode | Arti | Durasi | Syarat |
| --- | --- | --- | --- |
| `DLLK` | Dinas Luar Luar Kota | 08:30 | selalu |
| `DLLK-S` | DLLK setengah hari | 00:00 | selalu |
| `DLDK-S` | Dinas Luar Dalam Kota setengah hari | 08:30 | selalu |
| `DLDK-P` | Dinas Luar Dalam Kota penuh | 08:30 | selalu |
| `KTL` | Kehadiran Tugas Lapangan | 00:00 | selalu |
| `KTL-S` | KTL setengah hari | 08:30 | ada timestamp |
| `LA` | Lupa absen **dengan** surat | 08:30 | selalu |
| `CS` | Cuti sakit | 07:30 | selalu |

**Perlu diketahui:** tiga kode "setengah hari" ternyata **tidak** seragam di
sumber — `DLLK-S` 00:00, `DLDK-S` 08:30, `KTL-S` 08:30. Nilai di atas
mengikuti data (cocok 100%), tetapi alasan bedanya belum diketahui.

### Lupa absen tanpa surat

Ijin kosong pada hari kerja dengan absen **tidak lengkap** = lupa absen tanpa
surat. Nilainya di `config.lupa_absen_tanpa_surat_menit`, **default 0**
mengikuti data (29 baris). Baris dengan absen lengkap tetap dihitung normal.

### Keterangan di kolom MASUK/KELUAR

Bila jam kosong, sel diisi kode singkat (mis. `DL`), bukan dibiarkan kosong.

| Kode | Teks di sel |
| --- | --- |
| `DLLK`, `DLLK-S`, `DLDK-S`, `DLDK-P` | `DL` |
| `KTL`, `KTL-S` | `DL` |
| `LA` (upload surat keterangan) | `LA(Suket)` |
| `CS`, `CM` | sesuai kode |

Kolom **IJIN** di rekap (web & Excel) memakai teks yang sama persis dengan
file CSV yang diunggah. Pemetaan kode hanya dipakai pada tampilan detail
harian Disiplin (mis. `KTL - ...` menjadi `DL - ...`).

Hari kerja tanpa ijin yang jam masuk **atau** jam pulangnya kosong (salah
satu atau kedua-duanya) diisi `LA` (akhir pekan tetap kosong). Bila pegawai
mengunggah surat keterangan (kode ijin `LA`), sel kosong diisi `LA(Suket)`.

Bisa diubah di halaman **Aturan Ijin** (kolom *Keterangan*). Berlaku sama di
web dan Excel. Ini murni tampilan, tidak memengaruhi hitungan.

### Keluar sebelum jam mulai (T5)

Pulang cepat hanya bila `keluar >= jam mulai`. Baris SARPAN 10 Nov
(06:16 &rarr; 07:53) tidak menghasilkan 487 menit, tetap ditandai anomali.

## Masih terbuka

- **`CT` Cuti Tahunan**: belum ada di data contoh, durasi belum bisa
  diverifikasi. Tambahkan lewat halaman **Aturan Ijin** bila tahu nilainya.
- **`[H1]`..`[H9]`** di `toleransi_ganti`: diabaikan, hanya angka di depan
  kode yang diambil.
- **`Not-Approve`** (8 baris, `CM` Cuti Bersalin): dampak nol, dicatat.

## Keamanan

Karena DocumentRoot Laragon menunjuk ke folder ini, ada risiko berkas internal
bisa diunduh. Sudah ditutup:

- `data/.htaccess` — menolak unduhan database
- `app/.htaccess` — menolak akses kode PHP internal
- `tests/.htaccess` — menolak akses berkas test

Sudah diuji: `data/absensi.db`, `app/lib/db.php`, dan
`tests/fixtures/reference.json` mengembalikan **403**.

Aplikasi ini **tanpa login**. Bila diakses dari jaringan kantor, siapa pun di
jaringan itu bisa membuka dan menyunting data. Pakai hanya di jaringan yang
dipercaya.
