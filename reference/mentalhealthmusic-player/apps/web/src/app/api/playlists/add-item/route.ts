import { addToPlaylist } from '../../utils/library';

export async function POST(request: Request) {
  const body = await request.json();
  if (!body.playlistId || !body.trackId)
    return Response.json({ error: 'playlistId and trackId are required' }, { status: 400 });
  await addToPlaylist(body.playlistId, body.trackId);
  return Response.json({ ok: true });
}
