# Releasing

## First publication

1. Create a public Git repository and push the project with `composer.json` in
   the repository root.
2. Run:

   ```bash
   composer install
   composer check
   ```

3. Commit all release changes.
4. Create and push the first semantic-version tag:

   ```bash
   git tag -a v1.0.0 -m "Release v1.0.0"
   git push origin main --tags
   ```

5. Sign in to Packagist, choose **Submit**, and enter the public repository URL.
6. Enable GitHub synchronization on Packagist so later tags are indexed
   automatically.

## Later releases

Use semantic versioning:

- Patch: backward-compatible bug fix, for example `v1.0.1`.
- Minor: backward-compatible feature, for example `v1.1.0`.
- Major: backward-incompatible change, for example `v2.0.0`.

Before tagging:

```bash
composer check
git status
```

Update `CHANGELOG.md`, commit, create an annotated tag, and push the tag.
Do not define a `version` field in `composer.json`; Composer derives versions
from repository tags and branches.
