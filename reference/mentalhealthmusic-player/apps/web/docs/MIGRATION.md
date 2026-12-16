# Migration guide

How to run MentalHealthMusic-Player on your own server, and how to fold it into an existing site.

## 1. Run it standalone

1. **Requirements:** Node.js 20+, a PostgreSQL database.
2. **Install:** `yarn install` at the repository root.
3. **Configure:** copy `.env.example` to `.env` and fill in:
   - `DATABASE_URL` — your Postgres connection string
   - `ADMIN_KEY` — passcode for the Admin page
   - `NEXT_PUBLIC_SITE_NAME`, `NEXT_PUBLIC_SITE_TAGLINE`, `NEXT_PUBLIC_DISCLAIMER`, `NEXT_PUBLIC_DEFAULT_COUNTRY` — site copy and defaults
4. **Create the tables:** run the SQL in the database migration (see the `MentalHealthMusic DB` schema — moods, tracks, playlists, playlist_items, favourites, listening_sessions, sleep_timer_settings, feedback, reports, audit_log).
5. **Build and run:**
   ```bash
   yarn workspace web build
   yarn workspace web start
   ```
6. The app is now served on port 3000. Put it behind nginx or Caddy for HTTPS.

## 2. Embed it in an existing site

The main tool is a full player at `/embed` with no header or footer, designed for iframes:

```html
<iframe
  src="https://your-server.example/embed"
  width="100%"
  height="420"
  style="border:0; border-radius: 12px;"
  title="Calm sounds player"
  allow="autoplay"
></iframe>
```

For a WordPress site, paste that iframe into a "Custom HTML" block on any page or post.

## 3. Port it into an existing site as a plugin

The business logic is kept separate from the screens on purpose:

- **API layer:** `src/app/api/utils/library.ts` — every database function (list tracks, get track, playlists, favourites, sessions, feedback, reports, admin create). To port to WordPress, re-implement these functions as PHP calling the same table names, or point the app at your own REST endpoints.
- **Screens:** `src/app/**/page.tsx` — each page only calls the API layer, never the database directly.
- **Audio engine:** `src/lib/audio-engine.ts` — pure Web Audio API, no backend needed. This file can be copied into any project as-is.
- **Player state:** `src/lib/player-store.ts` — zustand store; swap for your own state library if needed.
- **Settings:** every user-facing string and default comes from environment variables (see `.env.example`), so nothing is hard-coded.

## 4. Content rules to keep

- Only audio you own or that is openly licensed (Creative Commons, public domain), always with credit.
- No YouTube ripping, no copyrighted tracks, no paid APIs, no live AI features.
- Keep the "not medical advice" disclaimer visible on every page.
