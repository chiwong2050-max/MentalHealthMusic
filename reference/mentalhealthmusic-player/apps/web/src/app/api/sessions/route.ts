import { logSession } from '../../utils/library';

export async function POST(request: Request) {
  const body = await request.json();
  await logSession(body.deviceKey || null, body.trackId || null, body.seconds || 0);
  return Response.json({ ok: true });
}
