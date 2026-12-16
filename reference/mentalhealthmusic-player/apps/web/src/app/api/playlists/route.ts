import { createPlaylist, addToPlaylist, getPlaylistByCode } from '../../utils/library';

export async function POST(request: Request) {
  const body = await request.json();
  if (!body.name) return Response.json({ error: 'Name is required' }, { status: 400 });
  const playlist = await createPlaylist(body.name, body.deviceKey || null);
  if (body.trackId) await addToPlaylist(playlist.id, body.trackId);
  return Response.json(playlist);
}

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const code = searchParams.get('code');
  if (!code) return Response.json({ error: 'code is required' }, { status: 400 });
  const playlist = await getPlaylistByCode(code);
  if (!playlist) return Response.json({ error: 'Not found' }, { status: 404 });
  return Response.json(playlist);
}
