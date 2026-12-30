<?php
require_once __DIR__ . '/../extensions/registry.php';
$installedExtensions = sycsInstalledExtensions($mysqli, (int)$_SESSION['user_id']);
foreach (sycsExtensions() as $extension):
    if (!in_array($extension['id'], $installedExtensions, true)) continue;
?>
<li class="nav-item"><a href="extensions/<?= rawurlencode($extension['id']) ?>/<?= rawurlencode($extension['page']) ?>" style="color:inherit;text-decoration:none"><?= htmlspecialchars($extension['name'], ENT_QUOTES, 'UTF-8') ?></a></li>
<?php endforeach; ?>
<li class="nav-item"><a href="extension_store.php" style="color:inherit;text-decoration:none">拡張機能の管理</a></li>
