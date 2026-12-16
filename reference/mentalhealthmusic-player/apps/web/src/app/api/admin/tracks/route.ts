import { createTrack } from '../../utils/library';

export async function POST(request: Request) {
  const body = await request.json();
  const adminKey = request.headers.get('x-admin-key');
  if (!process.env.ADMIN_KEY || adminKey !== process.env.ADMIN_KEY) {
    return Response.json({ error: 'Not authorised' }, { status: 401 });
  }
  if (!body.title || !body.audioUrl)
    return Response.json({ error: 'Title and audio URL are required' }, { status: 400 });
  const slug =
    body.slug ||
    body.title
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '');
  try {
    const track = await createTrack({
      slug,
      title: body.title,
      artist: body.artist || 'Unknown artist',
      licence: body.licence || 'Creative Commons',
      credit_url: body.creditUrl || null,
      audio_url: body.audioUrl,
      kind: body.kind || 'file',
      mood: body.mood || null,
      duration_s: body.durationS ? Number(body.durationS) : null,
    });
    return Response.json(track);
  } catch {
    return Response.json(
      { error: 'Could not save track. The web address may already be used.' },
      { status: 400 }
    );
  }
}
