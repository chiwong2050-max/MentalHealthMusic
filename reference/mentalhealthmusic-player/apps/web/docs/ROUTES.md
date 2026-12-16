# Routes

## Pages

| Route | What it does |
|---|---|
| `/` | Home — headline, mood tiles, "Start calm sound" button, continue-where-you-left-off, featured playlists |
| `/mood/[slug]` | Tracks for one mood (calm, sleep, focus, uplifting, nature, rain, ocean, gratitude) with sort and page numbers |
| `/track/[slug]` | Track details, credit and licence, Play, Favourite, Add to playlist, Share, Report |
| `/breathing` | Guided breathing circle (4 in, 4 hold, 6 out) with reduced-motion option |
| `/playlists` | Create and manage playlists |
| `/shared/[code]` | View a shared playlist |
| `/favourites` | Favourited sounds and recently played |
| `/need-to-talk` | Supportive text and country helplines |
| `/about` | About the app |
| `/faq` | Frequently asked questions |
| `/terms` | Plain Terms of Use |
| `/privacy` | Plain Privacy Policy |
| `/contact` | Contact form |
| `/report-problem` | Report a problem form |
| `/admin` | Admin: add openly licensed tracks (requires admin key) |
| `/embed` | Embeddable player — no header or footer, works inside an iframe |

## API routes

| Route | Method | What it does |
|---|---|---|
| `/api/tracks` | GET | List tracks. Query: `mood`, `search`, `sort` (az/newest/most), `page`, `perPage` |
| `/api/tracks/[slug]` | GET | Get one track by slug |
| `/api/tracks/[slug]` | POST | Increment play count for a track |
| `/api/playlists` | GET | Get a playlist by `?code=` |
| `/api/playlists` | POST | Create a playlist (`name`, optional `trackId`, `deviceKey`) |
| `/api/playlists/add-item` | POST | Add a track to a playlist (`playlistId`, `trackId`) |
| `/api/playlists/featured` | GET | List featured playlists |
| `/api/favourites` | GET | List favourites for `?deviceKey=` |
| `/api/favourites` | POST | Toggle favourite (`deviceKey`, `trackId`) |
| `/api/sessions` | POST | Log an anonymous listening session (`deviceKey`, `trackId`, `seconds`) |
| `/api/feedback` | POST | Store feedback or a problem report (`message`, `email`, `page`) |
| `/api/reports` | POST | Report a track (`trackId`, `reason`, `details`) |
| `/api/admin/tracks` | POST | Create a track. Requires `x-admin-key` header matching `ADMIN_KEY` |

## Database tables

`moods`, `tracks`, `playlists`, `playlist_items`, `favourites`,
`listening_sessions`, `sleep_timer_settings`, `feedback`, `reports`, `audit_log`.
