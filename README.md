# hmax.space · Harrison Smith

I run [hmax.space](https://hmax.space) from a 12U homelab. The site doubles as a cybersecurity portfolio and a live demonstration of what happens when a browser requests a page.

[Cyber Lab](https://hmax.space/) · [Homelab](https://hmax.space/homelab) · [Projects](https://hmax.space/projects) · [Workshops](https://hmax.space/teaching) · [Contact](https://hmax.space/contact) · [Security and privacy](https://hmax.space/safe)

![Splunk dashboard and network patching in my homelab rack](images/og-rack-v1.jpg)

## Follow a request

The first page of a visit plays a short globe animation. It follows the visitor’s estimated network location through Cloudflare to my Apache LXC. The final frame lights up the Proxmox mini PC at [rack position 8](https://hmax.space/homelab#rack). **Continue** reveals the exact page the visitor opened, including any section link. **Close** works throughout.

To replay, use **Watch the route** on desktop, the globe in the phone menu, or the spinning globe or three dots in the Cyber Lab. The Cloudflare Ray ID for the current request appears beneath the dots when available.

MaxMind supplies a radius when available. A VPN can place the starting point near its exit. Cloudflare location headers provide a fallback and a disagreement check. The route is illustrative. No GPS permission or packet trace is involved. The server appears only as a broad region. Desktop uses an [8K NASA world map](https://commons.wikimedia.org/wiki/File:Nasa_land_ocean_ice_8192.jpg) where supported. Blue Marble and Landsat WELD regional imagery come from NASA’s [Global Imagery Browse Services](https://www.earthdata.nasa.gov/data/tools/gibs).

## Which branch is live?

| Branch | Purpose |
| --- | --- |
| **main** | Production. The server tracks this branch and checks for updates every two minutes. |
| **staging** | Integration and testing. Promoting a tested revision to main deploys it. |
| **shop-page** | Historical pre-route release at [3cde347](https://github.com/hdog27/apachelxc/commit/3cde347c003238fec7b9a2b4ae905ae779f59949). |
| Older topic branches | Preserved experiments. Their ahead/behind labels describe history relative to main. They do not determine what is live. |

Keep the production checkout on main. Develop elsewhere and review differences before promoting staging. No second public staging server is implied by the branch name.

## How it runs

Cloudflare terminates public HTTPS and forwards requests through a tunnel to Apache on loopback. Apache serves PHP and redirects public HTTP on the apex domain to HTTPS. The visitor’s scheme comes from the trusted edge. The local tunnel hop can remain HTTP. Changing that listener independently would interrupt the tunnel.

| Component | Location |
| --- | --- |
| PHP pages, shared header and footer | Root PHP files and [includes](includes/) |
| Navigation and presentation | [nav.css](css/nav.css), [main.js](js/main.js), [connection.css](css/connection.css) |
| WebGL refraction | [Renderer](js/liquid-glass-webgl.js), [glass styles](css/liquid-glass-webgl.css) and the external background image |
| Connection player | [Route template](includes/route.php), [geometry](js/route-geometry.js), [renderer](js/route-globe.js), [imagery cache](partials/earth-region.php) |
| Small spinning globe | [Cobe integration](js/cobe-metadata-globe-v2.js) |
| IP estimates and proxy hints | [IP enrichment](includes/geo.php), [location comparison](includes/route-geo.php) |
| Browser disclosure and request details | [Cyber Lab](index.php), [browser signals](js/rtc.js), [interactions](js/cyberlab-interactions.js) |
| Sanitized traffic statistics | [Aggregator](scripts/update-noise-cache.php) and [cached statistics reader](includes/noise.php) |
| HTTP routing and response headers | [.htaccess](.htaccess) |

## Set up and deploy

Use Apache with PHP 8.1+, mbstring, cURL, mod_rewrite and mod_headers. Composer restores PHP packages from the lockfile. Node.js 24 runs the development tests. The web server does not require a Node process.

**A fresh checkout needs five additional assets.** The background, three videos and one poster have a [checksum manifest](scripts/media.sha256). Restore them from a private copy of the web root or the working HTTPS site. The helper checks hashes and leaves existing files intact.

~~~sh
sh scripts/restore-media.sh /absolute/path/to/recovered/webroot
# Alternative while the site is online
sh scripts/restore-media.sh --from-live
sha256sum -c scripts/media.sha256
~~~

See [development and checks](docs/DEVELOPMENT.md) for provisioning and [deployment and recovery](ROLLBACK.md) for release verification and rollback. Images, the GeoLite databases, runtime caches, visitor logs and host configuration have different backup requirements.

## What the demo collects

The server logs requests and IP-based estimates. The Cyber Lab also queries browser APIs and submits the device signals those APIs make available. An external proxy lookup can receive a visitor IP. The public dashboard uses an aggregate cache. Read [what is collected and shared](https://hmax.space/safe#privacy) for the full explanation. The [independent headers scan](https://securityheaders.com/?q=hmax.space&followRedirects=on) covers HTTP response headers only.

The [SOC Training Lab](https://lab.hmax.space/) has its own [repository](https://github.com/hdog27/hmax-soc-lab).

## Credits

Created and maintained by **Harrison Smith**, with site design and layout contributions from **Zachary Lavornia**, **Morgan Stone**, and students participating in the web-development work described on the teaching page.

Third-party packages and assets retain their respective licenses and attribution. See the notices in `js/vendor/` and `vendor/`.
