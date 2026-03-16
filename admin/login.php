<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

session_name(SESSION_NAME);
session_start();

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
setSecurityHeaders();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if ($username && $password) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            header('Location: dashboard.php');
            exit;
        }
    }
    sleep(1);
    $error = 'Identifiants incorrects. Réessayez.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Admin — Lingz BarberCut</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');
:root{--gold:#C9913A;--gold-light:#E8C06A;--gold-dark:#8B6020;--bg:#0A0A0A;--bg-card:#111;--bg-raised:#181818;--bg-border:#252525;--text:#F0EDE8;--text-muted:#7A7570;--white:#fff;--danger:#C0392B;--radius:12px;--radius-sm:8px;--font-display:'Cormorant Garamond',serif;--font-ui:'Syne',sans-serif;--font-body:'DM Sans',sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.login-card{width:100%;max-width:400px;background:var(--bg-card);border:1px solid var(--bg-border);border-radius:20px;padding:40px 32px}
.logo-icon{width:48px;height:48px;background:linear-gradient(135deg,var(--gold-dark),var(--gold));border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:24px;margin:0 auto 12px}
h1{font-family:var(--font-display);font-size:1.8rem;font-weight:400;color:var(--white);text-align:center}
h1 em{font-style:italic;color:var(--gold)}
.sub{font-size:.8rem;color:var(--text-muted);text-align:center;margin-top:4px;margin-bottom:32px}
.error-msg{background:rgba(192,57,43,.1);border:1px solid rgba(192,57,43,.3);color:#E74C3C;padding:12px 16px;border-radius:var(--radius-sm);font-size:.85rem;font-family:var(--font-ui);margin-bottom:16px}
.form-group{margin-bottom:16px}
.form-label{display:block;font-family:var(--font-ui);font-size:.75rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px}
.form-input{width:100%;background:var(--bg-raised);border:1px solid var(--bg-border);border-radius:var(--radius-sm);padding:14px 16px;font-size:1rem;font-family:var(--font-body);color:var(--text);outline:none;transition:all .25s;-webkit-appearance:none}
.form-input:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(201,145,58,.12)}
.form-input::placeholder{color:var(--text-muted)}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:16px 24px;border-radius:var(--radius);font-size:.9rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;cursor:pointer;border:none;min-height:54px;width:100%;font-family:var(--font-ui);transition:all .25s;margin-top:8px}
.btn-gold{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#000;box-shadow:0 4px 20px rgba(201,145,58,.3)}
.btn-gold:hover{transform:translateY(-2px);box-shadow:0 8px 32px rgba(201,145,58,.45)}
</style>
</head>
<body>
<div class="login-card">
  <div style="text-align:center;margin-bottom:32px">
    <div class="logo-icon">✂️</div>
    <h1>Espace <em>Admin</em></h1>
    <p class="sub">Lingz BarberCut · Korité 2026</p>
  </div>
  <?php if($error): ?>
  <div class="error-msg"><?= clean($error) ?></div>
  <?php endif; ?>
  <form method="POST" autocomplete="off">
    <div class="form-group">
      <label class="form-label" for="username">Identifiant</label>
      <input type="text" id="username" name="username" class="form-input" placeholder="admin" required autofocus value="<?= clean($_POST['username']??'') ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="password">Mot de passe</label>
      <input type="password" id="password" name="password" class="form-input" placeholder="••••••••" required>
    </div>
    <button type="submit" class="btn btn-gold">Se connecter</button>
  </form>
</div>
</body>
</html>
