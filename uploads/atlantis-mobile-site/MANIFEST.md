# Atlantis site — mobile fix manifest

Site: https://www.atlantisgamingcorporation.com/

Discovered **36** public `.html` pages (sitemap + `realestate/` crawl).

| FTP path | Status | Notes |
|----------|--------|-------|
| `/betconstruct.html` | **fixed** | no Muse redirect |
| `/casino.html` | **fixed** | was redirecting to phone/ |
| `/conrad.html` | **fixed** | was redirecting to phone/ |
| `/contact.html` | **fixed** | was redirecting to phone/ |
| `/corporate.html` | **fixed** | was redirecting to phone/ |
| `/david-baker.html` | **fixed** | profile |
| `/english.html` | **fixed** |  |
| `/gallery.html` | **fixed** | no phone alt |
| `/games.html` | **fixed** | was redirecting to phone/ |
| `/home.html` | **fixed** | 960px Muse gaming hub |
| `/index.html` | **fixed** | 1160px scale via mobile-home.css |
| `/introduction.html` | **fixed** | was redirecting to phone/ |
| `/lucien.html` | **fixed** | was redirecting to phone/ |
| `/motown.html` | **fixed** |  |
| `/news.html` | **fixed** | was redirecting to phone/ |
| `/partners.html` | **fixed** | no phone alt |
| `/phone/banner-roy.html` | **ok** | legacy phone page; OK |
| `/phone/donald.html` | **ok** | legacy phone page; OK |
| `/phone/john.html` | **ok** | legacy phone page; OK |
| `/phone/linda.html` | **ok** | legacy phone page; OK |
| `/phone/partnersclients.html` | **ok** | legacy phone page; OK |
| `/post-linda.html` | **fixed** |  |
| `/post.html` | **fixed** |  |
| `/ralf.html` | **fixed** | was redirecting to phone/ |
| `/realestate/home.html` | **fixed** | 1180px |
| `/realestate/index.html` | **fixed** | 1180px min layout |
| `/realestate/press-release.html` | **fixed** | 1180px |
| `/realestate/q-a.html` | **fixed** | 1180px |
| `/realestate/real-estate.html` | **fixed** | 1180px |
| `/realestate/shareholders-info.html` | **fixed** | 1180px |
| `/roy-news.html` | **fixed** |  |
| `/roy-promo.html` | **fixed** |  |
| `/roy.html` | **fixed** | was redirecting to phone/ |
| `/strather.html` | **fixed** |  |
| `/victor.html` | **fixed** | was redirecting to phone/ |
| `/william.html` | **fixed** | was redirecting to phone/ |

## New CSS (upload once)

| FTP path | Local file |
|----------|------------|
| `/css/mobile-site.css` | `fixed/css/mobile-site.css` |
| `/css/mobile-home.css` | `fixed/css/mobile-home.css` |
| `/realestate/css/mobile-site.css` | `fixed/realestate/css/mobile-site.css` |

## HTML to upload

Upload every file under `fixed/` preserving paths (31 pages + 3 CSS).

## Zip for Robert

Use `atlantis-mobile-site-upload.zip` in repo `uploads/atlantis-mobile-site/` (contents of `fixed/` at zip root).

## Live check (30 Dec 2025)

If the site still looks wrong after upload, read **`LIVE-DIAGNOSIS.md`**. Quick verify: `https://www.atlantisgamingcorporation.com/css/mobile-home.css` must return **200** (not 404), and home `index.html` `last-modified` must be newer than Jan 2025.

## Live issues addressed

- Missing viewport on desktop Muse pages
- `body { min-width: 960px }` (1180 on real estate) forcing horizontal scroll
- Muse JS redirect + `phone/` alternate links sending phones to stale mini-sites
- Spam `mega888` link removed from fixed `index.html` (still on live server until upload)
