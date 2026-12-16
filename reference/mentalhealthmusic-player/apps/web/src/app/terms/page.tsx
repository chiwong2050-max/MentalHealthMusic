import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';

export default function TermsPage() {
  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Terms of Use</h1>
        <div className="mt-4 space-y-3 text-sm text-[#C9C3E3]">
          <p>By using this website you agree to these simple terms.</p>
          <p>
            <strong className="text-white">What this is.</strong> A free website for listening to
            calm, generated and openly licensed sounds. It is provided as-is, with no guarantee that
            it will always be available or suit every need.
          </p>
          <p>
            <strong className="text-white">Not medical advice.</strong> Nothing here is medical
            advice, diagnosis or treatment. If you have health concerns, please speak with a
            qualified professional.
          </p>
          <p>
            <strong className="text-white">Your use.</strong> Please use the site kindly and
            lawfully. Do not attempt to break it, overload it, or use it to send harmful content.
          </p>
          <p>
            <strong className="text-white">Content.</strong> Generated sounds are ours. Linked audio
            is openly licensed and credited. If you believe something here infringes your rights,
            use the report form on any page and we will look into it.
          </p>
          <p>
            <strong className="text-white">Changes.</strong> We may update these terms from time to
            time. The current version is always on this page.
          </p>
        </div>
      </main>
      <FooterReportForm page="/terms" />
    </div>
  );
}
