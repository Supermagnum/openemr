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
| `openpgp_transfer_enabled` | off | Secure USB/email transfer (`public/transfer.php`; 404 when off) |
| `openpgp_email_encrypt` | off | Encrypt ordinary document email when recipient has a verified key |
| `openpgp_block_plain_email` | off | Block plaintext document email (requires email encrypt) |
| `openpgp_password_fallback` | off | Allow password-protected packages |
| `openpgp_unsigned_is_failure` | off | Treat unsigned as failed verification |
| `openpgp_key_mode` | `server` | `server` only for now (`browser` / `hybrid` deferred) |
| `openpgp_symmetric_aead_gnupg24` | off | Argon2/AEAD packages for GnuPG >= 2.4 recipients |
| `openpgp_passphrase_language` | `en-US` | Diceware language (independent of UI language; only `reviewed` lists) |

## Tables

`openpgp_keys`, `openpgp_signatures`, `openpgp_transfers` — see `sql/install.sql`.

Uninstall does **not** drop these tables (they are audit records). To purge them
deliberately after confirmation, run `sql/purge-audit-tables.sql` manually.

## Word lists / attribution

Passphrase language is **independent of the OpenEMR UI language**. Each
language has `wordlists/<code>.status` (`candidate` or `reviewed`). Settings
show only languages whose status is `reviewed` and whose list has at least
5793 words (fixed four-word passphrases; lists below that are not offered).

Candidate sources (see `wordlists/SOURCES.txt` and `wordlists/pipeline/`):

- **en-US** — EFF Large Wordlist (CC BY 3.0 US)
- **nb** — Norsk ordbank – bokmål 2005 (CC BY 4.0)
- **ru** — Zalilex (CC BY-SA 4.0) + FrequencyWords (CC BY-SA 4.0); frozen pending native review

### Unicode NFC

Every word list and every generated passphrase is Unicode NFC. User-typed
passphrases are NFC-normalized before they are passed to gpg (import and
symmetric decrypt), so an NFD-typed passphrase still decrypts in this module.

**External recipients using plain gpg must type the passphrase in NFC.**
gpg does not normalize NFD input to NFC; if a recipient’s keyboard/IME emits
NFD combining characters, decryption will fail unless they compose to NFC
(or paste an NFC passphrase).

## Upstream core PRs (planned / on branch)

- Document / e-sign / integrity / before-email / actions-render events (already on branch)
- **E-sign form checkbox render event** (`ESignFormRenderEvent` / `esign.form.render`):
  cherry-pickable core commit; no-listener isolated test proves the dialog is
  unchanged without modules. Open as a separate upstream PR.
