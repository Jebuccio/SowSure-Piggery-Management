<?php
declare(strict_types=1);
$appName = 'SOWSURE';
$contactEmail = 'johnkennethernbay3@gmail.com';
$baseUrl = 'https://sowsure-piggery-management.onrender.com';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Data Deletion - <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    body {
      font-family: system-ui, -apple-system, sans-serif;
      max-width: 720px;
      margin: 40px auto;
      padding: 0 20px;
      line-height: 1.6;
      color: #1f2933;
      background: #f8faf7;
    }
    .card {
      background: #ffffff;
      border: 1px solid #d9e2ec;
      border-radius: 12px;
      padding: 28px;
    }
    h1 {
      margin-top: 0;
      color: #1b4332;
    }
    a {
      color: #1b4332;
    }
  </style>
</head>
<body>
  <main class="card">
    <h1>User Data Deletion Instructions</h1>
    <p>
      <strong><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></strong> respects your right to control your personal and piggery farm data, including information connected through Facebook Login.
    </p>
    <h2>How to Request Data or Account Deletion</h2>
    <ol>
      <li>Send an email to <a href="mailto:<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?></a> with the subject line <strong>"Data Deletion Request - SOWSURE"</strong>.</li>
      <li>Include the email address or username associated with your <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?> account so we can verify ownership.</li>
      <li>Once verified, we remove your profile and associated farm records (sows, breeding records, care activities, and uploaded photos) from our active system.</li>
    </ol>
    <p>
      Return to <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?></a>.
    </p>
  </main>
</body>
</html>