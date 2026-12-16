import { listFeaturedPlaylists } from '../../utils/library';

export async function GET() {
  const playlists = await listFeaturedPlaylists();
  return Response.json({ playlists });
}
