import Link from 'next/link';
import Header from '@/components/Header';

export default function NotFound() {
  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 py-16 text-center">
        <h1 className="text-3xl font-semibold">Page not found</h1>
        <p className="mt-2 text-[#C9C3E3]">That page does not exist, but calm is close by.</p>
        <Link
          href="/"
          className="mt-6 inline-block rounded-full bg-[#6C5CE7] px-6 py-3 text-sm text-white"
        >
          Back to home
        </Link>
      </main>
    </div>
  );
}
