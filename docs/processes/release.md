# Release to WordPress.org

## Mandatory: UX tests must pass

> **IMPORTANT: do not publish a new version to WordPress.org unless every UX test passes.** No exceptions for small or urgent releases.

Run all of these against the exact code being released:
- [ ] [Activation wizard](../ux-tests/activation-wizard.md)
- [ ] [Generation and credits](../ux-tests/generation-and-credits.md)
- [ ] Subscription flows: `docs/ux-tests/subscription-flows.md` in the gateway repository

A failed or skipped test blocks the release. Record the results (version, date, tester, pass/fail per test) in the release PR. If you cannot run a test, stop and tell the repository owner.

## Before
Set the same version in all of these:
- `ai-story-maker.php` header `Version:` and `AISTMA_VERSION`
- `readme.txt` `Stable tag:` and changelog
- `README.md`

## Release
Merge to `main`, then:

```bash
./deploy-to-wordpress.sh          # dry run
./deploy-to-wordpress.sh --push   # one SVN commit: trunk + new tag
```

Never modify a published tag; bump the version instead. The script's paths are specific to the maintainer's machine.

Developer-only files (`docs/`, `tests/`, agent files) are excluded from the release by `EXCLUDES` in the script.
