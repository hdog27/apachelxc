# hmax.space | Cybersecurity Portfolio

Source for [hmax.space](https://hmax.space), my public cybersecurity portfolio, hosted from my own Proxmox homelab.

![Splunk dashboard and network patching in my homelab rack](images/og-rack-v1.jpg)

I use this site to show the systems I build, the security projects I work through, and the workshops and presentations I deliver. The infrastructure hosting the portfolio is part of the work it documents.

[Explore the homelab](https://hmax.space/homelab) · [Projects](https://hmax.space/projects) · [Workshops & Talks](https://hmax.space/teaching) · [Contact](https://hmax.space/contact)

## What is on the site

| Area | What you can explore |
| --- | --- |
| Homelab | Interactive rack tour, hosted services, and network architecture |
| Projects | AWS security assessments, Zeek DNS detection, PHP remediation, and other documented builds |
| Workshops & Talks | Photos and writeups from hands-on cyber-range instruction and my RIC NECSP homelab presentation |
| Cyber Lab | A live teaching demo of connection metadata, browser-reported capabilities, and web-server telemetry |
| Contact | Background, education, credentials, and professional links |

The separate [SOC Training Lab](https://lab.hmax.space/) has its own [repository](https://github.com/hdog27/hmax-soc-lab).

## How it runs

An Apache/PHP application runs in a Proxmox LXC and is published through Cloudflare Tunnel. Shared PHP includes provide navigation, page metadata, and connection information. CSS and JavaScript handle the rack tour, network views, browser demonstrations, and project README panels.

- **PHP and Apache:** server-rendered pages, extensionless routes, response headers, and logging endpoints.
- **Browser interface:** JavaScript, CSS, and locally bundled libraries. GitHub README panels use Marked and DOMPurify.
- **IP enrichment:** GeoIP2 with local GeoLite2 databases, plus an optional external proxy lookup.
- **Internet-noise view:** a maintenance script aggregates Apache logs into a sanitized cache; the web page reads that cache rather than raw access logs.
- **Dependency management:** Composer for PHP; npm for development dependencies and README bundle maintenance.

This combines Linux administration, web hosting, networking, log processing, and frontend work in a system I operate myself.

## Repository layout

| Path | Purpose |
| --- | --- |
| Root PHP pages | Portfolio, homelab, projects, teaching, contact, and metadata demo |
| `includes/`, `partials/` | Shared PHP logic and reusable page sections |
| `css/`, `js/` | Styling, interactions, and bundled browser libraries |
| `images/`, `media/` | Rack photos, teaching/presentation photos, badges, and demonstrations |
| `scripts/` | Telemetry-cache and README-bundle maintenance |
| `tests/` | Node tests for the network view and README rendering |
| `.htaccess` | Apache routing, security headers, and error-page rules |
| `docs/DEVELOPMENT.md` | Local setup, dependencies, and maintenance notes |

## Development

See the [development guide](docs/DEVELOPMENT.md) for runtime requirements and checks. Node.js is used for development tooling, not to serve the production PHP site.

## Metadata demo and privacy

The Cyber Lab demonstrates information received with a request or reported by the browser. The application logs connection information and submitted browser signals. IP location and VPN/proxy labels are approximate and can be wrong.

The [site's collection and processing explanation](https://hmax.space/safe#privacy) describes the logging and third-party calls. This repository contains application code; operational retention, proxy trust, and backend security-service settings are managed on the hosts.

## Credits

Created and maintained by **Harrison Smith**, with site design and layout contributions from **Zachary Lavornia**, **Morgan Stone**, and students participating in the web-development work described on the teaching page.

Third-party packages and assets retain their respective licenses and attribution. See the notices in `js/vendor/` and `vendor/`.
