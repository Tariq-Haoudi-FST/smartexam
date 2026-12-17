<?php
require_once __DIR__ . '/config.php';
$count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (strlen($username) < 3 || strlen($password) < 10) {
        $message = 'Nom utilisateur: 3 caractères minimum. Mot de passe: 10 caractères minimum.';
    } else {
        $stmt = db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        $message = 'Compte administrateur créé. Supprimez maintenant setup_admin.php.';
        $count = 1;
    }
}
?>
<!doctype html><html lang="fr"><meta charset="utf-8"><title>Créer admin</title>
<body style="font-family:Arial;max-width:480px;margin:50px auto">
<h2>Initialisation administrateur</h2>
<p><?= htmlspecialchars($message) ?></p>
<?php if ($count === 0): ?>
<form method="post">
<label>Nom d'utilisateur</label><br><input name="username" required><br><br>
<label>Mot de passe (10 caractères minimum)</label><br><input type="password" name="password" required minlength="10"><br><br>
<button>Créer le compte</button>
</form>
<?php else: ?><p>Un administrateur existe déjà.</p><?php endif; ?>
</body></html>
