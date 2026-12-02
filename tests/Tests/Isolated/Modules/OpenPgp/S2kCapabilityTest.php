<?php

/**
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/OpenPgpTestAutoload.php';
}

namespace OpenEMR\Tests\Isolated\Modules\OpenPgp {

    use OpenEMR\Modules\OpenPgp\Crypto\S2kCapability;
    use OpenEMR\Modules\OpenPgp\Crypto\S2kMethod;
    use PHPUnit\Framework\Attributes\Group;
    use PHPUnit\Framework\TestCase;

    #[Group('isolated')]
    final class S2kCapabilityTest extends TestCase
    {
        public function testDefaultIsInteroperableIteratedSalted(): void
        {
            $cap = new S2kCapability();
            $this->assertSame(S2kMethod::IteratedSaltedMax, $cap->defaultMethod());
            $args = $cap->symmetricEncryptArgs(S2kMethod::IteratedSaltedMax);
            $this->assertContains('--cipher-algo', $args);
            $this->assertContains('AES256', $args);
            $this->assertContains('--s2k-count', $args);
            $this->assertContains('65011712', $args);
            $this->assertNotContains('--force-aead', $args);
        }

        public function testResolveIgnoresArgon2UnlessSettingOn(): void
        {
            $gpg = TestKeyFactory::gpgOrSkip();
            $cap = new S2kCapability();
            $method = $cap->resolve($gpg, preferArgon2ForModernGnuPgRecipients: false);
            $this->assertSame(S2kMethod::IteratedSaltedMax, $method);
            fwrite(STDERR, "\nS2kCapability default resolve: " . $method->value . "\n");
        }

        public function testResolveMaySelectArgon2WhenSettingOnAndSupported(): void
        {
            $gpg = TestKeyFactory::gpgOrSkip();
            $cap = new S2kCapability();
            $method = $cap->resolve($gpg, preferArgon2ForModernGnuPgRecipients: true);
            fwrite(STDERR, "\nS2kCapability AEAD opt-in resolve: " . $method->value
                . ' supportsArgon2=' . ($cap->supportsArgon2($gpg) ? 'yes' : 'no') . "\n");
            if ($cap->supportsArgon2($gpg)) {
                $this->assertSame(S2kMethod::Argon2, $method);
                $this->assertContains('--force-aead', $cap->symmetricEncryptArgs($method));
            } else {
                $this->assertSame(S2kMethod::IteratedSaltedMax, $method);
            }
        }

        public function testArgon2AndDefaultArgsDiffer(): void
        {
            $cap = new S2kCapability();
            $this->assertNotSame(
                $cap->symmetricEncryptArgs(S2kMethod::Argon2),
                $cap->symmetricEncryptArgs(S2kMethod::IteratedSaltedMax),
            );
        }
    }
}
