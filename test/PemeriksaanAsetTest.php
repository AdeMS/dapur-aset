<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Asset\Test;

use AdeMS\Dapur\Asset\Aset;
use AdeMS\Dapur\Asset\Katalog;
use AdeMS\Dapur\Asset\PemeriksaanAset;
use AdeMS\Dapur\Asset\Pengaturan;
use AdeMS\Dapur\Database\Periksa\Hasil;
use AdeMS\Dapur\Database\Periksa\KonteksPeriksa;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/** `php dapur periksa`: folder aset, ekstensi zip, folder aset dari pengaturan, dan versi yang belum terbit. */
final class PemeriksaanAsetTest extends TestCase
{
    private Bantu $b;

    protected function setUp(): void
    {
        $this->b = new Bantu();
    }

    protected function tearDown(): void
    {
        $this->b->hapus();
    }

    /** @return array<string, string> uraian => status */
    private function periksa(): array
    {
        $layanan = [Pengaturan::class => $this->b->pengaturan(), Katalog::class => $this->b->katalog()];
        $c = new class ($layanan) implements ContainerInterface {
            /** @param array<string, object> $l */
            public function __construct(private array $l)
            {
            }

            public function get(string $id): mixed
            {
                return $this->l[$id];
            }

            public function has(string $id): bool
            {
                return isset($this->l[$id]);
            }
        };
        $k = new KonteksPeriksa($this->b->folder, null, [], $this->b->folder . '/data', (int) filegroup($this->b->folder), 'uji', 'uji', [], $c);

        $hasil = [];
        foreach ((new PemeriksaanAset())->periksa($k) as $h) {
            self::assertInstanceOf(Hasil::class, $h);
            $hasil[$h->uraian] = $h->status;
        }

        return $hasil;
    }

    public function testFolderZipDanVersi(): void
    {
        chmod($this->b->folder . '/data/asset', 02770);
        $hasil = $this->periksa();
        self::assertSame(Hasil::OK, $hasil[array_key_first($hasil)], 'folder aset bisa ditulis');
        self::assertStringStartsWith('data/asset/ (aset dari dashboard)', array_key_first($hasil));
        self::assertContains(class_exists(\ZipArchive::class) ? Hasil::OK : Hasil::PERINGATAN, $hasil);
        self::assertSame(Hasil::OK, $hasil['0 aset terdaftar, semua versi yang dipakai sudah terbit']);

        // Aset berversi tanpa versi terbit, dan versi pilihan pengaturan yang belum terbit.
        $kelola = $this->b->kelola();
        $kelola->tambah('adems/uji', true, Aset::PUBLIK);
        $kelola->tambahVersi('adems/uji', '1.0.0');
        $this->b->config = ['versi' => ['adems/uji' => '1.0.0', 'adems/hilang' => '2.0.0'], 'aset' => ['adems/tetap' => ['folder' => $this->b->folder . '/tidak-ada']]];
        $hasil = $this->periksa();
        self::assertSame(Hasil::PERINGATAN, $hasil['Versi 1.0.0 aset adems/uji di pengaturan belum terbit; yang dipakai tidak ada.']);
        self::assertSame(Hasil::PERINGATAN, $hasil['Pengaturan versi menyebut aset adems/hilang, tetapi aset itu tidak ada.']);
        self::assertSame(Hasil::GAGAL, $hasil['Folder aset adems/tetap tidak ada: tidak-ada']);
        self::assertSame(Hasil::PERINGATAN, $hasil['1 aset aktif belum punya versi terbit (adems/uji); alamatnya menjawab 404.']);

        $this->b->file('data/asset/adems/uji/1.0.0/gaya.css', 'body{}');
        $kelola->terbitkan('adems/uji', '1.0.0');
        $this->b->config = ['versi' => ['adems/uji' => '1.0.0']];
        self::assertSame(Hasil::OK, $this->periksa()['1 aset terdaftar, semua versi yang dipakai sudah terbit']);
    }
}
