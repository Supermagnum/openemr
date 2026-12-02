<?php

/**
 * Wires server-mode OpenPGP services for Bootstrap.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @author    Supermagnum <krbjhvee@online.no>
 * @copyright Copyright (c) 2026 Supermagnum
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

declare(strict_types=1);

namespace OpenEMR\Modules\OpenPgp;

use Document;
use OpenEMR\BC\ServiceContainer;
use OpenEMR\Common\Crypto\CryptoInterface;
use OpenEMR\Common\Http\CurrentRequest;
use OpenEMR\Modules\OpenPgp\Crypto\CryptoBackendDetector;
use OpenEMR\Modules\OpenPgp\Crypto\SignerFactory;
use OpenEMR\Modules\OpenPgp\Key\DbKeyRegistry;
use OpenEMR\Modules\OpenPgp\Listener\DocumentCreatedListener;
use OpenEMR\Modules\OpenPgp\Listener\DocumentIntegrityCheckListener;
use OpenEMR\Modules\OpenPgp\Listener\EsignFormCheckboxListener;
use OpenEMR\Modules\OpenPgp\Listener\EsignSignedListener;
use OpenEMR\Modules\OpenPgp\Listener\EsignVerifyListener;
use OpenEMR\Modules\OpenPgp\Settings\OpenPgpModuleSettings;
use OpenEMR\Modules\OpenPgp\Signature\DbSignatureRepository;
use OpenEMR\Modules\OpenPgp\Signature\DocumentSigner;
use OpenEMR\Modules\OpenPgp\Signature\EsignSigner;
use OpenEMR\Modules\OpenPgp\Signature\SignatureTargetType;
use OpenEMR\Modules\OpenPgp\Signature\SignatureVerifierService;

final class ModuleServices
{
    public function __construct(
        public readonly DbKeyRegistry $keys,
        public readonly DbSignatureRepository $signatures,
        public readonly DocumentCreatedListener $documentCreated,
        public readonly EsignSignedListener $esignSigned,
        public readonly EsignFormCheckboxListener $esignFormCheckbox,
        public readonly DocumentIntegrityCheckListener $integrityCheck,
        public readonly EsignVerifyListener $esignVerify,
    ) {
    }

    public static function create(
        CryptoBackendDetector $detector,
        OpenPgpModuleSettings $settings,
        ?CryptoInterface $crypto = null,
    ): self {
        $crypto ??= ServiceContainer::getCrypto();
        $keys = new DbKeyRegistry($crypto);
        $signatures = new DbSignatureRepository();
        $factory = new SignerFactory($detector);
        $signer = $factory->createSigner();
        $verifier = $factory->createVerifier();
        $verifySvc = new SignatureVerifierService($signatures, $verifier, $keys, $settings);

        $documentCreated = new DocumentCreatedListener(
            new DocumentSigner($signer, $keys, $signatures),
        );
        $esignSigned = new EsignSignedListener(
            new EsignSigner($signer, $keys, $signatures),
            $keys,
            CurrentRequest::get(),
        );
        $esignFormCheckbox = new EsignFormCheckboxListener($keys);
        $integrityCheck = new DocumentIntegrityCheckListener(
            $verifySvc,
            static function (int $documentId): string {
                $doc = new Document($documentId);
                $data = $doc->get_data();
                return is_string($data) ? $data : '';
            },
        );
        $esignVerify = new EsignVerifyListener(
            $verifySvc,
            static function (int|string $tableId, string $tableName) use ($signatures): array {
                $ids = $signatures->findEsignSignatureIdsForTable($tableId, $tableName);
                $out = [];
                foreach ($ids as $signatureId) {
                    $rows = $signatures->findByTarget(SignatureTargetType::Esign, $signatureId);
                    foreach ($rows as $row) {
                        $payload = $row->payload;
                        if ($payload === null || $payload === '') {
                            continue;
                        }
                        $out[] = ['signatureId' => $signatureId, 'payload' => $payload];
                    }
                }
                return $out;
            },
        );

        return new self(
            $keys,
            $signatures,
            $documentCreated,
            $esignSigned,
            $esignFormCheckbox,
            $integrityCheck,
            $esignVerify,
        );
    }
}
