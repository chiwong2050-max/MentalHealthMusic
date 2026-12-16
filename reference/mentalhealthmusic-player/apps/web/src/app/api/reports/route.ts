import { submitReport } from '../../utils/library';

export async function POST(request: Request) {
  const body = await request.json();
  await submitReport({
    trackId: body.trackId || null,
    reason: body.reason || null,
    details: body.details || null,
    deviceKey: body.deviceKey || null,
  });
  return Response.json({ ok: true });
}
