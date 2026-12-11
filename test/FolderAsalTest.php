<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Asset\Test;

use AdeMS\Dapur\Asset\Aset;
use AdeMS\Dapur\Asset\Lingkup;
use AdeMS\Dapur\Asset\Versi;
use PHPUnit\Framework\TestCase;

/** Folder asal aset (tempat berkas bawaannya berada) dan cara menampilkannya. */
final class FolderAsalTest extends TestCase
{
    public function testAsetPaketBerversiMenunjukFolderDiPaket(): void
    {
        $aset = new Aset('adems/kabel', Aset::SUMBER_COMPOSER, null, true, Aset::PUBLIK, true, '1.0.0', '', '/inti/data/aset/adems/kabel', [
            '2.0.0' => new Versi('2.0.0', '/inti/data/aset/adems/kabel/2.0.0', Aset::SUMBER_DATABASE, true),
            '1.0.0' => new Versi('1.0.0', '/inti/vendor/adems/kabel/aset', Aset::SUMBER_COMPOSER, true),
        ], 'adems/kabel');

        self::assertSame('/inti/vendor/adems/kabel/aset', $aset->folderAsal());
        self::assertSame('/inti/data/aset/adems/kabel', $aset->folder);
    }

    public function testAsetLainMemakaiFoldernyaSendiri(): void
    {
        $inti = new Aset('adems/dapur', Aset::SUMBER_COMPOSER, null, false, Aset::PUBLIK, true, null, '', '/inti/module/App/aset', [], 'adems/dapur');
        $buatan = new Aset('adems/logo', Aset::SUMBER_DATABASE, 3, false, Aset::PUBLIK, true, null, '', '/inti/data/aset/adems/logo');

        self::assertSame('/inti/module/App/aset', $inti->folderAsal());
        self::assertSame('/inti/data/aset/adems/logo', $buatan->folderAsal());
    }

    public function testJalurDitampilkanRelatifTerhadapInti(): void
    {
        self::assertSame('vendor/adems/kabel/aset', Lingkup::jalurTampil('/inti/vendor/adems/kabel/aset', '/inti'));
        self::assertSame('module/App/aset', Lingkup::jalurTampil('/inti/module/App/aset/', '/inti/'));
        self::assertSame('.', Lingkup::jalurTampil('/inti', '/inti'));
        // Folder di luar inti (mis. folder di file konfigurasi) ditulis lengkap; nama yang hanya berawalan sama bukan di dalam inti.
        self::assertSame('/path/ke/logo', Lingkup::jalurTampil('/path/ke/logo', '/inti'));
        self::assertSame('/inti-lain/aset', Lingkup::jalurTampil('/inti-lain/aset', '/inti'));
    }
}
