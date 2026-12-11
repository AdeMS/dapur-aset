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

    /**
     * @param list<string> $folderConfig
     * @return array<string, string> uraian => status (ditambah " | saran" bila $denganSaran)
     */
    private function periksa(?string $website = null, array $folderConfig = [], bool $denganSaran = false): array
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
        $k = new KonteksPeriksa($this->b->folder, $website, $folderConfig, $this->b->folder . '/data', (int) filegroup($this->b->folder), 'uji', 'uji', [], $c);

        $hasil = [];
        foreach ((new PemeriksaanAset())->periksa($k) as $h) {
            self::assertInstanceOf(Hasil::class, $h);
            $hasil[$h->uraian] = $denganSaran ? $h->status . ' | ' . ($h->saran ?? '') : $h->status;
        }

        return $hasil;
    }

    public function testFolderZipDanVersi(): void
    {
        chmod($this->b->folder . '/data/aset', 02770);
        $hasil = $this->periksa();
        self::assertSame(Hasil::OK, $hasil[array_key_first($hasil)], 'folder aset bisa ditulis');
        self::assertStringStartsWith('data/aset/ (aset dari dashboard)', array_key_first($hasil));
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

        $this->b->file('data/aset/adems/uji/1.0.0/gaya.css', 'body{}');
        $kelola->terbitkan('adems/uji', '1.0.0');
        $this->b->config = ['versi' => ['adems/uji' => '1.0.0']];
        self::assertSame(Hasil::OK, $this->periksa()['1 aset terdaftar, semua versi yang dipakai sudah terbit']);
    }

    /** Folder "aset" di folder publik menutupi halaman beralamat /aset; modul aset tidak membutuhkannya. */
    public function testFolderAsetDiFolderPublik(): void
    {
        $inti = $this->b->folder;
        self::assertSame(Hasil::OK, $this->periksa()['tidak ada folder public/aset yang menutupi alamat /aset']);

        $pesan = 'Folder public/aset ada. Web server menyajikannya untuk alamat /aset, sehingga halaman beralamat /aset (mis. halaman Aset di dashboard) tidak bisa dibuka (301 lalu 403).';

        // Kosong (hanya .gitkeep, seperti bawaan Dapur 2.17.0): cukup setup-bootstrap.
        mkdir($inti . '/public/aset', 0775, true);
        touch($inti . '/public/aset/.gitkeep');
        self::assertSame(Hasil::PERINGATAN . ' | composer setup-bootstrap   (folder kosong itu dihapus)', $this->periksa(denganSaran: true)[$pesan]);

        // Berisi salinan: modul aset perlu diaktifkan di inti supaya salinan itu tidak dipakai lagi.
        mkdir($inti . '/public/aset/bootstrap');
        self::assertStringContainsString('php dapur modul aktifkan aset', $this->periksa(denganSaran: true)[$pesan]);

        // Website yang menumpang di public/ inti (config di dalam inti) ikut terkena folder yang sama.
        $terpusat = $inti . '/config/website/contoh.com';
        self::assertArrayHasKey($pesan, $this->periksa('contoh.com', [$inti . '/config', $inti . '/config/autoload', $terpusat, $terpusat . '/autoload']));

        // Website berfolder sendiri: yang diperiksa folder publiknya sendiri, bukan milik inti.
        $situs = dirname($inti) . '/' . basename($inti) . '-situs';
        mkdir($situs . '/config', 0775, true);
        mkdir($situs . '/public', 0775, true);
        try {
            $folderConfig = [$inti . '/config', $inti . '/config/autoload', $situs . '/config', $situs . '/config/autoload'];
            self::assertSame(Hasil::OK, $this->periksa('toko.contoh.com', $folderConfig)["tidak ada folder {$situs}/public/aset yang menutupi alamat /aset"]);

            symlink($inti . '/public/aset', $situs . '/public/aset');
            $hasil = $this->periksa('toko.contoh.com', $folderConfig, true);
            self::assertSame(Hasil::PERINGATAN . " | rm {$situs}/public/aset   (symlink itu tidak diperlukan lagi)", $hasil[str_replace('public/aset ada', "{$situs}/public/aset ada", $pesan)]);
        } finally {
            @unlink($situs . '/public/aset');
            @rmdir($situs . '/public');
            @rmdir($situs . '/config');
            @rmdir($situs);
        }
    }
}
