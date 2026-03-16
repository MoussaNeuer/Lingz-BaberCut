<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();
setSecurityHeaders();

$pdo     = getDB();
$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        $fields = ['project_name','opening_message','whatsapp_number','admin_email','max_per_phone','reservation_prefix'];
        foreach ($fields as $key) {
            if (isset($_POST[$key])) {
                $val = trim($_POST[$key]);
                $pdo->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")
                    ->execute([$key, $val, $val]);
            }
        }
        $message = '✓ Paramètres sauvegardés.';
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $admin   = $pdo->query("SELECT * FROM admins WHERE id=" . (int)$_SESSION['admin_id'])->fetch();
        if (!password_verify($current, $admin['password_hash']))
            { $message='❌ Mot de passe actuel incorrect.'; $msgType='error'; }
        elseif (strlen($new) < 6)
            { $message='❌ Minimum 6 caractères.'; $msgType='error'; }
        elseif ($new !== $confirm)
            { $message='❌ Les mots de passe ne correspondent pas.'; $msgType='error'; }
        else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost'=>HASH_COST]);
            $pdo->prepare("UPDATE admins SET password_hash=? WHERE id=?")->execute([$hash, $_SESSION['admin_id']]);
            $message = '✓ Mot de passe mis à jour.';
        }
    }

    if ($action === 'add_admin') {
        $uname = trim($_POST['new_username'] ?? '');
        $pass  = trim($_POST['new_admin_password'] ?? '');
        if (strlen($uname) < 3 || strlen($pass) < 6) {
            $message='❌ Identifiant (3+ car.) et mot de passe (6+ car.) requis.'; $msgType='error';
        } else {
            $chk = $pdo->prepare("SELECT id FROM admins WHERE username=?");
            $chk->execute([$uname]);
            if ($chk->fetch()) { $message='❌ Identifiant déjà existant.'; $msgType='error'; }
            else {
                $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>HASH_COST]);
                $pdo->prepare("INSERT INTO admins (username,password_hash) VALUES (?,?)")->execute([$uname,$hash]);
                $message = '✓ Administrateur ajouté.';
            }
        }
    }

    header('Location: settings.php?msg='.urlencode($message).'&type='.$msgType);
    exit;
}

if (isset($_GET['msg'])) { $message=clean($_GET['msg']); $msgType=clean($_GET['type']??'success'); }

