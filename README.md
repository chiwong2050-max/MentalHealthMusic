# MentalHealthMusic (starter for E:\Trae2\MentalHealthMusic)

This folder is the starting point for the **mentalhealthmusic.app** Trae project
and the GitHub repo **https://github.com/chiwong2050-max/MentalHealthMusic**
(branch `main`).

mentalhealthmusic.app is a **WordPress** site on OVH1. Nearly all of its own
code lives in WordPress must-use plugins (`wp-content/mu-plugins/`), plus a
few small PHP and JS files in the web root. The files below were copied from
the live site on 15 Dec 2026. They hold only code: no WordPress core, no
theme, no uploads, no song pages, no /cards/ pages, no database, no audio,
no passwords or keys.

## Layout

Paths map to the live site like this (site root on OVH1:
`/var/www/sites/mentalhealthmusic.app/public_html/`):

    wp-content/mu-plugins/      -> wp-content/mu-plugins/
      zz-mhm-config.php           brand, moods, helplines, ad switch (ads off)
      zz-mhm-core.php             songs, quotes, moods, app front end, menu
      zz-mhm-v2.php               song player, sleep timer, Help near me, help directory, sitemap
      zz-mhm-dir.php, zz-mhm-guides.php, zz-mhm-hour.php, zz-mhm-share.php,
      zz-mhm-videos.php, zz-mhm-ask.php, zz-mhm-contact.php, zz-music-hero.php
                                  the other mentalhealthmusic pages
      zz-*.php, 00-*.php          shared site features (PWA, feedback, share,
                                  SEO, support inbox ...) used by this site
      mhm-assets/                 app icons
    mhm-api.php                 -> mhm-api.php        light JSON API: songs per mood, play stats
    mhm-near.php                -> mhm-near.php       help-near-me search (reads private/services.sqlite)
    og-card.php, og-song.php    -> same               share preview images
    aw-*.js, cm-share.js, mhm-share.js -> same        share / local-first scripts
    forgot-password/            -> forgot-password/   password reset stub
    local-first/                -> local-first/       generated country JSON used by aw-local-first.js
    new-songs/index.html        -> new-songs/         new songs page
    private/ogcard.php          -> ../private/ogcard.php (outside the web root)
    robots.txt, .htaccess       -> same
    reference/                  -> READ-ONLY. Do not edit, do not deploy.
      mentalhealthmusic-player/   old Anything.com export, for porting the logic only

**Left on the server (not in this starter):** WordPress core and theme, the
2,700+ generated `song/` pages, `/cards/`, the song audio and covers (served
from `/a/` and `/c/`), and the private data files (catalog.json,
song_meta.json, lyrics.sqlite, services.sqlite, stats). The bot's deploy
copies only the files in this repo and never deletes server files.

**Left out on purpose:** `wp-content/mu-plugins/zz-adsense-loader.php` (ad
code; ads stay off). Do not add ad code.

## The add-on: calm sound mixer + breathing page

Port the **logic and screens** of `reference/mentalhealthmusic-player/` into
this site as a new must-use plugin, for example
`wp-content/mu-plugins/zz-mhm-calm.php` (plus its JS if needed). Do not copy
the Next.js code over.

- Read first: `reference/mentalhealthmusic-player/history/chat.md` (the first
  "You" message is the full spec), `apps/web/docs/ROUTES.md`,
  `apps/web/src/lib/audio-engine.ts` (7 sounds made in the browser: gentle
  rain, ocean waves, soft wind, fireplace, brown noise, pink noise, gentle
  chimes; no audio files, so no bandwidth cost),
  `apps/web/src/app/breathing/page.tsx` (guided breathing, 4 in, 4 hold, 6 out,
  with a reduced-motion option).
- The old export does not build (7 errors, missing helper files, Postgres +
  better-auth). Treat it as a reference only.
- Port: the Calm sounds mixer with volume controls and a sleep timer, and a
  `/breathing/` page. Optional: share a playlist by short code
  (`/shared/<code>/`) if the live site has nothing like it.
- Leave out: the /need-to-talk page and any phone numbers in it (the live
  site already has verified crisis lines; never add unverified numbers), and
  the Anything player, admin, login and database.
- Put the new module behind a switch that is **OFF by default**:

      if (!defined('MHM_CALM_ON')) {
          define('MHM_CALM_ON', false);
      }

  While it is off the module must register nothing (no hooks, routes, menu
  items or screens). The bot turns it on later, after checking.
- Suggested pages: `/calm-sounds/` and `/breathing/`. Plain JS with the Web
  Audio API, loaded only on those pages. Sounds start only after a tap.
- Keep the "not medical advice" / "support, not a cure" wording. Songs and
  sounds are wellbeing support, never treatment.
- Keep the site's look, menu, colours and rules. Keep it light and fast.

## Checks

There is no test suite for this site. At least run a PHP syntax check on every
PHP file you add or change:

    php -l wp-content/mu-plugins/zz-mhm-calm.php

If you have PHP and WordPress locally you can also open the pages, but the bot
does the real staging check on the server before anything goes live.

## Rules

- Never put a password, key, token or database address in code or commits.
- Do not deploy and do not change DNS or Cloudflare. Push to `main`; the bot
  deploys after Tezza says it is pushed.
- No payments, no AdSense changes.
- End every task by committing and pushing to `main`.
