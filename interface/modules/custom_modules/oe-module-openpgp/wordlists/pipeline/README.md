# Passphrase word-list pipeline

Builds diceware-style word lists for `oe-module-openpgp`. Passphrase language
is independent of the OpenEMR UI language.

## Layout

```
wordlists/
  <lang>.txt              # shipped list (only when status is reviewed)
  <lang>.candidate.txt    # pending review
  <lang>.status           # candidate | reviewed (reviewer, date)
  SOURCES.txt             # per-language source + licence
  pipeline/
    build.py              # generic builder
    languages/<lang>.json # per-language config
    filters/              # shared blocklists / homophones / silent patterns
    cache/                # downloaded corpora (gitignored locally OK)
```

## Status gate

Settings offer a language only when:

1. `<lang>.status` contains `status: reviewed`
2. The word list file exists and has >= 5793 words (four-word entropy)

## Build one language

```bash
python3 wordlists/pipeline/build.py --lang en-US
python3 wordlists/pipeline/build.py --lang nb
python3 wordlists/pipeline/build.py --lang ru
```

Outputs go to `wordlists/` as `<lang>.candidate.txt` (never overwrites a
`reviewed` `.txt` without `--force-ship`). Every word is Unicode NFC.

## Entropy

Fixed four-word passphrases. Lists below 5793 words are marked **not offered**;
do not loosen filters or switch to five words.
