# Atlantis mobile fix — why the live site still looks wrong

**Checked:** 30 Dec 2025 (America/Curacao)  
**Site:** https://www.atlantisgamingcorporation.com/

## Short answer

**Nothing from the mobile-fix package is on the live web server yet.** The files on the server are still the **15 Jan 2025** copies. Robert’s upload did not replace the public site root (or went to the wrong folder).

This is **not** a Cloudflare cache problem for HTML: the server reports `x-webcom-cache-status: BYPASS` and the page `last-modified` date is still January 2025.

## What we see on the live site (phone)

| Check | Live now | After a good upload |
|--------|----------|---------------------|
| Viewport meta on home | **Missing** | Present |
| `css/mobile-home.css` | **404** | 200 |
| `css/mobile-site.css` | **404** | 200 |
| Home Muse redirect | Still sends phones to **`phone/index.html`** | Redirect turned off |
| Spam link `mega888` on home | **Still there** | Removed in our `index.html` |
| Real estate shareholders page | No viewport, no mobile CSS | Viewport + `realestate/css/mobile-site.css` |

**www and non-www** both serve the same old `index.html` (same size and date).

## What a phone sees today

1. Open **home** → browser often jumps to the **old** `phone/` mini-site, or shows a **wide** desktop page you must pinch-zoom and scroll sideways.
2. Open **gaming** or **real estate** pages → same wide desktop layout; no scaling CSS.

## Where files must go (FTP)

Log in to the hosting account for **atlantisgamingcorporation.com**. Upload into the **website root** — the folder that already contains live `index.html`, `css/`, `images/`, `realestate/`, and `phone/` (Hostnet / Web.com often names this `httpdocs`, `public_html`, or `www`).

**Do not** upload only inside `phone/` or a subfolder unless you mean to change that subfolder only.

### Minimum test (2 files)

| On server (site root) | From zip / `fixed/` folder |
|----------------------|----------------------------|
| `/index.html` | `index.html` |
| `/css/mobile-home.css` | `css/mobile-home.css` |

Then open in a **private** window on your phone:

- https://www.atlantisgamingcorporation.com/css/mobile-home.css — should show CSS text, not “404”
- Home should **not** redirect to `phone/`; you should see the full landing page scaled to the screen

### Full fix (recommended)

Upload everything inside **`atlantis-mobile-site-upload.zip`** so paths match the table in `MANIFEST.md` (31 HTML + 3 CSS files).

## Copy for Robert’s PC (`G:\zebra`)

Same layout as FTP site root:

- `G:\zebra\index.html` ← `fixed/index.html`
- `G:\zebra\css\mobile-home.css` ← `fixed/css/mobile-home.css`
- Plus remaining HTML/CSS paths from `MANIFEST.md` if doing the full site.

A coordinator **self-hosted worker** with access to that folder can mirror these paths to the live host.

## Zip to use

Repo: `madmaxzebra/the-blue-wave` → `uploads/atlantis-mobile-site/atlantis-mobile-site-upload.zip`  
Store: `docs/atlantis-mobile-site/fixed/` (same contents)

Rebuilt **30 Dec 2025** with slightly stronger mobile CSS (`!important`, Safari `-webkit-transform`).