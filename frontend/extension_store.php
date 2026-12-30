<?php
require_once __DIR__ . '/../backend/session_config.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/extensions/registry.php';
$userId = (int)$_SESSION['user_id'];
$catalog = sycsExtensions();
$_SESSION['extension_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$id = (string)($_POST['id'] ?? '');
$action = (string)($_POST['action'] ?? '');
if (!hash_equals($_SESSION['extension_token'], (string)($_POST['token'] ?? '')) || !isset($catalog[$id]) || !in_array($action, ['install','remove'], true)) {
http_response_code(400);
exit('Invalid request');
}
$sql = $action === 'install'
? 'INSERT IGNORE INTO user_extensions (user_id, extension_id) VALUES (?, ?)'
: 'DELETE FROM user_extensions WHERE user_id=? AND extension_id=?';
$stmt = $mysqli->prepare($sql);
$stmt->bind_param('is', $userId, $id);
$stmt->execute();
header('Location: extension_store.php'); exit;
}
$installed = sycsInstalledExtensions($mysqli, $userId);
function storeEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>

<!doctype html><html lang="ja">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>拡張機能の管理</title>
        <link rel="icon" href="assets/img/SYCS_favicon.svg" type="image/svg+xml">
        <link rel="stylesheet" href="extensions/shared.css">
    </head>

    <body>
        <main>
            <a href="index.php">← SYCS に戻る</a><h1>拡張機能の管理</h1>
            <p>利用する拡張を選択してください。設定は自分のアカウントに保存されます。</p>
            <?php foreach ($catalog as $id => $item): $active = in_array($id, $installed, true); ?>
                <section>
                    <h2><?= storeEscape($item['name']) ?></h2>
                    <p><?= storeEscape($item['description'] ?? '') ?></p>
                    <p><?= $active ? 'インストール済み' : '未インストール' ?></p>
                    <?php if ($active): ?><a href="extensions/<?= storeEscape($id) ?>/<?= storeEscape($item['page']) ?>">開く</a><?php endif; ?>
                    <form method="post">
                    <input type="hidden" name="token" value="<?= storeEscape($_SESSION['extension_token']) ?>">
                    <input type="hidden" name="id" value="<?= storeEscape($id) ?>">
                    <button name="action" value="<?= $active ? 'remove' : 'install' ?>"><?= $active ? 'アンインストール' : 'インストール' ?></button>
                    </form>
                </section>
            <?php endforeach; ?>
            <p>アンインストールしても保存済みの会議メモは保持されます。</p>
        </main>
    </body>
    
</html>
