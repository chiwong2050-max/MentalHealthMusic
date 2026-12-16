import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';

const FAQS = [
  {
    q: 'Is this really free?',
    a: 'Yes. There is nothing to buy and no account needed. The app is supported by the team that built it.',
  },
  {
    q: 'Do the sounds use my data?',
    a: 'No. The generated sounds are made in your browser, so they work even on a slow connection.',
  },
  {
    q: 'Is this therapy or medical treatment?',
    a: 'No. This app offers relaxation sounds only. It is not medical advice. If you need support, please see the Need to talk? page.',
  },
  {
    q: 'Can I use the sounds while I fall asleep?',
    a: 'Yes — try the sleep timer on the player. It fades the sound out gently after 15, 30, 45 or 60 minutes.',
  },
  {
    q: 'Where does the music come from?',
    a: 'Most sounds are generated in your browser. Any linked audio is openly licensed (Creative Commons or public domain) and always credited on its track page.',
  },
];

export default function FAQPage() {
  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">FAQ</h1>
        <div className="mt-6 space-y-4">
          {FAQS.map((f) => (
            <details key={f.q} className="rounded-xl border border-white/15 bg-white/5 p-4">
              <summary className="cursor-pointer font-medium">{f.q}</summary>
              <p className="mt-2 text-sm text-[#C9C3E3]">{f.a}</p>
            </details>
          ))}
        </div>
      </main>
      <FooterReportForm page="/faq" />
    </div>
  );
}
