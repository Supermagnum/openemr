<?php

/**
 * Passphrase-based (--symmetric) OpenPGP encryption via gpg.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace OpenEMR\Modules\OpenPgp\Crypto;

use OpenEMR\Modules\OpenPgp\Exception\OpenPgpCryptoException;
use Throwable;

final class SymmetricEncryptor
{
    public function __construct(
        private readonly string $gpgBinary,
        private readonly S2kCapability $s2k = new S2kCapability(),
    ) {
    }

    /**
     * Encrypt $plaintext with a passphrase using the given S2K method.
     *
     * @throws OpenPgpCryptoException
     */
    public function encrypt(string $plaintext, string $passphrase, S2kMethod $method): string
    {
        $home = GpgHome::createTemporary();
        try {
            $inFile = $home->path . '/plain.bin';
            if (file_put_contents($inFile, $plaintext) === false) {
                throw new OpenPgpCryptoException('OpenPGP operation failed: write plaintext');
            }
            $args = [
                '--batch',
                '--yes',
                '--symmetric',
                '--armor',
                '--pinentry-mode', 'loopback',
                '--passphrase-fd', '0',
                ...$this->s2k->symmetricEncryptArgs($method),
                '--output', '-',
                $inFile,
            ];
            [$code, $stdout, $stderr] = $home->run($this->gpgBinary, $args, $passphrase . "\n");
            if ($code !== 0 || $stdout === '') {
                throw new OpenPgpCryptoException('OpenPGP operation failed: gpg symmetric encrypt');
            }
            return $stdout;
        } catch (OpenPgpCryptoException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw OpenPgpCryptoException::fromThrowable($e, 'gpg symmetric encrypt');
        } finally {
            $home->destroy();
        }
    }
}
