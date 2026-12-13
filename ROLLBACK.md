# Deploy and recover hmax.space

The production checkout tracks **main**. A host job pulls main every two minutes. Leave that checkout on main and keep experiments in a separate clone. The staging branch is a review point.

## Before a release

1. Record the live commit, current branch and clean working tree. Check that the two branch tips match the intended starting point.
2. Make a timestamped private archive outside the document root. Include the full web root, Git metadata, ignored files, and Apache configuration. Record a SHA-256 manifest and compare the extracted content against the source. Store a protected off-host copy separately.
3. Test staging in a separate directory. Keep real visitor logging, counters and third-party enrichment out of test fixtures. Run the [checks](docs/DEVELOPMENT.md) and verify the external assets.
4. Review the staging diff and fast-forward main to the tested commit. Stop if the history has diverged. Do not force-push or clean the production directory.

~~~sh
git fetch origin
git status --short --branch
git log --oneline origin/main..origin/staging
git diff --check origin/main origin/staging
git diff --stat origin/main origin/staging
~~~

## Verify a deployment

On the host, check that the working tree is clean, the current branch is main, and HEAD matches the expected release hash. If an automatic pull failed, inspect its log before proceeding. A manual fast-forward is safe only after reviewing the target revision.

~~~sh
git status --short --branch
git rev-parse HEAD origin/main
sha256sum -c scripts/media.sha256
apachectl configtest
curl -sSI 'http://hmax.space/homelab?from=tiktok'
curl -fsSI https://hmax.space/
~~~

Expect an HTTP 308 to the corresponding HTTPS URL with the same query, then HTTPS 200. Check the independent [Security Headers report](https://securityheaders.com/?q=hmax.space&followRedirects=on) before changing the displayed grade or verification date.

## Revert a release

For a code regression, create a recovery branch from the current production revision in a separate clone. Use git revert on the affected commits, newest first. Review, test and promote the recovery commit through staging and main. This keeps later work and the automatic deployment job consistent.

The prior site including the Shop is preserved at [3cde347](https://github.com/hdog27/apachelxc/commit/3cde347c003238fec7b9a2b4ae905ae779f59949). [554586e](https://github.com/hdog27/apachelxc/commit/554586e6780d8fa385b1d69a4156e015967dc294) keeps that layout with the public HTTPS redirect. The older pre-Shop tag is `pre-shop-2026-11-30`. Choose the revision deliberately.

## Recover missing media

From a checkout of the affected release, restore the external background, poster and videos from a verified copy of the web root. These files are listed in [the media manifest](scripts/media.sha256).

~~~sh
sh scripts/restore-media.sh /absolute/path/to/recovered/webroot
sha256sum -c scripts/media.sha256
~~~

If the current public deployment still serves the matching files, the helper also accepts `--from-live`. It fails on checksum mismatches and refuses to overwrite existing files. Preserve mismatches for review.

## Restore the private archive

If the whole checkout or Apache configuration is damaged, pause the automatic pull job first. Preserve the current installation separately. From the private backup directory, verify and extract to a new directory on the same filesystem.

~~~sh
set -eu
umask 077
backup=$(pwd)
sha256sum -c SHA256SUMS
gzip -t site.tar.gz
stage=$(mktemp -d)
tar --acls --xattrs -xzpf site.tar.gz -C "$stage"
test -s "$stage/var/www/html/index.php"
test -d "$stage/etc/apache2"
(cd "$stage/var/www/html" && sha256sum -c "$backup/ASSETS.sha256" && sha256sum -c "$backup/GLASS.sha256")
~~~

Inspect the restored copy before switching the web root. Restore Apache configuration only when needed, validate it and reload Apache after a successful configuration check. Confirm the public site before re-enabling automated deployment. The original archive may be on an older release branch. Align the recovery commit on main first so the next pull cannot silently reapply the broken release.

The site archive covers the web root and Apache configuration. Runtime databases, log retention, caches, tunnel credentials and scheduled jobs are host state and need separate recovery arrangements. Keep private backups and secrets out of the public repository.
