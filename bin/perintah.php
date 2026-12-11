<?php

/**
 * Isi perintah modul aset Dapur AdeMS, dipanggil bin/dapur-aset (dan nama lama bin/dapur-asset).
 * Jalankan dari folder inti:
 *
 *   vendor/bin/dapur-aset daftar
 *   vendor/bin/dapur-aset info <vendor/aplikasi>
 *   vendor/bin/dapur-aset terbitkan <vendor/aplikasi> <versi>
 *   vendor/bin/dapur-aset riwayat [<vendor/aplikasi>] [--jumlah=20]
 */

declare(strict_types=1);

use AdeMS\Dapur\Asset\AsetComposer;
use AdeMS\Dapur\Asset\DaftarAset;
use AdeMS\Dapur\Asset\Katalog;
use AdeMS\Dapur\Asset\KelolaAset;
use AdeMS\Dapur\Asset\Lingkup;
use AdeMS\Dapur\Asset\PabrikLayanan;
use AdeMS\Dapur\Asset\Pengaturan;
use AdeMS\Dapur\Asset\Perintah;
use Laminas\Db\Adapter\Adapter;

require $GLOBALS['_composer_autoload_path'] ?? dirname(__DIR__, 3) . '/autoload.php';

try {
    chdir(Lingkup::folderInti());

    $container = require 'config/container.php';
    try {
        $katalog = PabrikLayanan::katalog($container);
        $daftar  = $container->has(Adapter::class) && $container->has(DaftarAset::class) ? $container->get(DaftarAset::class) : null;
    } catch (Throwable $e) {
        // Database belum diatur atau tidak terjangkau: aset bawaan (paket Composer, file konfigurasi) tetap bisa
        // ditampilkan; yang tidak tampil hanya aset dan versi buatan dashboard.
        fwrite(STDERR, 'Catatan: database tidak bisa dipakai, jadi aset dan versi dari dashboard tidak ditampilkan.' . PHP_EOL . PHP_EOL);
        $katalog = new Katalog($container->get(Pengaturan::class), new AsetComposer(), null, Lingkup::sekarang());
        $daftar  = null;
    }
    $kelola    = $daftar !== null && $daftar->tersedia()
        ? new KelolaAset($katalog, $daftar, $container->get(Pengaturan::class), null, Perintah::pelakuTerminal())
        : null;

    exit((new Perintah($katalog, $kelola, $daftar))->jalankan(array_values(array_slice($argv, 1))));
} catch (Throwable $e) {
    while ($e->getPrevious() !== null) {
        $e = $e->getPrevious();
    }

    fwrite(STDERR, 'Gagal: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
