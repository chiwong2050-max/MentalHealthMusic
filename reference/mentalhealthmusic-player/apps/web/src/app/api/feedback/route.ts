import { submitFeedback } from '../../utils/library';

export async function POST(request: Request) {
  const body = await request.json();
  if (!body.message || !body.message.trim())
    return Response.json({ error: 'Please write a short message.' }, { status: 400 });
  await submitFeedback({
    kind: body.kind || 'feedback',
    message: body.message.trim(),
    email: body.email || undefined,
    page: body.page || undefined,
    deviceKey: body.deviceKey || undefined,
  });
  return Response.json({ ok: true });
}
