# Release to WordPress.org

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
