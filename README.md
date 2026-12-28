# Specs 🍸

**A living library of cocktail recipes from real people.**

Specs is a community-driven cocktail app where people write up their own drink recipes
("specs"), save the ones they love to a personal shelf, follow other makers, and share
recipes with a link that unfurls into a beautiful preview card. The public feed is the
front door — anyone can browse, discover what's trending, and find their next pour.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-0EA5E9?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-8BC0D0?logo=alpinedotjs&logoColor=black)
![Hotwire Turbo](https://img.shields.io/badge/Hotwire-Turbo-5CD8E5?logo=hotwire&logoColor=black)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?logo=postgresql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

---

## What it does

- **Create specs** — build a cocktail recipe with structured ingredients, pour amounts,
  method, glassware, garnish, notes, and a photo.
- **A public community feed** — the landing page is a live, browsable library of public
  specs, with trending drinks surfaced by how often they're saved.
- **Your shelf** — save other people's specs and manage your own in one place.
- **Social layer** — public `@handle` profiles, a follow graph (mutual follows become
  "Friends"), sending a spec straight to someone, and a notifications bell.
- **Invite & discover** — branded invite links that connect you with friends on signup,
  plus a Discover page for finding people.
- **Share anywhere** — every spec has a login-free share link that unfurls into a
  richly-designed preview card in Messages, social apps, and more.

## Engineering highlights

A few of the more interesting pieces under the hood:

- **Ingredient & bottle vocabulary system** — a canonicalization layer that collapses
  messy free-text entries ("aperol", "Aperol ", "APEROL") into clean, deduplicated
  records, remembers custom entries, and keeps the catalog tidy as it grows — with a
  moderation queue for reviewing new additions.
- **Generated share-card images** — each spec's link-preview card is rendered as a
  1200×630 PNG on the server with GD and bundled fonts (no headless browser required),
  cached and regenerated on edit.
- **Hotwire Turbo** — SPA-style navigation for an app-like feel on top of server-rendered
  Blade, with Alpine.js for interactivity.
- **Built for discovery** — per-page titles and descriptions, schema.org `Recipe`
  structured data for rich search results, and a dynamic XML sitemap.
- **Thoughtful media handling** — user photo uploads with server-side resizing, graceful
  fallbacks, and a consistent visual frame so the catalog always looks finished.

## Tech stack

| Layer | Tools |
|---|---|
| **Backend** | Laravel 12, PHP 8.4 |
| **Frontend** | Blade, Alpine.js, Tailwind CSS, Hotwire Turbo, Vite |
| **Database** | PostgreSQL (production & local) |
| **Auth** | Laravel Breeze + Socialite (Google) |
| **Hosting** | Laravel Cloud, Cloudflare R2 (object storage) |

## Design

Specs leans into an evening-at-the-bar aesthetic — a deep velvet-crimson, botanical green,
and brass palette on a warm ground, with a serif display face and an ambient "fireplace"
accent. The design system is token-driven and fully theme-aware (light and dark).

---

<sub>© Specs. Released under the MIT License.</sub>
