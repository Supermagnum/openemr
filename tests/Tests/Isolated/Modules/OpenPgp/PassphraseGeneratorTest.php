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

    use OpenEMR\Modules\OpenPgp\Exception\OpenPgpCryptoException;
    use OpenEMR\Modules\OpenPgp\Passphrase\PassphraseGenerator;
    use OpenEMR\Modules\OpenPgp\Passphrase\PassphraseLanguage;
    use OpenEMR\Modules\OpenPgp\Passphrase\PassphraseLanguageCatalog;
    use OpenEMR\Modules\OpenPgp\Passphrase\WordList;
    use PHPUnit\Framework\Attributes\Group;
    use PHPUnit\Framework\TestCase;

    #[Group('isolated')]
    final class PassphraseGeneratorTest extends TestCase
    {
        private static function wordlistsDir(): string
        {
            return dirname(__DIR__, 5) . '/interface/modules/custom_modules/oe-module-openpgp/wordlists';
        }

        private static function moduleRoot(): string
        {
            return dirname(__DIR__, 5) . '/interface/modules/custom_modules/oe-module-openpgp';
        }

        public function testEnglishMeetsEntropyGateAndUsesFourWords(): void
        {
            $list = WordList::fromFile(self::wordlistsDir() . '/en.txt');
            $this->assertGreaterThanOrEqual(WordList::MIN_WORDS_FOR_ENTROPY, $list->count());
            $this->assertTrue($list->isUsable());
            $gen = new PassphraseGenerator($list);
            $this->assertSame(4, $gen->wordCount());
            $pass = $gen->generate();
            $this->assertMatchesRegularExpression('/^[a-z]+(-[a-z]+){3}$/', $pass);
        }

        public function testUndersizedListIsRefused(): void
        {
            $words = [];
            for ($i = 0; $i < WordList::MIN_WORDS_FOR_ENTROPY - 1; $i++) {
                $words[] = 'w' . $i;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'wl');
            self::assertNotFalse($tmp);
            file_put_contents($tmp, implode("\n", $words));
            try {
                $list = WordList::fromFile($tmp);
                $this->assertFalse($list->isUsable());
                $this->expectException(OpenPgpCryptoException::class);
                $list->wordCountForPassphrase();
            } finally {
                unlink($tmp);
            }
        }

        public function testNorwegianUnavailableUntilShippedNbTxt(): void
        {
            $catalog = PassphraseLanguageCatalog::fromModuleRoot(self::moduleRoot());
            $this->assertTrue($catalog->isAvailable(PassphraseLanguage::English));
            $this->assertFalse(
                $catalog->isAvailable(PassphraseLanguage::NorwegianBokmal),
                'nb.txt must not be shipped until the candidate list is approved'
            );
            $this->assertSame([PassphraseLanguage::English], $catalog->available());
        }

        public function testTenThousandSamplesHaveHighUniqueness(): void
        {
            $list = WordList::fromFile(self::wordlistsDir() . '/en.txt');
            $gen = new PassphraseGenerator($list);
            $seen = [];
            for ($i = 0; $i < 10000; $i++) {
                $seen[$gen->generate()] = true;
            }
            $this->assertGreaterThan(9990, count($seen));
        }

        public function testHomophonePairsNotBothPresentInEnglishList(): void
        {
            $list = WordList::fromFile(self::wordlistsDir() . '/en.txt');
            $pairs = file(self::wordlistsDir() . '/homophones-en.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            self::assertIsArray($pairs);
            foreach ($pairs as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $parts = preg_split('/\s+/', $line) ?: [];
                if (count($parts) < 2) {
                    continue;
                }
                $present = 0;
                foreach ($parts as $w) {
                    if ($list->contains($w)) {
                        $present++;
                    }
                }
                $this->assertLessThan(2, $present, 'Homophone pair both present: ' . $line);
            }
        }
    }
}
