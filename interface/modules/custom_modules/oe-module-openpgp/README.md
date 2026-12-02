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
| `openpgp_key_mode` | `server` | `server` only for now (`browser` / `hybrid` deferred) |
| `openpgp_symmetric_aead_gnupg24` | off | Argon2/AEAD packages for GnuPG >= 2.4 recipients |
| `openpgp_passphrase_language` | `en` | Diceware language (`nb` when a licensed list is shipped) |

## Tables

`openpgp_keys`, `openpgp_signatures`, `openpgp_transfers` — see `sql/install.sql`.

Uninstall does **not** drop these tables (they are audit records). To purge them
deliberately after confirmation, run `sql/purge-audit-tables.sql` manually.

## Word lists / attribution

English passphrases use the EFF large wordlist (CC BY 3.0 US). See
`wordlists/SOURCES.txt`.

Norwegian (`nb`) is not shipped until the candidate list is approved. The
candidate is derived from **Norsk ordbank – bokmål 2005** (Språkbanken,
Nasjonalbiblioteket), licensed under **Creative Commons Attribution 4.0
International (CC BY 4.0)** — https://creativecommons.org/licenses/by/4.0/ —
which is GPL-3-compatible with attribution. Catalogue:
https://www.nb.no/sprakbanken/ressurskatalog/en/oai-nb-no-sbr-5/

## Upstream core PRs (planned / on branch)

- Document / e-sign / integrity / before-email / actions-render events (already on branch)
- **E-sign form checkbox render event** (`ESignFormRenderEvent` / `esign.form.render`):
  cherry-pickable core commit; no-listener isolated test proves the dialog is
  unchanged without modules. Open as a separate upstream PR.
