--
-- OpenPGP module install SQL
--
-- @package   OpenEMR
-- @link      https://www.open-emr.org
-- @author    Supermagnum <krbjhvee@online.no>
-- @copyright Copyright (c) 2026 Supermagnum
-- @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
--

#IfNotTable openpgp_keys
CREATE TABLE IF NOT EXISTS `openpgp_keys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'NULL = site key; otherwise users.id (includes address-book contacts)',
  `fingerprint` VARCHAR(64) NOT NULL COMMENT '40 or 64 hex characters',
  `armored_public_key` MEDIUMTEXT NOT NULL,
  `armored_secret_encrypted` MEDIUMTEXT DEFAULT NULL COMMENT 'CryptoGen-encrypted secret key; site/user server-mode only',
  `passphrase_encrypted` TEXT DEFAULT NULL COMMENT 'CryptoGen-encrypted passphrase; never logged',
  `verified_by` BIGINT UNSIGNED DEFAULT NULL COMMENT 'users.id who verified the fingerprint',
  `verified_at` DATETIME DEFAULT NULL,
  `verification_method` VARCHAR(32) DEFAULT NULL COMMENT 'e.g. phone, in_person',
  `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `revoked_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_openpgp_keys_fingerprint` (`fingerprint`),
  KEY `idx_openpgp_keys_user_id` (`user_id`),
  KEY `idx_openpgp_keys_revoked_at` (`revoked_at`)
) ENGINE=InnoDB;
#EndIf

#IfNotTable openpgp_signatures
CREATE TABLE IF NOT EXISTS `openpgp_signatures` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `target_type` VARCHAR(16) NOT NULL COMMENT 'document | esign',
  `target_id` BIGINT UNSIGNED NOT NULL,
  `key_fingerprint` VARCHAR(64) NOT NULL,
  `payload` MEDIUMTEXT DEFAULT NULL COMMENT 'canonical JSON; NULL for documents',
  `payload_sha3_512` CHAR(128) NOT NULL,
  `armored_signature` MEDIUMTEXT NOT NULL,
  `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_openpgp_signatures_target` (`target_type`, `target_id`),
  KEY `idx_openpgp_signatures_fingerprint` (`key_fingerprint`)
) ENGINE=InnoDB;
#EndIf

#IfNotTable openpgp_transfers
CREATE TABLE IF NOT EXISTS `openpgp_transfers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `direction` VARCHAR(8) NOT NULL COMMENT 'export | import',
  `channel` VARCHAR(8) NOT NULL COMMENT 'usb | email',
  `pid` BIGINT UNSIGNED NOT NULL,
  `counterparty_key_fingerprint` VARCHAR(64) DEFAULT NULL,
  `package_sha3_512` CHAR(128) NOT NULL,
  `manifest` JSON NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_openpgp_transfers_pid` (`pid`),
  KEY `idx_openpgp_transfers_user_id` (`user_id`),
  KEY `idx_openpgp_transfers_created` (`created`)
) ENGINE=InnoDB;
#EndIf
