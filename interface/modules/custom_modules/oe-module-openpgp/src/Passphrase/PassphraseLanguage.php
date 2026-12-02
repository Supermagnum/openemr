<?php

/**
 * Passphrase word-list languages. A language is only available when its
 * shipped word list meets the entropy threshold.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace OpenEMR\Modules\OpenPgp\Passphrase;

enum PassphraseLanguage: string
{
    case English = 'en';
    case NorwegianBokmal = 'nb';

    public function wordListFileName(): string
    {
        return $this->value . '.txt';
    }
}
