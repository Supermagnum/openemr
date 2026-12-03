<?php

/**
 * Zip archive of manifest.json + payload files (unsigned cleartext inner package).
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace OpenEMR\Modules\OpenPgp\Transfer;

use OpenEMR\Modules\OpenPgp\Exception\OpenPgpCryptoException;
use ZipArchive;

final class TransferInnerArchive
{
    /**
     * @param list<TransferFile> $files
     */
    public function build(array $files): string
    {
        $manifest = TransferManifest::fromFiles($files);
        $tmp = tempnam(sys_get_temp_dir(), 'oe-xfer-');
        if ($tmp === false) {
            throw new OpenPgpCryptoException('OpenPGP operation failed: temp archive');
        }
        $zipPath = $tmp . '.zip';
        @unlink($tmp);
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new OpenPgpCryptoException('OpenPGP operation failed: open archive');
        }
        $zip->addFromString('manifest.json', $manifest->toJson());
        foreach ($files as $file) {
            $zip->addFromString($file->path, $file->contents);
        }
        $zip->close();
        $bytes = file_get_contents($zipPath);
        @unlink($zipPath);
        if ($bytes === false || $bytes === '') {
            throw new OpenPgpCryptoException('OpenPGP operation failed: read archive');
        }
        return $bytes;
    }

    /**
     * @return array{manifest: TransferManifest, files: array<string, string>}
     */
    public function parse(string $zipBytes): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'oe-xfer-');
        if ($tmp === false) {
            throw new OpenPgpCryptoException('OpenPGP operation failed: temp archive');
        }
        $zipPath = $tmp . '.zip';
        @unlink($tmp);
        if (file_put_contents($zipPath, $zipBytes) === false) {
            throw new OpenPgpCryptoException('OpenPGP operation failed: write archive');
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            @unlink($zipPath);
            throw new OpenPgpCryptoException('OpenPGP operation failed: open archive');
        }
        $manifestJson = $zip->getFromName('manifest.json');
        if ($manifestJson === false) {
            $zip->close();
            @unlink($zipPath);
            throw new OpenPgpCryptoException('OpenPGP operation failed: missing manifest');
        }
        $manifest = TransferManifest::fromJson($manifestJson);
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!is_string($name) || $name === '' || $name === 'manifest.json' || str_ends_with($name, '/')) {
                continue;
            }
            $contents = $zip->getFromIndex($i);
            if ($contents === false) {
                $zip->close();
                @unlink($zipPath);
                throw new OpenPgpCryptoException('OpenPGP operation failed: read archive entry');
            }
            $files[$name] = $contents;
        }
        $zip->close();
        @unlink($zipPath);
        return ['manifest' => $manifest, 'files' => $files];
    }
}
