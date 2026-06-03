<?php
/**
 * Sarvam Chatbot — Admin Panel
 * Password-protected dashboard to update all chatbot data.
 * Employees edit here — chatbot updates instantly.
 */

// ── Change this password ──────────────────────────────────────────────────────
define('ADMIN_PASSWORD', 'sarvam@2026');

// ── Paths ─────────────────────────────────────────────────────────────────────
define('DATA_FILE', dirname(__DIR__) . '/data.php');

session_start();

// ── Auth ─────────────────────────────────────────────────────────────────────
if (isset($_POST['login'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin'] = true;
    } else {
        $loginError = 'Incorrect password. Please try again.';
    }
}
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ── Save handler ──────────────────────────────────────────────────────────────
$saved = false;
$saveError = '';

if (!empty($_SESSION['admin']) && isset($_POST['save'])) {
    $d = require DATA_FILE;

    // Institute
    $d['institute_name']    = trim($_POST['institute_name']);
    $d['phones']            = array_filter(array_map('trim', explode("\n", $_POST['phones'])));
    $d['register_offline']  = trim($_POST['register_offline']);
    $d['register_online']   = trim($_POST['register_online']);

    // Batches
    foreach ($d['batches'] as $key => &$batch) {
        $batch['name']       = trim($_POST["batch_{$key}_name"]);
        $batch['for']        = trim($_POST["batch_{$key}_for"]);
        $batch['medium']     = trim($_POST["batch_{$key}_medium"]) ?: null;
        $batch['mode']       = trim($_POST["batch_{$key}_mode"]) ?: null;
        $batch['next_batch'] = trim($_POST["batch_{$key}_next_batch"]) ?: null;

        if (!empty($_POST["batch_{$key}_offline"])) {
            $batch['fees'] = [
                'offline'               => trim($_POST["batch_{$key}_offline"]),
                'online_with_module'    => trim($_POST["batch_{$key}_online_wm"]),
                'online_without_module' => trim($_POST["batch_{$key}_online_wom"]),
            ];
        } else {
            $batch['fees'] = null;
        }
    }
    unset($batch);

    // Write back to data.php
    $export = "<?php\n/**\n * Sarvam Chatbot — Master Data\n * Edit via admin panel at /admin/\n */\nreturn " . var_export($d, true) . ";\n";
    if (file_put_contents(DATA_FILE, $export) !== false) {
        $saved = true;
    } else {
        $saveError = 'Could not save. Check file permissions on data.php.';
    }
}

// ── Load current data ─────────────────────────────────────────────────────────
$d = file_exists(DATA_FILE) ? require DATA_FILE : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sarvam Admin Panel</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f3ff; color: #1f2937; min-height: 100vh; }

  /* ── Login ── */
  .login-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
  .login-card { background: #fff; border-radius: 16px; padding: 40px; width: 360px; box-shadow: 0 8px 32px rgba(109,40,217,.12); }
  .login-card h1 { font-size: 22px; font-weight: 700; color: #4f46e5; margin-bottom: 6px; }
  .login-card p  { font-size: 13px; color: #6b7280; margin-bottom: 28px; }
  .login-card input { width: 100%; border: 1.5px solid #e0d9fb; border-radius: 10px; padding: 11px 14px; font-size: 15px; outline: none; transition: border-color .15s; margin-bottom: 16px; }
  .login-card input:focus { border-color: #7c3aed; }
  .error { background: #fef2f2; color: #b91c1c; border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; }
  .success { background: #f0fdf4; color: #15803d; border-radius: 8px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; }

  /* ── Layout ── */
  .topbar { background: linear-gradient(135deg,#7c3aed,#4f46e5); color:#fff; padding: 0 28px; height: 58px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 10; }
  .topbar h1 { font-size: 18px; font-weight: 700; }
  .topbar span { font-size: 13px; opacity: .8; }
  .topbar a { color: #fff; font-size: 13px; text-decoration: none; background: rgba(255,255,255,.15); padding: 6px 14px; border-radius: 8px; transition: background .15s; }
  .topbar a:hover { background: rgba(255,255,255,.25); }

  .page { max-width: 900px; margin: 0 auto; padding: 28px 20px 60px; }

  /* ── Section cards ── */
  .card { background: #fff; border-radius: 14px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 12px rgba(0,0,0,.06); border: 1px solid #ede9fe; }
  .card h2 { font-size: 15px; font-weight: 700; color: #4f46e5; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
  .card h2 span { font-size: 18px; }

  /* ── Form elements ── */
  .field { margin-bottom: 16px; }
  .field label { display: block; font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px; }
  .field input, .field textarea, .field select {
    width: 100%; border: 1.5px solid #e5e7eb; border-radius: 9px;
    padding: 10px 13px; font-size: 14px; color: #1f2937;
    outline: none; transition: border-color .15s; font-family: inherit;
    background: #fafafa;
  }
  .field input:focus, .field textarea:focus { border-color: #7c3aed; background: #fff; }
  .field textarea { resize: vertical; min-height: 72px; }
  .field .hint { font-size: 11px; color: #9ca3af; margin-top: 4px; }

  .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
  .grid3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; }

  /* ── Batch card ── */
  .batch-header { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid #f3f4f6; }
  .batch-emoji { font-size: 26px; }
  .batch-header h3 { font-size: 16px; font-weight: 700; color: #1f2937; }
  .batch-header p  { font-size: 12px; color: #6b7280; }

  /* ── Buttons ── */
  .btn-save { background: linear-gradient(135deg,#7c3aed,#4f46e5); color: #fff; border: none; border-radius: 10px; padding: 13px 32px; font-size: 15px; font-weight: 600; cursor: pointer; width: 100%; transition: opacity .15s; }
  .btn-save:hover { opacity: .9; }
  .btn { display: inline-block; background: linear-gradient(135deg,#7c3aed,#4f46e5); color: #fff; border: none; border-radius: 10px; padding: 11px 28px; font-size: 14px; font-weight: 600; cursor: pointer; transition: opacity .15s; }
  .btn:hover { opacity: .9; }

  .save-bar { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #ede9fe; padding: 14px 20px; }
  .save-bar-inner { max-width: 900px; margin: 0 auto; display: flex; align-items: center; gap: 16px; }

  @media (max-width: 600px) {
    .grid2, .grid3 { grid-template-columns: 1fr; }
    .topbar { padding: 0 16px; }
    .page { padding: 16px 12px 80px; }
  }
</style>
</head>
<body>

<?php if (empty($_SESSION['admin'])): ?>
<!-- ════════ LOGIN ════════ -->
<div class="login-wrap">
  <div class="login-card">
    <h1>🎓 Sarvam Admin</h1>
    <p>Sign in to manage chatbot data</p>
    <?php if (!empty($loginError)): ?>
      <div class="error"><?= htmlspecialchars($loginError) ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="password" name="password" placeholder="Enter admin password" autofocus required>
      <button class="btn" type="submit" name="login" style="width:100%;padding:12px;">Sign In</button>
    </form>
  </div>
</div>

<?php elseif (!empty($_SESSION['admin'])): ?>
<!-- ════════ DASHBOARD ════════ -->
<div class="topbar">
  <h1>🎓 Sarvam Chatbot Admin</h1>
  <div style="display:flex;align-items:center;gap:16px;">
    <span>Logged in</span>
    <a href="?logout=1">Sign out</a>
  </div>
</div>

<div class="page">

  <?php if ($saved): ?>
    <div class="success" style="margin-bottom:20px;padding:14px 18px;font-size:14px;">
      ✅ Changes saved successfully! The chatbot is now updated.
    </div>
  <?php elseif ($saveError): ?>
    <div class="error" style="margin-bottom:20px;padding:14px 18px;font-size:14px;">❌ <?= htmlspecialchars($saveError) ?></div>
  <?php endif; ?>

  <form method="POST">

    <!-- ── Institute Info ── -->
    <div class="card">
      <h2><span>🏫</span> Institute Info</h2>
      <div class="field">
        <label>Institute Name</label>
        <input type="text" name="institute_name" value="<?= htmlspecialchars($d['institute_name'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label>Phone Numbers <span style="font-weight:400;text-transform:none;letter-spacing:0">(one per line)</span></label>
        <textarea name="phones"><?= htmlspecialchars(implode("\n", $d['phones'] ?? [])) ?></textarea>
      </div>
      <div class="grid2">
        <div class="field">
          <label>Offline Registration Link</label>
          <input type="url" name="register_offline" value="<?= htmlspecialchars($d['register_offline'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Online Registration Link</label>
          <input type="url" name="register_online" value="<?= htmlspecialchars($d['register_online'] ?? '') ?>">
        </div>
      </div>
    </div>

    <!-- ── Batches ── -->
    <?php foreach ($d['batches'] as $key => $b): ?>
    <div class="card">
      <div class="batch-header">
        <span class="batch-emoji"><?= $b['emoji'] ?></span>
        <div>
          <h3><?= htmlspecialchars($b['name']) ?> Batch</h3>
          <p><?= htmlspecialchars($b['for']) ?></p>
        </div>
      </div>

      <div class="grid2">
        <div class="field">
          <label>Batch Name</label>
          <input type="text" name="batch_<?= $key ?>_name" value="<?= htmlspecialchars($b['name']) ?>" required>
        </div>
        <div class="field">
          <label>For (who is it for)</label>
          <input type="text" name="batch_<?= $key ?>_for" value="<?= htmlspecialchars($b['for']) ?>">
        </div>
        <div class="field">
          <label>Medium</label>
          <input type="text" name="batch_<?= $key ?>_medium" value="<?= htmlspecialchars($b['medium'] ?? '') ?>" placeholder="e.g. English & Hindi Medium">
          <span class="hint">Leave empty if not decided yet</span>
        </div>
        <div class="field">
          <label>Mode</label>
          <input type="text" name="batch_<?= $key ?>_mode" value="<?= htmlspecialchars($b['mode'] ?? '') ?>" placeholder="e.g. Offline & Online">
        </div>
      </div>

      <div class="field">
        <label>📅 Next Batch Start Date</label>
        <input type="text" name="batch_<?= $key ?>_next_batch"
               value="<?= htmlspecialchars($b['next_batch'] ?? '') ?>"
               placeholder="e.g. 10 June 2026" style="font-size:16px;font-weight:600;color:#4f46e5;">
        <span class="hint">Leave empty to show "Contact us for details"</span>
      </div>

      <div class="grid3">
        <div class="field">
          <label>💰 Offline Fee</label>
          <input type="text" name="batch_<?= $key ?>_offline"
                 value="<?= htmlspecialchars($b['fees']['offline'] ?? '') ?>"
                 placeholder="e.g. ₹1,25,000">
          <span class="hint">Leave empty if not available</span>
        </div>
        <div class="field">
          <label>Online Fee (with module)</label>
          <input type="text" name="batch_<?= $key ?>_online_wm"
                 value="<?= htmlspecialchars($b['fees']['online_with_module'] ?? '') ?>"
                 placeholder="e.g. ₹7,499">
        </div>
        <div class="field">
          <label>Online Fee (without module)</label>
          <input type="text" name="batch_<?= $key ?>_online_wom"
                 value="<?= htmlspecialchars($b['fees']['online_without_module'] ?? '') ?>"
                 placeholder="e.g. ₹4,999">
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- ── Save bar ── -->
    <div class="save-bar">
      <div class="save-bar-inner">
        <button type="submit" name="save" class="btn-save">💾 Save All Changes</button>
        <span style="font-size:13px;color:#6b7280;">Changes apply to the chatbot instantly after saving.</span>
      </div>
    </div>

  </form>
</div>
<?php endif; ?>

</body>
</html>
