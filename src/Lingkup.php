<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Asset;

use AdeMS\Dapur\MultiWebsite\Website;
use Composer\InstalledVersions;

/** Website yang sedang dilayani: 'dashboard' untuk inti Dapur, atau nama domain website (paket multi-website). */
final class Lingkup
{
    public const UTAMA = 'dashboard';

    public static function sekarang(): string
    {
        return (class_exists(Website::class) ? Website::aktif()?->host : null) ?? self::UTAMA;
    }

    public static function folderInti(): string
    {
        $folder = InstalledVersions::getRootPackage()['install_path'];

        return rtrim((string) (realpath($folder) ?: $folder), '/');
    }

    /**
     * Jalur folder untuk ditampilkan: relatif terhadap folder inti bila ada di dalamnya (vendor/adems/kabel/aset),
     * selain itu jalur lengkapnya (folder di file konfigurasi, atau paket yang dipasang sebagai tautan ke folder lain).
     */
    public static function jalurTampil(string $folder, ?string $folderInti = null): string
    {
        $inti   = rtrim($folderInti ?? self::folderInti(), '/');
        $folder = rtrim($folder, '/');
        foreach ([$folder, (string) realpath($folder)] as $f) {
            if ($f !== '' && str_starts_with($f . '/', $inti . '/')) {
                return ltrim(substr($f, strlen($inti)), '/') ?: '.';
            }
        }

        return $folder;
    }
}
