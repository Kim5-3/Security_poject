<?php
declare(strict_types=1);

/* Privacy Notice (handout 4.3) - Data Privacy Act of 2012 (RA 10173). */

page_start('Privacy Notice', ['body_class' => 'page-privacy']);
?>
<section class="container prose-layout">
  <article class="card prose">
    <p class="eyebrow">Data Privacy Act of 2012 · Republic Act No. 10173</p>
    <h1>Privacy Notice</h1>
    <p class="lead"><?= e(SYSTEM_NAME) ?> respects your privacy. This notice explains what personal information we collect when you register, why we need it, how we protect it, how long we keep it, and who to contact.</p>

    <h2>1. What we collect</h2>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Information</th><th>Why we need it</th></tr></thead>
        <tbody>
          <tr><td>ID Number</td><td>Your unique account identifier.</td></tr>
          <tr><td>First, middle and family name, name extension</td><td>To identify you and address you correctly.</td></tr>
          <tr><td>Birthdate and age</td><td>To confirm you are at least 18 years old.</td></tr>
          <tr><td>Address (purok/street, barangay, city, province, country, ZIP)</td><td>To match you with boarding houses in your area and confirm your identity.</td></tr>
          <tr><td>Email address</td><td>To send verification codes, log-in codes and security alerts.</td></tr>
          <tr><td>Username and password</td><td>To let you sign in. The password is stored only as a one-way hash.</td></tr>
          <tr><td>Three security questions and answers</td><td>To verify you if you forget your password. Answers are stored only as one-way hashes.</td></tr>
          <tr><td>Contact number</td><td>So boarding-house owners and renters can reach each other. Stored encrypted (AES-256).</td></tr>
          <tr><td>Account type</td><td>To show boarding houses that fit your needs.</td></tr>
          <tr><td>Valid ID expiration date</td><td>To confirm you hold a valid, unexpired ID if a dispute or scam has to be resolved. We keep only the date, never the ID number or a picture of it.</td></tr>
          <tr><td>School, workplace or business</td><td>So boarding-house owners know who is asking for a room.</td></tr>
          <tr><td>Boarding house listings (owners only): name, address, price, rooms, amenities, rules, contact number and email, photos</td><td>So renters can find and contact your boarding house. Shown only to signed-in members, and only after an administrator approves it. You can edit, hide or delete it at any time.</td></tr>
          <tr><td>Security records: IP address, browser/device, time of each sign-in event</td><td>To detect and stop attacks on your account and to alert you.</td></tr>
        </tbody>
      </table>
    </div>
    <p>We collect only what the system needs. We do not sell or share your information with third parties.</p>

    <h2>2. How we protect it</h2>
    <ul>
      <li>Passwords, security answers and one-time codes are <b>hashed</b> - nobody, including administrators, can read them.</li>
      <li>Your contact number is <b>encrypted with AES-256</b> and shown only to you.</li>
      <li>Sign-in requires your password and a one-time email code; repeated failures lock the account and block the network.</li>
      <li>Only administrators can view security records, and every view is itself logged.</li>
      <li>Database and email credentials are kept outside the website and never shared.</li>
    </ul>

    <h2>3. How long we keep it</h2>
    <p>Account information is kept while your account is active and for up to one (1) year after you ask us to close it. Security records are kept for one (1) year for investigation, then deleted. One-time codes stop working after <?= OTP_EXPIRY_MINUTES ?> minutes.</p>

    <h2>4. Your rights</h2>
    <p>Under RA 10173 you have the right to be informed, to access, to correct, to object, to erasure or blocking, to data portability, and to file a complaint with the National Privacy Commission.</p>

    <h2>5. Contact us</h2>
    <p>For privacy questions or requests, contact the BoardMap Security Data Protection Officer at <b><?= e((string)config('smtp_from', 'the system email')) ?></b>. You may also contact the National Privacy Commission at <b>privacy.gov.ph</b>.</p>

    <p class="muted small">Last updated: <?= e(date('F j, Y')) ?></p>
    <p><a class="btn btn-primary" href="/register">Back to registration</a></p>
  </article>
</section>
<?php
page_end();
