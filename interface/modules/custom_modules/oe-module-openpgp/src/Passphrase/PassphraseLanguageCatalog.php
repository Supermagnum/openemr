<?php

/**
 * Resolves which passphrase languages are shippable from wordlists/ on disk.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace OpenEMR\Modules\OpenPgp\Passphrase;

use OpenEMR\Modules\OpenPgp\Exception\OpenPgpCryptoException;

final class PassphraseLanguageCatalog
{
    public function __construct(
        private readonly string $wordlistsDirectory,
    ) {
    }

    public static function fromModuleRoot(string $moduleRoot): self
    {
        return new self(rtrim($moduleRoot, '/') . '/wordlists');
    }

    /**
     * @return list<PassphraseLanguage>
     */
    public function available(): array
    {
        $out = [];
        foreach (PassphraseLanguage::cases() as $lang) {
            if ($this->isAvailable($lang)) {
                $out[] = $lang;
            }
        }
        return $out;
    }

    public function isAvailable(PassphraseLanguage $language): bool
    {
        $path = $this->pathFor($language);
        if (!is_readable($path)) {
            return false;
        }
        try {
            return WordList::fromFile($path)->isUsable();
        } catch (OpenPgpCryptoException) {
            return false;
        }
    }

    public function pathFor(PassphraseLanguage $language): string
    {
        return $this->wordlistsDirectory . '/' . $language->wordListFileName();
    }

    /**
     * @throws \OpenEMR\Modules\OpenPgp\Exception\OpenPgpCryptoException
     */
    public function load(PassphraseLanguage $language): WordList
    {
        $list = WordList::fromFile($this->pathFor($language));
        // Enforce entropy gate even if the caller bypassed isAvailable().
        $list->wordCountForPassphrase();
        return $list;
    }
}
