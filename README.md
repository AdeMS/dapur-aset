# Aset Dapur AdeMS

Modul aset untuk [Dapur AdeMS](https://github.com/AdeMS/dapur). Modul ini melayani dan mengelola file CSS,
JavaScript, gambar, font, dan dokumen, dikelompokkan per **vendor/aplikasi** dan per **versi**:

```text
/aset/<vendor>/<aplikasi>/[<versi>/]<file>
/aset/twbs/bootstrap/5.3.8/css/bootstrap.min.css
/aset/adems/uang/1.0.0/css/uang.css
/aset/adems/uang/css/uang.css        <- tanpa versi: versi yang dipakai website ini
```

Yang disediakan modul ini:

- route `/aset/...` yang melayani file aset dengan aturan cache yang tepat;
- view helper `aset()` agar template tidak perlu menulis nomor versi;
- tabel aset untuk `php dapur pasang` (adems/dapur-database);
- perintah `vendor/bin/dapur-aset` untuk melihat aset dari terminal.

Halaman pengelolaannya (membuat aset, mengunggah file, menerbitkan versi, memilih versi per website) ada di
[Dashboard Dapur AdeMS](https://github.com/AdeMS/dapur-dashboard) 2.9 ke atas, menu **Pengaturan > Aset** (khusus admin
super).

## Konsep

### Sumber aset

| Sumber | Contoh | Bisa diubah dari dashboard? |
|---|---|---|
| Inti Dapur | `adems/dapur` (CSS, JS, dan gambar layout), dari `composer.json` inti | Tidak (terkunci, tanpa versi) |
| Paket Composer | `twbs/bootstrap`, `twbs/bootstrap-icons`, modul yang menyatakan `extra.dapur.aset` | Tidak (terkunci), tetapi bisa diberi **versi tambahan** |
| File konfigurasi | `'aset' => ['aset' => [...]]` | Tidak (terkunci) |
| Dashboard | aset yang dibuat lewat halaman Aset | Ya |

Bila namanya sama, aset dari file konfigurasi menang, lalu Composer (aset inti lebih dulu), lalu dashboard. Vendor
`dapur` dan `bootstrap` milik inti Dapur, jadi tidak bisa dipakai aset dari dashboard atau file konfigurasi.

### Versi

Aset **berversi** (misalnya pustaka CSS/JS) menyimpan setiap versi di folder sendiri:
`data/aset/<vendor>/<aplikasi>/<versi>/`. Versi baru berstatus **draf**: filenya bisa diunggah dan diubah, tetapi
belum dilayani. Setelah **diterbitkan**, isi versi itu dikunci dan tidak bisa diubah lagi, karena browser pengunjung
boleh menyimpannya sampai setahun. Perubahan berikutnya dibuat sebagai versi baru (bisa disalin dari versi lama).

Versi yang dipakai saat alamat tidak menyebut versi:

1. pilihan website (file konfigurasi website, lalu pilihan di dashboard);
2. versi **bawaan** aset (aset Composer: versi paket yang terpasang);
3. versi terbit yang **terbaru**.

Aset **tanpa versi** (misalnya gambar atau dokumen) menyimpan filenya langsung di `data/aset/<vendor>/<aplikasi>/`
dan bisa diubah kapan saja; browser hanya menyimpannya 5 menit. Alamat dari helper `aset()` untuk aset tanpa versi
memakai `?v=<waktu ubah file>`: bila nilai itu cocok dengan file sekarang, browser boleh menyimpannya setahun, karena
alamatnya ikut berubah begitu filenya berubah.

### Akses

- **Publik**: siapa pun bisa membuka filenya.
- **Wajib login**: hanya dilayani bila ada pemeriksa akses (layanan `PenjagaAkses`). Dashboard menyediakannya:
  pengunjung harus sedang login di website itu. Tanpa pemeriksa akses, aset wajib login tidak pernah dilayani (404).

### Keamanan

- Hanya jenis file tertentu yang disimpan dan dilayani (lihat `JenisFile`): css, js, gambar, font, pdf, audio, video,
  dan sejenisnya. File `.php`, `.phtml`, `.phar`, `.html`, dan file tersembunyi (`.htaccess`) selalu ditolak.
- Jalur file diperiksa: tidak bisa keluar dari folder aset (`..`, symlink), dan folder sistem NAS seperti `@eaDir`
  diabaikan.
- File SVG dilayani dengan `Content-Security-Policy: sandbox`, jadi skrip di dalamnya tidak dijalankan.
- File ZIP diperiksa seluruhnya sebelum dibongkar; bila ada satu file yang tidak diizinkan, tidak ada yang dibongkar.

## Pemasangan

1. Tambahkan paket ke `composer.local.json` di folder inti Dapur (atau pasang Dashboard 2.9, yang sudah membawanya):

   ```json
   { "require": { "adems/dapur-aset": "^1.4" } }
   ```

   lalu `composer update`.
2. Daftarkan modul di `config/modul.local.php` inti agar route `/aset/...` dan helper `aset()` berlaku untuk inti
   **dan semua website**:

   ```php
   return [
       AdeMS\Dapur\Asset\ConfigProvider::class,
       // ... modul lain, mis. AdeMS\Dapur\Dashboard\DashboardUtamaConfigProvider::class
   ];
   ```
3. Buat tabelnya: `php dapur pasang`.
4. Siapkan folder `data/aset/` di inti Dapur yang **bisa ditulis web server** (mis. grup web server, izin 2770),
   agar file bisa diunggah dari dashboard. Folder sementara unggahan berada di `data/cache/aset-unggah/`.

Ekstensi PHP `zip` diperlukan untuk membongkar file ZIP; tanpa itu file tetap bisa diunggah satu per satu.

## Memakai aset di template

```php
<link href="<?= $this->aset('adems/uang', 'css/uang.css') ?>" rel="stylesheet">
<!-- /aset/adems/uang/1.0.0/css/uang.css -->
```

Alamat yang dihasilkan selalu menyebut versinya, jadi saat website pindah versi, alamatnya ikut berubah dan browser
mengambil file baru. Argumen ketiga adalah alamat cadangan bila aset tidak dikenal atau belum punya versi terbit:

```php
<?= $this->aset('twbs/bootstrap', 'css/bootstrap.min.css', '/aset/bootstrap/css/bootstrap.min.css') ?>
```

Semua aset, termasuk aset Composer, dilayani lewat PHP agar aksesnya bisa diatur. File aset Composer dibaca langsung
dari folder paketnya di `vendor/`, tanpa disalin. Layout inti Dapur 2.11 memakai helper ini untuk Bootstrap; alamat
lama `/aset/bootstrap/...` tetap dilayani sampai Dapur 3.0.

## Aset dari modul (Composer)

Modul Dapur bisa membawa CSS/JS-nya sendiri. Nyatakan foldernya di `composer.json` modul:

```json
"extra": {
    "dapur": {
        "aset": { "adems/uang": "public" }
    }
}
```

Isi folder `public/` modul itu dilayani di `/aset/adems/uang/<versi paket>/...`.

Inti Dapur (paket root Composer) memakai cara yang sama untuk file tampilannya:

```json
"extra": { "dapur": { "aset": { "adems/dapur": "module/App/aset" } } }
```

Bedanya, aset dari `composer.json` inti **tidak berversi**, karena versi paket root tidak bisa diandalkan (di branch
tertulis `2.12.x-dev`, pada `composer create-project` bahkan `1.0.0+no-version-set`). Alamatnya
`/aset/adems/dapur/css/style.css?v=<waktu ubah file>`. Foldernya harus berada di dalam folder inti.

## Mencari berkas aset

Berkas bawaan tidak dikumpulkan di satu folder: aset inti ada di `module/App/aset/`, aset modul di folder `aset/`
paketnya (misalnya `vendor/adems/kabel/aset/`), dan hanya unggahan dari dashboard yang ada di `data/aset/`. Supaya
tidak perlu menebak, **folder tiap aset ditampilkan** di dua tempat:

- halaman **Aset** di dashboard utama: di bawah nama tiap aset, dan bisa dicari lewat kotak cari;
- terminal: `php dapur aset daftar` (kolom Folder) dan `php dapur aset info <vendor/aplikasi>`.

Folder ditulis relatif terhadap folder inti Dapur; folder di luar inti ditulis lengkap.

## Mengganti berkas bawaan

Jangan mengubah berkas di dalam `vendor/`: perubahan itu hilang saat paket diperbarui, dan berlaku untuk semua
website sekaligus. Untuk aset **berversi** dari paket (aset modul, Bootstrap), caranya lewat versi tambahan:

1. Buka aset itu di halaman Aset, buat **versi baru** dengan isi awal disalin dari versi bawaannya.
2. Ganti berkas yang diinginkan di versi baru itu (unggah berkas bernama sama), lalu **terbitkan**.
3. Pilih versi itu untuk website yang memerlukannya (bagian versi per website), atau jadikan versi bawaan aset.

Versi tambahan disimpan di `data/aset/<vendor>/<aplikasi>/<versi>/` dan berisi salinan **seluruh** berkas aset itu,
bukan hanya berkas yang diganti. Saat paketnya diperbarui, versi tambahan tidak ikut berubah: buat versi baru lagi
bila ingin membawa perubahan paket.

Aset inti (`adems/dapur`) tidak berversi, jadi cara di atas belum berlaku untuknya.

## Pengaturan

Pengaturan dasar ditulis di file konfigurasi (mis. `config/autoload/aset.local.php`) dan tidak bisa diubah dari
dashboard. Contoh lengkap dengan penjelasan ada di `config/aset.local.php.dist`:

```bash
cp vendor/adems/dapur-aset/config/aset.local.php.dist config/autoload/aset.local.php
```

Isinya:

```php
return [
    'aset' => [
        // Folder aset dari dashboard. Bawaan: <inti>/data/aset
        'folder' => '/path/ke/data/aset',
        // Aset terkunci dari folder mana pun di server.
        'aset' => [
            'adems/logo' => ['folder' => '/path/ke/logo', 'akses' => 'publik', 'berversi' => false],
        ],
        // Versi pilihan website ini (di config/autoload website); menang atas pilihan di dashboard.
        'versi' => ['twbs/bootstrap' => '5.3.8'],
        // Batas ukuran satu unggahan (sesudah ZIP dibongkar), dalam MB. Bawaan 100.
        'unggah_maks_mb' => 100,
    ],
];
```

Unggahan dari dashboard dikirim **bertahap** per 1 MB, jadi file yang lebih besar dari `upload_max_filesize` PHP tetap
bisa diunggah tanpa mengubah pengaturan server.

## Perintah

```text
vendor/bin/dapur-aset daftar
vendor/bin/dapur-aset info <vendor/aplikasi>
vendor/bin/dapur-aset terbitkan <vendor/aplikasi> <versi>
vendor/bin/dapur-aset riwayat [<vendor/aplikasi>] [--jumlah=20]
```

Tambahkan `--website=<domain>` untuk website tertentu (paket multi-website). Dengan inti Dapur 2.17 perintah yang sama
tersedia sebagai `php dapur aset ...`.

`daftar` menampilkan folder tempat berkas tiap aset berada; `info` menampilkan folder bawaan, folder unggahan, dan
folder tiap versi. Bila database belum diatur atau tidak terjangkau, aset bawaan tetap ditampilkan (aset dan versi
buatan dashboard tidak).

## Tabel

| Tabel | Isi |
|---|---|
| `asset` | aset dari dashboard: nama, berversi, akses, aktif, versi bawaan, keterangan |
| `asset_versi` | versi unggahan dan waktu terbitnya |
| `asset_website` | versi pilihan tiap website |
| `asset_riwayat` | catatan perubahan (siapa, apa, kapan) |

Nama tabel mengikuti awalan instalasi (`'database' => ['awalan_tabel' => ...]`).

## Alamat lama

Alamat dari masa sebelum modul aset tetap dilayani sampai Dapur 3.0:

| Alamat lama | Dilayani dari |
|---|---|
| `/aset/bootstrap/...` | `twbs/bootstrap` (versi yang dipakai website) |
| `/aset/bootstrap/font/...` | `twbs/bootstrap-icons` |
| `/aset/dapur/css/...`, `/aset/dapur/js/...`, `/aset/dapur/img/...` | `adems/dapur` |
| `/aset/adems/img/favicon.ico` | `adems/dapur/img/favicon.ico` |

## Pemeriksaan server

Dengan [adems/dapur-database](https://github.com/AdeMS/dapur-database) 1.3 dan Dapur AdeMS 2.15, perintah
`php dapur periksa` ikut memeriksa Aset:

- folder aset dari dashboard (`data/aset/`) bisa ditulis web server, atau bisa dibuat saat dibutuhkan;
- ekstensi PHP zip ada (tanpa zip, aset tetap bisa diunggah file satu per satu);
- tidak ada folder (atau symlink) `public/aset` yang menutupi alamat `/aset`. Web server menyajikan folder di folder
  publik secara langsung, jadi folder bernama `aset` di sana membuat halaman beralamat `/aset` (halaman Aset di
  dashboard, daftar aset milik modul) dijawab 301 lalu 403. Yang diperiksa `public/` milik website bila website itu
  berfolder sendiri, selain itu `public/` inti. Sarannya menyebut cara membuangnya;
- folder aset dari pengaturan (`'aset' => ['aset' => ...]`) ada dan bisa dibaca web server;
- versi yang dipilih di pengaturan website (`'aset' => ['versi' => ...]`) ada dan sudah terbit, dan tidak ada aset
  aktif yang belum punya versi terbit.

## Memperbarui dari 1.3

Mulai 1.4 paket ini bernama **`adems/dapur-aset`** (dulu `adems/dapur-asset`; repo GitHub juga pindah ke
[AdeMS/dapur-aset](https://github.com/AdeMS/dapur-aset)). Paket baru menyatakan `replace` untuk nama lama, jadi modul
lain yang masih meminta `adems/dapur-asset` tetap terpenuhi. Yang tidak berubah: namespace `AdeMS\Dapur\Asset`,
nama modul `asset` di `php dapur pasang`, tabel, folder `data/aset/`, kunci pengaturan `'aset'`, dan alamat
`/aset/...`.

- Bila `composer.local.json` menulis `"adems/dapur-asset"` langsung, ganti menjadi `"adems/dapur-aset": "^1.4"`, lalu
  `composer update "adems/*"`. Bila paket ini terbawa Dashboard, cukup perbarui Dashboard.
- Paket kini terpasang di `vendor/adems/dapur-aset/` (folder lama dihapus Composer).
- Perintah baru `vendor/bin/dapur-aset`; nama lama `vendor/bin/dapur-asset` tetap tersedia sampai 2.0.
- Tidak ada perubahan tabel.

## Memperbarui dari 1.2

Tidak ada perubahan tabel. Butuh `adems/dapur-database` ^1.3 (`composer update "adems/*"`).

## Memperbarui dari 1.0

Versi 1.1 mengenal aset milik inti Dapur (`adems/dapur`) dan dibutuhkan oleh Dapur 2.12 (inti menolak dapur-asset 1.0
lewat `conflict`). Perbarui keduanya bersama, lalu `composer update`; tidak ada perubahan tabel.

## Memperbarui dari 0.1

Versi 0.1 hanya melayani `data/aset/<vendor>/<file>` tanpa pengelolaan. Mulai 1.0 alamatnya
`/aset/<vendor>/<aplikasi>/...`, aset harus terdaftar (dashboard, file konfigurasi, atau Composer), dan namespace-nya
`AdeMS\Dapur\Asset`. Pindahkan file lama ke aset baru lewat dashboard.

## Uji

```bash
composer install
composer test
```

## Lisensi

BSD-3-Clause. Lihat [LICENSE.md](LICENSE.md).

## Memperbarui dari 1.4 ke 1.5

Versi 1.5 mengganti kata "asset" menjadi "aset" di semua nama yang terlihat pemakai. Nama lama tetap diterima, jadi
tidak ada yang wajib diubah saat memperbarui:

| Hal | Sejak 1.5 | Nama lama (masih berjalan) |
|---|---|---|
| Alamat di browser | `/aset/<vendor>/<aplikasi>/...` | `/asset/...` |
| Folder unggahan | `data/aset/` | `data/asset/`, dipakai selama `data/aset/` belum ada |
| Kunci pengaturan | `'aset' => [...]` | `'asset' => [...]` |
| Kunci `composer.json` modul | `extra.dapur.aset` | `extra.dapur.asset` |
| Contoh pengaturan | `config/aset.local.php.dist` | `config/asset.local.php.dist` (dihapus) |

Helper `aset()` kini menghasilkan alamat `/aset/...`. Untuk memindahkan folder unggahan, cukup ganti namanya
(`mv data/asset data/aset`) dengan pemilik dan izin yang sama. Nama tabel, nama modul `asset` di `php dapur pasang`,
dan namespace PHP tidak berubah. Alamat berkas memerlukan sedikitnya dua bagian sesudah `/aset/` (`<vendor>/<sisa>`),
supaya halaman modul seperti `/aset/<kode>` tidak tertangkap.
