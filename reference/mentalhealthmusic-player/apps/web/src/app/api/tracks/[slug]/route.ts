import { getTrackBySlug, incrementPlayCount } from '../../../utils/library';

export async function GET(request: Request, { params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const track = await getTrackBySlug(slug);
  if (!track) return Response.json({ error: 'Not found' }, { status: 404 });
  return Response.json(track);
}

export async function POST(request: Request, { params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const track = await getTrackBySlug(slug);
  if (!track) return Response.json({ error: 'Not found' }, { status: 404 });
  await incrementPlayCount(track.id);
  return Response.json({ ok: true });
}
