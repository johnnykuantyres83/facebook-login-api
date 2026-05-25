<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
start_app_session();
$config = app_config();
$user = $_SESSION['facebook_user'] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <main class="shell">
    <section class="card">
      <p class="eyebrow">Facebook Login API</p>
      <h1>Sign in with Facebook</h1>
      <p class="lede">
        This demo validates the access token on the server and stores the profile in a session.
      </p>

      <?php if ($config['facebook_app_id'] === ''): ?>
        <div class="notice error">
          Set <code>FACEBOOK_APP_ID</code> and <code>FACEBOOK_APP_SECRET</code> in <code>.env</code>.
        </div>
      <?php endif; ?>

      <div id="status" class="notice <?php echo $user ? 'success' : 'muted'; ?>">
        <?php if ($user): ?>
          Logged in as <strong><?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
        <?php else: ?>
          Not logged in yet
        <?php endif; ?>
      </div>

      <div class="actions">
        <button id="fbLogin" class="btn primary" type="button">Continue with Facebook</button>
        <button id="refreshProfile" class="btn" type="button">Refresh session</button>
        <button id="logout" class="btn danger" type="button">Logout</button>
      </div>

      <pre id="output" class="output"><?php echo htmlspecialchars(json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?></pre>
    </section>
  </main>

  <script>
    window.FB_APP_ID = <?php echo json_encode($config['facebook_app_id']); ?>;
    window.API_BASE = <?php echo json_encode(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\')); ?>;
  </script>
  <script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js"></script>
  <script src="assets/app.js"></script>
</body>
</html>

