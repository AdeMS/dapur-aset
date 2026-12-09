<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Asset\Test;

use AdeMS\Dapur\Asset\Pengaturan;
use PHPUnit\Framework\TestCase;

/** Nama sebelum 1.5 ("asset") tetap diterima: kunci pengaturan dan folder unggahan. */
final class NamaLamaTest extends TestCase
{
    private string $inti;

    protected function setUp(): void
    {
        $this->inti = sys_get_temp_dir() . '/aset-lama-' . bin2hex(random_bytes(6));
        mkdir($this->inti . '/data', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (['/data/asset', '/data/aset', '/data', ''] as $f) {
            @rmdir($this->inti . $f);
        }
    }

    public function testFolderBawaan(): void
    {
        // Instalasi baru: data/aset.
        self::assertSame($this->inti . '/data/aset', (new Pengaturan([], $this->inti))->folder);

        // Instalasi lama yang hanya punya data/asset tetap memakainya.
        mkdir($this->inti . '/data/asset');
        self::assertSame($this->inti . '/data/asset', (new Pengaturan([], $this->inti))->folder);

        // Begitu data/aset ada (sudah dipindah), folder baru yang dipakai.
        mkdir($this->inti . '/data/aset');
        self::assertSame($this->inti . '/data/aset', (new Pengaturan([], $this->inti))->folder);
    }

    public function testKunciLamaDibacaDanKunciBaruMenang(): void
    {
        $lama = Pengaturan::dariConfig(['asset' => ['folder' => '/path/ke/lama', 'unggah_maks_mb' => 7]], $this->inti);
        self::assertSame('/path/ke/lama', $lama->folder);
        self::assertSame(7 * 1024 * 1024, $lama->unggahMaks);

        $baru = Pengaturan::dariConfig([
            'asset' => ['folder' => '/path/ke/lama', 'unggah_maks_mb' => 7],
            'aset'  => ['folder' => '/path/ke/baru'],
        ], $this->inti);
        self::assertSame('/path/ke/baru', $baru->folder);
        self::assertSame(7 * 1024 * 1024, $baru->unggahMaks);
    }
}
