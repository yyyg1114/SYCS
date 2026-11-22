<?php
require_once __DIR__ . '/../backend/session_config.php';
require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/../backend/db_init.php';
require_once __DIR__ . '/../backend/SecurityUtil.php';
require_once __DIR__ . '/../backend/I18n.php';
require_once __DIR__ . '/../backend/auth.php';

db_init($mysqli);
I18n::getInstance();
SecurityUtil::sendSecurityHeaders(true);
requireAdmin();

$count = function (string $table): int {
    global $mysqli;
    $result = $mysqli->query("SELECT COUNT(*) AS total FROM `$table`");
    return $result ? (int) ($result->fetch_assoc()['total'] ?? 0) : 0;
};

$userCount = $count('users');
$threadCount = $count('threads');
$messageCount = $count('messages');
$loginAttemptCount = $count('login_attempts');

$recentUsers = $mysqli->query(
    "SELECT id, username, is_verified, created_at
     FROM users
     ORDER BY created_at DESC
     LIMIT 8"
);

$recentLogins = $mysqli->query(
    "SELECT identifier, purpose, ip_address, status_code, attempted_at
     FROM login_attempts
     ORDER BY attempted_at DESC
     LIMIT 8"
);
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>管理者ダッシュボード | SYCS</title>
    <style>
        :root { color-scheme: dark; --bg:#0b1020; --panel:#131a2e; --line:#29324a; --text:#edf2ff; --muted:#9da8c3; --accent:#7c8cff; --success:#52d6a3; }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; font-family:Inter,"Segoe UI",sans-serif; color:var(--text); background:radial-gradient(circle at top right,#18224a 0,#0b1020 42%); }
        .shell { min-height:100vh; display:grid; grid-template-columns:220px 1fr; }
        .sidebar { border-right:1px solid var(--line); padding:28px 20px; background:rgba(10,15,31,.72); }
        .brand { display:flex; align-items:center; gap:10px; margin-bottom:32px; font-weight:800; }
        .brand-mark { width:36px; height:36px; display:grid; place-items:center; border-radius:10px; background:var(--accent); }
        nav a { display:block; padding:11px 12px; color:var(--muted); text-decoration:none; border-radius:8px; }
        nav a[aria-current="page"], nav a:hover { color:white; background:#1b2440; }
        main { min-width:0; padding:32px; }
        .topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        h1 { margin:0; font-size:28px; }
        .logout { color:white; text-decoration:none; border:1px solid var(--line); border-radius:8px; padding:9px 12px; }
        .stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; }
        article.card { background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:18px; }
        .card h2 { margin:0 0 8px; color:var(--muted); font-size:13px; font-weight:600; }
        .card strong { font-size:32px; }
        .panels { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; }
        .panel { min-width:0; background:var(--panel); border:1px solid var(--line); border-radius:12px; overflow:hidden; }
        .panel h2 { margin:0; padding:16px 18px; border-bottom:1px solid var(--line); font-size:16px; }
        .table-wrapper { overflow:auto; }
        table { width:100%; border-collapse:collapse; }
        caption { text-align:left; }
        th,td { padding:12px 18px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
        th { color:var(--muted); font-size:12px; }
        tbody tr:last-child td { border-bottom:0; }
        .status { color:var(--success); }
        .muted { color:var(--muted); }
        .status-code { display:inline-block; min-width:52px; padding:5px 8px; border-radius:999px; font-weight:700; text-align:center; }
        .status-code-success { color:#082117; background:#52d6a3; }
        .status-code-processing { color:#231707; background:#f6b84a; }
        .status-code-failure { color:white; background:#dc3f4f; }
        :focus-visible { outline:3px solid #aeb7ff; outline-offset:3px; }
        @media (max-width:900px) { .shell{grid-template-columns:1fr}.sidebar{display:none}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.panels{grid-template-columns:1fr} main{padding:20px} }
        @media (max-width:520px) { .stats{grid-template-columns:1fr}.topbar{align-items:flex-start}.topbar h1{font-size:22px} }
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar" aria-label="管理者ナビゲーション">
        <div class="brand"><span class="brand-mark" aria-hidden="true">S</span><span>SYCS Admin</span></div>
        <nav>
            <a href="admin.php" aria-current="page">ダッシュボード</a>
            <a href="index.php">チャットへ戻る</a>
        </nav>
    </aside>
    <main id="content">
        <header class="topbar">
            <h1 id="dashboard-heading" tabindex="-1">管理者ダッシュボード</h1>
            <a class="logout" href="logout.php">ログアウト</a>
        </header>

        <section class="stats" aria-labelledby="dashboard-heading">
            <article class="card"><h2>ユーザー</h2><strong><?= $userCount ?></strong></article>
            <article class="card"><h2>スレッド</h2><strong><?= $threadCount ?></strong></article>
            <article class="card"><h2>メッセージ</h2><strong><?= $messageCount ?></strong></article>
            <article class="card"><h2>ログイン試行</h2><strong><?= $loginAttemptCount ?></strong></article>
        </section>

        <section class="panels">
            <section class="panel" aria-labelledby="users-heading">
                <h2 id="users-heading">最近のユーザー</h2>
                <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="users-heading">
                    <table>
                        <caption class="muted" style="padding:10px 18px">登録日時が新しい順</caption>
                        <thead><tr><th scope="col">ID</th><th scope="col">ユーザー名</th><th scope="col">状態</th><th scope="col">登録日時</th></tr></thead>
                        <tbody>
                        <?php if ($recentUsers): while ($user = $recentUsers->fetch_assoc()):
                            $created = htmlspecialchars($user['created_at'] ?? '-', ENT_QUOTES, 'UTF-8');
                        ?>
                            <tr>
                                <td><?= (int) $user['id'] ?></td>
                                <td><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="<?= (int)$user['is_verified'] ? 'status' : 'muted' ?>"><?= (int)$user['is_verified'] ? '確認済み' : '未確認' ?></td>
                                <td><?= $created ?></td>
                            </tr>
                        <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel" aria-labelledby="logins-heading">
                <h2 id="logins-heading">ログイン履歴</h2>
                <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="logins-heading">
                    <table>
                        <caption class="muted" style="padding:10px 18px">直近の認証イベント</caption>
                        <thead><tr><th scope="col">識別子</th><th scope="col">種類</th><th scope="col">ステータス</th><th scope="col">IPアドレス</th><th scope="col">日時</th></tr></thead>
                        <tbody>
                        <?php if ($recentLogins): while ($login = $recentLogins->fetch_assoc()):
                            $identifier = htmlspecialchars($login['identifier'] ?? '-', ENT_QUOTES, 'UTF-8');
                            $rawPurpose = $login['purpose'] ?? '';
                            $purpose = match ($rawPurpose) {
                                'code_verify' => 'code_verified',
                                'code_issue' => 'code_sent',
                                'password_success', 'password_failure', 'code_verified', 'code_failure', 'code_sent' => $rawPurpose,
                                default => 'other',
                            };
                            $purpose = htmlspecialchars($purpose, ENT_QUOTES, 'UTF-8');
                            $ip = htmlspecialchars($login['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8');
                            $attempted = htmlspecialchars($login['attempted_at'] ?? '-', ENT_QUOTES, 'UTF-8');
                            $statusCode = (int)($login['status_code'] ?? 0);
                            if ($statusCode === 0) {
                                $statusCode = match ($login['purpose']) {
                                    'password_success' => 100,
                                    'code_verified', 'code_verify' => 200,
                                    'code_sent', 'code_issue' => 102,
                                    'password_failure', 'code_failure' => 401,
                                    default => 401,
                                };
                            }
                            $statusClass = match ($statusCode) {
                                100, 200 => 'status-code-success',
                                102 => 'status-code-processing',
                                default => 'status-code-failure',
                            };
                        ?>
                            <tr>
                                <td><?= $identifier ?></td>
                                <td><?= $purpose ?></td>
                                <td><span class="status-code <?= $statusClass ?>"><?= $statusCode ?></span></td>
                                <td><?= $ip ?></td>
                                <td><?= $attempted ?></td>
                            </tr>
                        <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </main>
</div>
</body>
</html>
