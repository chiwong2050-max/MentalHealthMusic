import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';

export default function PrivacyPage() {
  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Privacy Policy</h1>
        <div className="mt-4 space-y-3 text-sm text-[#C9C3E3]">
          <p>We keep this simple, because we collect very little.</p>
          <p>
            <strong className="text-white">What we store.</strong> Anonymous counts of listening
            (day and total seconds), your favourites and playlists (linked to a random key stored in
            your browser, not your identity), and any message you send us through a form.
          </p>
          <p>
            <strong className="text-white">What we do not store.</strong> We do not ask for your
            name, we do not use advertising trackers, and we do not sell data. There are no accounts
            unless you choose to sign in.
          </p>
          <p>
            <strong className="text-white">Messages you send.</strong> If you use a report or
            feedback form, we store what you write so we can fix problems. Include an email only if
            you would like a reply.
          </p>
          <p>
            <strong className="text-white">Questions?</strong> Use the form in the footer of any
            page and we will do our best to help.
          </p>
        </div>
      </main>
      <FooterReportForm page="/privacy" />
    </div>
  );
}
