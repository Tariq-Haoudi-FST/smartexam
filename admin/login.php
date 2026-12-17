<?php
session_start();
require_once __DIR__ . '/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($_POST['password'] ?? '', $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: index.php'); exit;
    }
    $error = 'Identifiants incorrects.';
}
?>
<!doctype html><html lang="fr"><meta charset="utf-8"><title>Connexion Admin</title>
<body style="font-family:Arial;background:#f3f5f9">
<div style="max-width:380px;margin:90px auto;background:white;padding:28px;border-radius:12px">
<h2>SmartExam Admin</h2><p style="color:#c00"><?= htmlspecialchars($error) ?></p>
<form method="post">
<label>Utilisateur</label><br><input name="username" required style="width:100%;padding:10px"><br><br>
<label>Mot de passe</label><br><input type="password" name="password" required style="width:100%;padding:10px"><br><br>
<button style="padding:10px 18px">Se connecter</button>
</form></div></body></html>
