import { listTracks } from '../../utils/library';

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const result = await listTracks({
    mood: searchParams.get('mood') || undefined,
    search: searchParams.get('search') || undefined,
    sort: (searchParams.get('sort') as 'az' | 'newest' | 'most') || 'az',
    page: Number(searchParams.get('page') || 1),
    perPage: Number(searchParams.get('perPage') || 12),
  });
  return Response.json(result);
}
