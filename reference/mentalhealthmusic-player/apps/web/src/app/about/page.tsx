import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import { siteName } from '@/lib/config';

export default function AboutPage() {
  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">About {siteName}</h1>
        <div className="mt-4 space-y-3 text-[#C9C3E3]">
          <p>
            {siteName} is a free, calm space for gentle sounds. Everything here is made to help you
            rest, sleep, or focus — nothing to buy, nothing to sign up for.
          </p>
          <p>
            Most of the sounds are generated right in your browser, so they work instantly and use
            no data. Where we link to other audio, it is openly licensed (Creative Commons or public
            domain) and always credited.
          </p>
          <p className="font-medium text-white">
            This app is not medical advice. If you are struggling, please reach out to a health
            professional or one of the free helplines on our Need to talk? page.
          </p>
        </div>
      </main>
      <FooterReportForm page="/about" />
    </div>
  );
}
