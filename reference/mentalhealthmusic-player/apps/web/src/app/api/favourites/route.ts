import { listFavourites, toggleFavourite } from '../../utils/library';

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const deviceKey = searchParams.get('deviceKey');
  if (!deviceKey) return Response.json({ error: 'deviceKey is required' }, { status: 400 });
  const tracks = await listFavourites(deviceKey);
  return Response.json({ tracks });
}

export async function POST(request: Request) {
  const body = await request.json();
  if (!body.deviceKey || !body.trackId)
    return Response.json({ error: 'deviceKey and trackId are required' }, { status: 400 });
  const added = await toggleFavourite(body.deviceKey, body.trackId);
  return Response.json({ added });
}
