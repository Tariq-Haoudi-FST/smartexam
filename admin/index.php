<?php
session_start();
require_once __DIR__ . '/config.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
$alerts = db()->query('SELECT * FROM alerts ORDER BY detected_at DESC LIMIT 200')->fetchAll();
$total = (int)db()->query('SELECT COUNT(*) FROM alerts')->fetchColumn();
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SmartExam Dashboard</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fa;margin:0;color:#182230}
header{background:#172554;color:white;padding:20px 5%;display:flex;justify-content:space-between}
main{max-width:1200px;margin:28px auto;padding:0 18px}
.stat,.panel{background:white;border-radius:12px;padding:20px;box-shadow:0 2px 12px #10204012}
.stat{display:inline-block;min-width:180px;margin-bottom:20px}
table{width:100%;border-collapse:collapse;background:white}th,td{padding:13px;text-align:left;border-bottom:1px solid #e8edf3}
th{background:#f8fafc}video{width:260px;max-width:100%;border-radius:8px}
.tag{display:inline-block;background:#fee2e2;color:#991b1b;padding:5px 8px;border-radius:20px;margin:2px;font-size:12px}
a{color:#bfdbfe} .muted{color:#64748b}
@media(max-width:700px){.tablewrap{overflow-x:auto}video{width:190px}}
</style>
<header><strong>SmartExam – Administration</strong><span><?= h($_SESSION['admin_username']) ?> · <a href="logout.php">Déconnexion</a></span></header>
<main>
<div class="stat"><div class="muted">Nombre total d'alertes</div><h1><?= $total ?></h1></div>
<div class="panel"><h2>Détections récentes</h2><p class="muted">Chaque détection est une alerte à vérifier par l'administrateur.</p>
<div class="tablewrap"><table><thead><tr><th>ID</th><th>Date détection</th><th>Caméra</th><th>Objets</th><th>Clip vidéo</th></tr></thead><tbody>
<?php foreach ($alerts as $a): ?>
<tr><td><?= (int)$a['id'] ?></td><td><?= h($a['detected_at']) ?></td><td><?= h($a['camera_name']) ?></td>
<td><?php foreach(explode(',', $a['detected_objects']) as $obj): ?><span class="tag"><?= h($obj) ?></span><?php endforeach; ?></td>
<td><video controls preload="metadata"><source src="../php_api/<?= h($a['clip_path']) ?>" type="video/mp4"></video></td></tr>
<?php endforeach; ?>
<?php if (!$alerts): ?><tr><td colspan="5">Aucune alerte pour le moment.</td></tr><?php endif; ?>
</tbody></table></div></div></main></html>
