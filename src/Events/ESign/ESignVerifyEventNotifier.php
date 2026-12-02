<?php

/**
 * Fail-open dispatcher for ESignVerifyEvent.
 *
 * Returns the (possibly listener-tightened) validity flag. A throwing listener
 * is logged; the pre-listener validity is returned unchanged so e-sign verify
 * does not crash.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace OpenEMR\Events\ESign;

use OpenEMR\Events\FailOpenEventDispatch;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final readonly class ESignVerifyEventNotifier
{
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private LoggerInterface $logger,
    ) {
    }

    public function notify(int|string $tableId, string $tableName, bool $valid): bool
    {
        $event = new ESignVerifyEvent($tableId, $tableName, $valid);

        $ok = FailOpenEventDispatch::dispatch(
            $this->dispatcher,
            $this->logger,
            $event,
            ESignVerifyEvent::EVENT_NAME,
            ['table' => $tableName, 'tid' => $tableId],
        );

        if (!$ok) {
            return $valid;
        }

        // Listeners may only flip true -> false; AND with the original flag.
        return $valid && $event->isValid();
    }
}
