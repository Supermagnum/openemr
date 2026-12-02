# oe-module-openpgp

Optional OpenPGP signing, verification, and encrypted transfer for OpenEMR.

Every feature is controlled by its own global setting and is **off by default**.
Existing document storage and e-sign flows are unchanged until a setting is turned on.

## Requirements

- PECL `gnupg` **or** GnuPG `gpg` 2.2+
- Core events from the OpenPGP core PRs (document created, e-sign signed/verify,
  integrity check, before-email, actions render anchor)

## Settings

| Global | Default | Purpose |
|---|---|---|
| `openpgp_sign_documents` | off | Sign new documents with the site key |
| `openpgp_esign_enabled` | off | Offer OpenPGP in the e-sign dialog |
| `openpgp_show_verification` | off | Show verify status / button |
| `openpgp_transfer_enabled` | off | Secure USB/email transfer |
| `openpgp_email_encrypt` | off | Encrypt ordinary document email when recipient has a verified key |
| `openpgp_block_plain_email` | off | Block plaintext document email (requires email encrypt) |
| `openpgp_password_fallback` | off | Allow password-protected packages |
| `openpgp_unsigned_is_failure` | off | Treat unsigned as failed verification |
| `openpgp_key_mode` | `server` | `server` \| `browser` \| `hybrid` |

## Tables

`openpgp_keys`, `openpgp_signatures`, `openpgp_transfers` — see `sql/install.sql`.

Uninstall does **not** drop these tables (they are audit records). To purge them
deliberately after confirmation, run `sql/purge-audit-tables.sql` manually.
