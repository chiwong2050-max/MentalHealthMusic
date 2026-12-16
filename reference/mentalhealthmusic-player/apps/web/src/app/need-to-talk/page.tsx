import Link from 'next/link';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import { HELPLINES } from '@/lib/config';

export default function NeedToTalkPage() {
  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Need to talk?</h1>
        <div className="mt-4 space-y-3 text-[#C9C3E3]">
          <p>
            If things feel heavy right now, you do not have to carry it alone. Talking to someone
            who is trained to listen can help — a friend, a family member, or one of the free
            services below.
          </p>
          <p>
            If you or someone else is in immediate danger, call your local emergency number straight
            away.
          </p>
        </div>

        <h2 className="mt-8 text-xl font-semibold">Free helplines</h2>
        <ul className="mt-3 space-y-2">
          {HELPLINES.map((h) => (
            <li key={h.country} className="rounded-xl border border-white/15 bg-white/5 p-4">
              <p className="font-medium">{h.country}</p>
              {h.lines.map((l) => (
                <p key={l} className="text-sm text-[#C9C3E3]">
                  {l}
                </p>
              ))}
            </li>
          ))}
        </ul>

        <p className="mt-6 text-sm text-[#8F89AD]">
          This app offers relaxation sounds only. It is not medical advice, and it cannot respond to
          messages. Please reach out to one of the services above, or someone you trust.
        </p>

        <Link
          href="/"
          className="mt-8 inline-block rounded-full border border-white/25 px-6 py-3 text-sm hover:bg-white/10"
        >
          Back to calm sounds
        </Link>
      </main>
      <FooterReportForm page="/need-to-talk" />
    </div>
  );
}
