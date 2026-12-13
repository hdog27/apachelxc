# Development and maintenance

This repository is the PHP application for hmax.space. Apache serves PHP directly. Browser bundles and most media are included. See the [recovery guide](../ROLLBACK.md) for the five external assets.

## Runtime requirements

- PHP 8.1 or newer, as required by the checked-in Composer dependencies, with mbstring for the logging endpoint and cURL for the regional map cache.
- Apache with PHP support, `mod_rewrite`, `mod_headers`, and directory overrides that allow the checked-in `.htaccess` rules.
- Composer if restoring or updating PHP dependencies.
- Node.js 24 for the existing npm tooling and tests.

The checked-in PHP dependencies are under `vendor/`. Restore the lockfile versions with `composer install`; use `composer update` only for an intentional dependency change.

## Host-specific data

Several features depend on files outside the checkout:

| Path | Used for |
| --- | --- |
| `/var/lib/GeoIP/GeoLite2-City.mmdb` | Approximate IP geolocation |
| `/var/lib/GeoIP/GeoLite2-ASN.mmdb` | Network/provider lookup |
| `/var/cache/hmax-geo/` | Enrichment cache and browser-signal rate-limit stamps |
| `/var/cache/hmax-visits/` | Persistent visitor counters and IP-derived stamps |
| `/var/log/visits.log` | Application connection and browser-signal logs |
| `/var/cache/hmax-noise.json` | Aggregated public Internet-noise telemetry |

GeoLite2 data is obtained separately under its provider's terms. Database files and runtime logs are not repository assets.

For a local environment, provision only the paths that the relevant process needs, with permissions appropriate to that process. Missing databases or telemetry caches reduce the information displayed; the current application also attempts to write visit logs on page requests.

The optional resume link is enabled when `files/resume.pdf` exists. Contact links and page content are configured in the PHP pages.

## Previewing the site

Use Apache for the extensionless routes and response-header behavior defined in `.htaccess`. Point its document root at the checkout and configure the runtime data paths for that environment.

For a limited preview of the homepage and directly addressed PHP files:

```sh
composer install
php -S 127.0.0.1:8000 -t .
```

Open http://127.0.0.1:8000/. PHP's development server does not process `.htaccess`, so extensionless navigation and Apache security headers need the Apache environment.

## Connection player

The shared header opens the route on a first visit or a fresh direct or external entry. On-site clicks in the same tab, reloads and history navigation skip autoplay. The modal closes in place and preserves the requested URL. Reduced motion opens the static rack view with manual replay available.

Leave personalized HTML private and uncached. The map endpoint accepts a fixed quality preset and, for regional images, integer grid coordinates. The server downloads JPEGs from Wikimedia and NASA GIBS. It checks dimensions and size and caches them under a private temporary directory for 30 days after use. The slot limits allow up to 192 mobile, 80 desktop regional, 32 Landsat and two global images. Requests never send the visitor’s IP or request headers upstream.

Desktop draws at native display density through 4K, with an 8K globe, overlapping 2048-pixel Blue Marble layers and a separate Landsat WELD close-up where coverage permits. The snapped crop fits the visible terrain. Wide views use 3072 × 1536 or 4096 × 2048, tall views swap the axes and square crops use 2048 or 3072 pixels per side. The 2048-pixel local globe stays available if a service fails. Phones retain the smaller globe and use a 2048-pixel regional layer plus a fitted Landsat close-up up to 2048 × 1024, 1024 × 2048 or 1536 square. Data Saver and limited GPUs keep the lighter layers. Only the network end can zoom to satellite scale. The server view retains a fixed, generalized circle.

Cloudflare Tunnel and the proxy trust boundary are configured on the host. The public HTTPS redirect checks the visitor protocol only on hmax.space. A port-based redirect on the local Apache listener could create a loop. The local MaxMind lookup reads database files. The IP2Location lookup uses outbound HTTPS.

## Checks

```sh
npm ci --ignore-scripts
npm test
php tests/route-geo.php
sha256sum -c scripts/media.sha256
```

For a focused camera test without npm packages, run `node --test tests/route.test.cjs`. Check the Cyber Lab, rack and contact pages at phone and desktop widths. Open and close both details groups. Check the expanded view for overflow. Verify that the spinning globe, probe descriptions, badge and project videos still work, then test route playback, Escape, skip, replay and the highlighted rack photo. Compare frosted edges and moving backgrounds with the previous release.

To check syntax after a PHP edit:

```sh
php -l index.php
# Substitute the PHP file you changed.
```

For an intentional update to the README browser bundles:

```sh
npm run vendor:readme
npm test
```

Commit the regenerated bundles and lockfile together. Keep their upstream license files. Additional details are in [scripts/README.md](../scripts/README.md).

## Telemetry and proxy behavior

`scripts/update-noise-cache.php` reads Apache logs and writes a sanitized aggregate cache. Scheduling, input-log access, and log rotation are host-side configuration, not established by checking out this repository.

`includes/clientip.php` relies on Apache's trusted-proxy configuration to set `REMOTE_ADDR`. Production uses Cloudflare Tunnel and Apache `mod_remoteip`; do not treat arbitrary client-supplied forwarding headers as authoritative.

The metadata demo can make third-party requests and log browser signals. Review [safe.php](../safe.php), [includes/geo.php](../includes/geo.php), and [log_rtc.php](../log_rtc.php) when changing that behavior so the public explanation stays accurate.

## Keeping changes focused

Shared page navigation and social tags live in `includes/header.php`; the footer is in `includes/footer.php`. Page-specific text and media references remain in their PHP pages. Preserve existing asset paths when reorganizing documentation, since the live site references them directly.


## Route playback measurements

Run `php partials/route-event.php` from the checkout on the host to see cumulative counts. HTTP callers can only submit fixed categories. Automatic animated entries count once. Reduced motion and manual replays are excluded. Finish means the rack appeared. Skip includes Escape. Leave means the page was unloaded during the animation. Exit beacons can be lost and counts are client-reported estimates. Frame rate bands are below 24, 24–44 and at least 45 FPS. Short samples have fewer than 20 frames.

Use [the tagged Homelab link](https://hmax.space/homelab?utm_source=tiktok) for TikTok when its app omits the referring domain. The other bucket includes unattributed visits. The counter file lives outside the web root in the private visit cache. It contains no raw URLs, IPs or per-visit identifiers. Apache still logs ordinary HTTP requests.

The minute job builds a bounded feed of recent public page requests and path matches. It groups requests by minute, country, resource and HTTP status. Only allowlisted paths are published. A response code describes HTTP handling, never the success of an intrusion. Map previews use overlapping images requested at startup. The desktop drawing buffer retains its native budget while slow phones can step down after consecutive low frame-rate windows.
