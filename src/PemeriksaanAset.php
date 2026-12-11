<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Asset;

use AdeMS\Dapur\Database\Periksa\FolderData;
use AdeMS\Dapur\Database\Periksa\Hasil;
use AdeMS\Dapur\Database\Periksa\IzinBerkas;
use AdeMS\Dapur\Database\Periksa\KonteksPeriksa;
use AdeMS\Dapur\Database\Periksa\Pemeriksaan;
use Throwable;

/**
 * Pemeriksaan Aset untuk `php dapur periksa` (adems/dapur-database 1.3): folder aset unggahan bisa ditulis web server,
 * ekstensi zip untuk unggah ZIP, tidak ada folder "aset" di folder publik yang menutupi alamat /aset, folder aset dari
 * pengaturan bisa dibaca web server, dan versi yang dipilih di pengaturan website memang sudah terbit. Hanya membaca.
 */
final class PemeriksaanAset implements Pemeriksaan
{
    public const BAGIAN = 'Aset';

    public function periksa(KonteksPeriksa $k): iterable
    {
        $c = $k->container;
        if ($c === null || ! $c->has(Pengaturan::class)) {
            return;
        }
        $atur = $c->get(Pengaturan::class);

        yield FolderData::periksa($k, self::BAGIAN, $atur->folder, false, 'aset dari dashboard');

        yield class_exists(\ZipArchive::class)
            ? Hasil::ok(self::BAGIAN, 'ekstensi zip ada (unggah aset dalam ZIP bisa dipakai)')
            : Hasil::peringatan(self::BAGIAN, 'Ekstensi PHP zip tidak ada; aset tidak bisa diunggah dalam bentuk ZIP (file satu per satu tetap bisa).', 'pasang ekstensi zip untuk PHP web server');

        yield $this->folderPublik($k);

        // Aset dari pengaturan ('aset' => ['aset' => ...]): folder harus ada dan bisa dibaca web server.
        foreach ($atur->asetTerkunci as $nama => $isi) {
            $folder = $isi['folder'];
            if (! is_dir($folder)) {
                yield Hasil::gagal(self::BAGIAN, "Folder aset {$nama} tidak ada: {$k->pendek($folder)}", "periksa 'aset' => ['aset' => ['{$nama}' => ['folder' => ...]]]");
            } elseif ($k->grupWeb !== null && ! IzinBerkas::folderDibacaGrup($folder, $k->grupWeb)) {
                $f = $k->pendek($folder);
                yield Hasil::gagal(self::BAGIAN, "Folder aset {$nama} tidak bisa dibaca web server ({$f}, izin " . IzinBerkas::teks($folder) . ').', "chgrp -R {$k->namaGrupWeb} {$f} && chmod -R g+rX {$f}");
            }
        }

        if (! $c->has(Katalog::class)) {
            return;
        }
        try {
            $semua = $c->get(Katalog::class)->semua();
        } catch (Throwable $e) {
            yield Hasil::gagal(self::BAGIAN, 'Daftar aset tidak bisa dibaca: ' . trim((string) preg_replace('/\s+/', ' ', $e->getMessage())));

            return;
        }

        // Versi pilihan di pengaturan website ('aset' => ['versi' => ...]) yang tidak ada atau belum terbit.
        $salah = 0;
        foreach ($atur->versiWebsite as $nama => $versi) {
            $aset = $semua[$nama] ?? null;
            if ($aset === null) {
                $salah++;
                yield Hasil::peringatan(self::BAGIAN, "Pengaturan versi menyebut aset {$nama}, tetapi aset itu tidak ada.", "periksa 'aset' => ['versi' => ['{$nama}' => ...]]");
            } elseif ($aset->berversi && ! $aset->adaVersiTerbit($versi)) {
                $salah++;
                $pakai = $c->get(Katalog::class)->versiUntuk($aset);
                yield Hasil::peringatan(
                    self::BAGIAN,
                    "Versi {$versi} aset {$nama} di pengaturan belum terbit; yang dipakai " . ($pakai ?? 'tidak ada') . '.',
                    "terbitkan versi itu di dashboard (halaman Aset) atau ubah 'aset' => ['versi' => ['{$nama}' => ...]]",
                );
            }
        }

        $tanpaVersi = array_filter($semua, static fn (Aset $a): bool => $a->aktif && $a->berversi && $a->versiTerbit() === []);
        if ($tanpaVersi !== []) {
            yield Hasil::peringatan(
                self::BAGIAN,
                count($tanpaVersi) . ' aset aktif belum punya versi terbit (' . implode(', ', array_keys($tanpaVersi)) . '); alamatnya menjawab 404.',
                'terbitkan versinya di dashboard (halaman Aset)',
            );
        } elseif ($salah === 0) {
            yield Hasil::ok(self::BAGIAN, count($semua) . ' aset terdaftar, semua versi yang dipakai sudah terbit');
        }
    }

    /**
     * Web server menyajikan folder yang ada di folder publik secara langsung. Folder (atau symlink) bernama "aset" di
     * sana menutupi halaman beralamat /aset (halaman Aset di dashboard, daftar aset milik modul): alamat itu dijawab
     * 301 lalu 403 dan tidak pernah sampai ke Dapur. Dengan modul aset, berkas /aset/... dilayani lewat PHP, jadi
     * folder itu tidak diperlukan.
     *
     * Folder publik yang diperiksa: milik website bila website itu punya folder sendiri (mode folder domain), selain
     * itu public/ milik inti (inti sendiri dan website yang menumpang di sana).
     */
    private function folderPublik(KonteksPeriksa $k): Hasil
    {
        $inti   = rtrim($k->folderInti, '/');
        $publik = $inti . '/public';
        if ($k->website !== null) {
            foreach ($k->folderConfig as $folder) {
                if (basename($folder) === 'config' && ! str_starts_with($folder . '/', $inti . '/')) {
                    $publik = dirname($folder) . '/public';
                }
            }
        }

        $aset = $publik . '/aset';
        if (! is_dir($aset) && ! is_link($aset)) {
            return Hasil::ok(self::BAGIAN, 'tidak ada folder ' . $k->pendek($aset) . ' yang menutupi alamat /aset');
        }

        $f     = $k->pendek($aset);
        $isi   = is_link($aset) ? [] : array_values(array_diff(scandir($aset) ?: [], ['.', '..', '.gitkeep']));
        $saran = match (true) {
            is_link($aset)                   => "rm {$f}   (symlink itu tidak diperlukan lagi)",
            $publik !== $inti . '/public'    => $isi === [] ? "rm -r {$f}" : "pindahkan isi {$f} (mis. menjadi aset lewat halaman Aset), lalu hapus foldernya",
            $isi === []                      => 'composer setup-bootstrap   (folder kosong itu dihapus)',
            default                          => 'bila isinya salinan Bootstrap dan file inti: php dapur modul aktifkan aset, lalu composer setup-bootstrap; berkas lain dipindahkan dulu',
        };

        return Hasil::peringatan(
            self::BAGIAN,
            "Folder {$f} ada. Web server menyajikannya untuk alamat /aset, sehingga halaman beralamat /aset (mis. halaman Aset di dashboard) tidak bisa dibuka (301 lalu 403).",
            $saran,
        );
    }
}
