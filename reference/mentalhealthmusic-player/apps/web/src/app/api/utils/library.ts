import sql from '@/app/api/utils/sql';

export type Track = {
  id: number;
  slug: string;
  title: string;
  artist: string;
  licence: string;
  credit_url: string | null;
  audio_url: string | null;
  kind: string;
  mood: string | null;
  duration_s: number | null;
  status: string;
  play_count: number;
};

export async function listTracks(opts: {
  mood?: string;
  search?: string;
  sort?: 'az' | 'newest' | 'most';
  page?: number;
  perPage?: number;
}) {
  const perPage = opts.perPage ?? 12;
  const page = Math.max(1, opts.page ?? 1);
  const offset = (page - 1) * perPage;
  const where: string[] = ["status = 'published'"];
  const values: unknown[] = [];
  if (opts.mood) {
    values.push(opts.mood);
    where.push(`mood = $${values.length}`);
  }
  if (opts.search) {
    values.push(`%${opts.search}%`);
    where.push(`(title ILIKE $${values.length} OR artist ILIKE $${values.length})`);
  }
  const orderBy =
    opts.sort === 'az'
      ? 'title ASC'
      : opts.sort === 'most'
        ? 'play_count DESC, title ASC'
        : 'created_at DESC, title ASC';
  const whereSql = where.join(' AND ');
  const countRows = await sql(`SELECT COUNT(*)::int AS n FROM tracks WHERE ${whereSql}`, values);
  const total = countRows[0]?.n ?? 0;
  const rows = await sql(
    `SELECT * FROM tracks WHERE ${whereSql} ORDER BY ${orderBy} LIMIT ${perPage} OFFSET ${offset}`,
    values
  );
  return { tracks: rows as Track[], total, page, perPage };
}

export async function getTrackBySlug(slug: string) {
  const rows = await sql`SELECT * FROM tracks WHERE slug = ${slug} AND status = 'published'`;
  return (rows[0] as Track) || null;
}

export async function incrementPlayCount(id: number) {
  await sql`UPDATE tracks SET play_count = play_count + 1 WHERE id = ${id}`;
}

export async function listFeaturedPlaylists() {
  const rows =
    await sql`SELECT * FROM playlists WHERE is_featured = true ORDER BY created_at DESC LIMIT 4`;
  return rows;
}

export async function getPlaylistByCode(code: string) {
  const rows = await sql`SELECT * FROM playlists WHERE share_code = ${code}`;
  if (!rows[0]) return null;
  const items = await sql(
    `SELECT t.* FROM playlist_items pi JOIN tracks t ON t.id = pi.track_id
     WHERE pi.playlist_id = $1 ORDER BY pi.position ASC`,
    [rows[0].id]
  );
  return { ...rows[0], items };
}

export async function createPlaylist(name: string, ownerKey: string | null) {
  const code = Math.random().toString(36).slice(2, 10);
  const rows = await sql(
    `INSERT INTO playlists (name, share_code, owner_key) VALUES ($1, $2, $3) RETURNING *`,
    [name, code, ownerKey]
  );
  return rows[0];
}

export async function addToPlaylist(playlistId: number, trackId: number) {
  const rows = await sql(
    `SELECT COALESCE(MAX(position), 0) + 1 AS next FROM playlist_items WHERE playlist_id = $1`,
    [playlistId]
  );
  const pos = rows[0]?.next ?? 1;
  await sql(`INSERT INTO playlist_items (playlist_id, track_id, position) VALUES ($1, $2, $3)`, [
    playlistId,
    trackId,
    pos,
  ]);
}

export async function toggleFavourite(deviceKey: string, trackId: number) {
  const existing = await sql(`SELECT id FROM favourites WHERE device_key = $1 AND track_id = $2`, [
    deviceKey,
    trackId,
  ]);
  if (existing[0]) {
    await sql`DELETE FROM favourites WHERE id = ${existing[0].id}`;
    return false;
  }
  await sql(`INSERT INTO favourites (device_key, track_id) VALUES ($1, $2)`, [deviceKey, trackId]);
  return true;
}

export async function listFavourites(deviceKey: string) {
  return sql(
    `SELECT t.* FROM favourites f JOIN tracks t ON t.id = f.track_id
     WHERE f.device_key = $1 ORDER BY f.created_at DESC`,
    [deviceKey]
  );
}

export async function logSession(
  deviceKey: string | null,
  trackId: number | null,
  seconds: number
) {
  await sql(`INSERT INTO listening_sessions (device_key, track_id, seconds) VALUES ($1, $2, $3)`, [
    deviceKey,
    trackId,
    seconds,
  ]);
}

export async function submitFeedback(data: {
  kind?: string;
  message: string;
  email?: string;
  page?: string;
  deviceKey?: string;
}) {
  await sql(
    `INSERT INTO feedback (kind, message, email, page, device_key) VALUES ($1, $2, $3, $4, $5)`,
    [
      data.kind || 'feedback',
      data.message,
      data.email || null,
      data.page || null,
      data.deviceKey || null,
    ]
  );
}

export async function submitReport(data: {
  trackId?: number | null;
  reason?: string;
  details?: string;
  deviceKey?: string;
}) {
  await sql(`INSERT INTO reports (track_id, reason, details, device_key) VALUES ($1, $2, $3, $4)`, [
    data.trackId || null,
    data.reason || null,
    data.details || null,
    data.deviceKey || null,
  ]);
}

export async function createTrack(data: {
  slug: string;
  title: string;
  artist: string;
  licence: string;
  credit_url?: string | null;
  audio_url?: string | null;
  kind: string;
  mood?: string | null;
  duration_s?: number | null;
}) {
  const rows = await sql(
    `INSERT INTO tracks (slug, title, artist, licence, credit_url, audio_url, kind, mood, duration_s)
     VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9) RETURNING *`,
    [
      data.slug,
      data.title,
      data.artist,
      data.licence,
      data.credit_url || null,
      data.audio_url || null,
      data.kind,
      data.mood || null,
      data.duration_s || null,
    ]
  );
  await sql(`INSERT INTO audit_log (action, detail) VALUES ($1, $2)`, [
    'create_track',
    `Added track: ${data.title}`,
  ]);
  return rows[0];
}
