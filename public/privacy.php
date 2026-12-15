<?php
declare(strict_types=1);
$appName = 'SOWSURE';
$contactEmail = 'johnkennethernbay3@gmail.com';
$siteUrl = 'https://sowsure-piggery-management.onrender.com';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Privacy &amp; Data Deletion - <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    body {
      font-family: system-ui, -apple-system, sans-serif;
      max-width: 760px;
      margin: 40px auto;
      padding: 0 20px;
      line-height: 1.6;
      color: #1f2933;
      background: #f4f7f5;
    }
    .card {
      background: #ffffff;
      border: 1px solid #d9e2ec;
      border-radius: 12px;
      padding: 28px;
    }
    h1, h2 {
      color: #1b4332;
    }
    h1 {
      margin-top: 0;
    }
    a {
      color: #1b4332;
    }
  </style>
</head>
<body>
  <main class="card">
    <h1>Privacy Policy &amp; User Data Deletion</h1>
    <p>
      <strong><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></strong> is a piggery farm record-keeping and management web application. We use account and farm data only to operate your account, manage herd and care records, and support requested features.
    </p>

    <section id="data-deletion">
      <h2>User Data Deletion Instructions</h2>
      <p>If you want to delete your <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?> account or request deletion of your data (including data associated with Facebook Login):</p>
      <ol>
        <li>Send an email to <a href="mailto:<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?></a> with the subject <strong>"Data Deletion Request - SOWSURE"</strong>.</li>
        <li>Include the email address or username linked to your <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?> account so we can verify your request.</li>
        <li>Once verified, we delete your profile and associated farm records (sows, breeding records, care activities, and uploaded photos).</li>
      </ol>
    </section>

    <p>
      Back to <a href="<?= htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') ?></a>.
    </p>
  </main>
</body>
</html>