$settingsRaw = $pdo->query("SELECT setting_key,setting_value FROM settings")->fetchAll();
$settings = [];
foreach ($settingsRaw as $s) $settings[$s['setting_key']] = $s['setting_value'];
$admins = $pdo->query("SELECT id,username,created_at FROM admins ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paramètres — Admin Lingz BarberCut</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');
:root{--gold:#C9913A;--gold-light:#E8C06A;--bg:#0A0A0A;--bg-card:#111;--bg-raised:#181818;--bg-border:#252525;--text:#F0EDE8;--text-muted:#7A7570;--white:#fff;--danger:#C0392B;--success:#27AE60;--radius:12px;--radius-sm:8px;--font-display:'Cormorant Garamond',serif;--font-ui:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh}
.admin-layout{display:flex;min-height:100vh}
.admin-main{flex:1;margin-left:220px;padding:24px;max-width:calc(100% - 220px)}
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid var(--bg-border)}
.page-title{font-family:var(--font-display);font-size:1.8rem;font-weight:400;color:var(--white)}
.alert{padding:12px 16px;border-radius:var(--radius-sm);font-family:var(--font-ui);font-weight:600;font-size:.85rem;margin-bottom:20px;border:1px solid}
.alert-success{background:rgba(39,174,96,.1);border-color:var(--success);color:var(--success)}
.alert-error{background:rgba(192,57,43,.1);border-color:var(--danger);color:var(--danger)}
.card{background:var(--bg-card);border:1px solid var(--bg-border);border-radius:var(--radius);padding:24px;margin-bottom:20px}
.card-title{font-family:var(--font-ui);font-weight:700;font-size:.95rem;color:var(--white);margin-bottom:18px}
.form-group{margin-bottom:14px}
.form-label{display:block;font-family:var(--font-ui);font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);margin-bottom:6px}
.form-input{width:100%;background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:10px 14px;font-size:.9rem;font-family:var(--font-body);color:var(--text);outline:none;transition:border-color .2s}
.form-input:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(201,145,58,.1)}
.form-input::placeholder{color:var(--text-muted)}
.form-input-sm{width:auto;min-width:80px}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 20px;border-radius:var(--radius-sm);font-size:.82rem;font-weight:700;font-family:var(--font-ui);letter-spacing:.05em;text-transform:uppercase;cursor:pointer;border:none;transition:all .2s;min-height:38px;white-space:nowrap}
.btn-gold{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#000}
.btn-gold:hover{box-shadow:0 4px 16px rgba(201,145,58,.35)}
.btn-outline{background:transparent;color:var(--text);border:1px solid var(--bg-border)}
.btn-outline:hover{border-color:var(--gold);color:var(--gold)}
.admin-table{width:100%;border-collapse:collapse;font-size:.82rem;margin-bottom:20px}
.admin-table th{font-family:var(--font-ui);font-size:.67rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);padding:9px 12px;text-align:left;border-bottom:1px solid var(--bg-border);background:var(--bg-raised)}
.admin-table td{padding:9px 12px;border-bottom:1px solid var(--bg-border);color:var(--text-muted);vertical-align:middle}
.add-form{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
@media(max-width:768px){.admin-main{margin-left:0;max-width:100%;padding:16px}}
</style>
</head>
<body>
<div class="admin-layout">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="admin-main">

    <div class="page-header">
      <h1 class="page-title">Paramètres</h1>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType==='error'?'error':'success' ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- Paramètres généraux -->
    <div class="card">
      <div class="card-title">⚙️ Paramètres Généraux</div>
      <form method="POST" action="settings.php">
        <input type="hidden" name="action" value="update_settings">
        <div style="display:grid;gap:14px;max-width:480px">
          <div class="form-group" style="margin:0">
            <label class="form-label">Nom du projet</label>
            <input type="text" name="project_name" class="form-input" value="<?= clean($settings['project_name']??'Lingz BarberCut') ?>">
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Message d'accueil</label>
            <input type="text" name="opening_message" class="form-input" value="<?= clean($settings['opening_message']??'') ?>" placeholder="Affiché sur l'accueil">
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Numéro WhatsApp boutique</label>
            <input type="text" name="whatsapp_number" class="form-input" value="<?= clean($settings['whatsapp_number']??'') ?>" placeholder="221770000000">
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label">Email admin</label>
            <input type="email" name="admin_email" class="form-input" value="<?= clean($settings['admin_email']??'') ?>">
          </div>
          <div style="display:flex;gap:16px">
            <div class="form-group" style="margin:0">
              <label class="form-label">Préfixe code réservation</label>
              <input type="text" name="reservation_prefix" class="form-input form-input-sm" value="<?= clean($settings['reservation_prefix']??'LBC') ?>" maxlength="5" style="width:90px">
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Max réserv. / tel / jour</label>
              <input type="number" name="max_per_phone" class="form-input form-input-sm" value="<?= (int)($settings['max_per_phone']??1) ?>" min="1" max="10" style="width:70px">
            </div>
          </div>
        </div>
        <button class="btn btn-gold" style="margin-top:18px">Sauvegarder</button>
      </form>
    </div>

    <!-- Changer mot de passe -->
    <div class="card">
      <div class="card-title">🔒 Changer le mot de passe</div>
      <form method="POST" action="settings.php" style="display:grid;gap:12px;max-width:380px">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group" style="margin:0">
          <label class="form-label">Mot de passe actuel</label>
          <input type="password" name="current_password" class="form-input" required>
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Nouveau mot de passe</label>
          <input type="password" name="new_password" class="form-input" required minlength="6">
        </div>
        <div class="form-group" style="margin:0">
          <label class="form-label">Confirmer le mot de passe</label>
          <input type="password" name="confirm_password" class="form-input" required>
        </div>
        <button class="btn btn-outline" style="width:auto">Modifier</button>
      </form>
    </div>

    <!-- Administrateurs -->
    <div class="card">
      <div class="card-title">👥 Administrateurs</div>
      <table class="admin-table">
        <thead><tr><th>#</th><th>Identifiant</th><th>Créé le</th></tr></thead>
        <tbody>
          <?php foreach ($admins as $a): ?>
          <tr>
            <td><?= $a['id'] ?></td>
            <td style="font-weight:700;color:var(--text)"><?= clean($a['username']) ?></td>
            <td><?= date('d/m/Y', strtotime($a['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div style="font-family:var(--font-ui);font-weight:700;font-size:.85rem;color:var(--white);margin-bottom:12px">➕ Ajouter un admin</div>
      <form method="POST" action="settings.php" class="add-form">
        <input type="hidden" name="action" value="add_admin">
        <div><label class="form-label">Identifiant</label><input type="text" name="new_username" class="form-input" placeholder="barber2" minlength="3" required style="width:140px"></div>
        <div><label class="form-label">Mot de passe</label><input type="password" name="new_admin_password" class="form-input" placeholder="6+ caractères" minlength="6" required style="width:160px"></div>
        <button class="btn btn-gold">Ajouter</button>
      </form>
    </div>

  </main>
</div>
</body>
</html>
