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

function adminDashboardQuery(string $sql)
{
global $mysqli;
try {
    $result = $mysqli->query($sql);
} catch (mysqli_sql_exception $exception) {
    error_log('Admin dashboard query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('ダッシュボードのデータを読み込めませんでした。時間をおいて再度お試しください。');
}

if ($result === false) {
    error_log('Admin dashboard query failed: ' . $mysqli->error);
    http_response_code(500);
    exit('ダッシュボードのデータを読み込めませんでした。時間をおいて再度お試しください。');
}
return $result;
}

$overview = adminDashboardQuery(
"SELECT
    (SELECT COUNT(*) FROM users) AS users_total,
    (SELECT COUNT(*) FROM users WHERE is_verified = 1) AS users_verified,
    (SELECT COUNT(*) FROM users WHERE is_verified = 0) AS users_pending,
    (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS users_week,
    (SELECT COUNT(*) FROM threads) AS threads_total,
    (SELECT COUNT(*) FROM messages) AS messages_total,
    (SELECT COUNT(*) FROM messages WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS messages_day,
    (SELECT COUNT(*) FROM direct_messages) AS direct_messages_total,
    (SELECT COUNT(*) FROM direct_messages WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS direct_messages_day,
    (SELECT COUNT(*) FROM login_attempts) AS logins_total,
    (SELECT COUNT(*) FROM login_attempts
        WHERE attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        AND purpose IN ('password_failure', 'code_failure')) AS login_failures_day,
    (SELECT COUNT(*) FROM meeting_rooms WHERE closed_at IS NULL) AS rooms_open"
)->fetch_assoc();

$userActivityResult = adminDashboardQuery(
"SELECT DATE(created_at) AS activity_date, COUNT(*) AS total
    FROM users
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)"
);
$messageActivityResult = adminDashboardQuery(
"SELECT DATE(created_at) AS activity_date, COUNT(*) AS total
    FROM messages
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)"
);

$userActivityByDate = [];
while ($row = $userActivityResult->fetch_assoc()) {
$userActivityByDate[$row['activity_date']] = (int) $row['total'];
}
$messageActivityByDate = [];
while ($row = $messageActivityResult->fetch_assoc()) {
$messageActivityByDate[$row['activity_date']] = (int) $row['total'];
}

$activityDays = [];
$maxDailyActivity = 1;
for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
$date = new DateTimeImmutable("-{$daysAgo} days");
$key = $date->format('Y-m-d');
$activityDays[] = [
    'label' => $date->format('n/j'),
    'users' => $userActivityByDate[$key] ?? 0,
    'messages' => $messageActivityByDate[$key] ?? 0,
];
$maxDailyActivity = max($maxDailyActivity, $userActivityByDate[$key] ?? 0, $messageActivityByDate[$key] ?? 0);
}

$recentUsers = adminDashboardQuery(
"SELECT id, username, is_verified, created_at
    FROM users
    ORDER BY is_verified ASC, created_at DESC
    LIMIT 6"
);

$activeThreads = adminDashboardQuery(
"SELECT t.id, t.name, COUNT(m.id) AS message_count, MAX(m.created_at) AS latest_message
    FROM threads t
    LEFT JOIN messages m ON m.thread_id = t.id
    GROUP BY t.id, t.name
    ORDER BY message_count DESC, latest_message DESC
    LIMIT 6"
);

$recentLogins = adminDashboardQuery(
"SELECT identifier, purpose, ip_address, status_code, attempted_at
    FROM login_attempts
    ORDER BY attempted_at DESC
    LIMIT 10"
);
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>管理者ダッシュボード | SYCS</title>
<style>
    :root {
        color-scheme: dark;
        --bg: #0b1020;
        --panel: #131a2e;
        --panel-raised: #18213a;
        --line: #29324a;
        --text: #edf2ff;
        --muted: #9da8c3;
        --accent: #9aa5ff;
        --success: #52d6a3;
        --warning: #f6b84a;
        --danger: #ff6878;
    }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
        margin: 0;
        min-height: 100vh;
        font-family: Inter, "Segoe UI", sans-serif;
        color: var(--text);
        background: radial-gradient(ellipse at 75% -10%, #202c5c 0, #0b1020 48%);
    }
    .shell { min-height: 100vh; display: grid; grid-template-columns: 230px minmax(0, 1fr); }
    .sidebar {
        position: sticky;
        top: 0;
        height: 100vh;
        padding: 28px 18px;
        border-right: 1px solid var(--line);
        background: rgba(10, 15, 31, .82);
    }
    .brand { display: flex; align-items: center; gap: 11px; margin: 2px 8px 36px; font-weight: 800; letter-spacing: .02em; }
    .brand-mark { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 12px; background: linear-gradient(140deg, #a5adff, #6678f3); color: #10152a; }
    .nav-label { margin: 0 10px 10px; color: #707c99; font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    nav a { display: flex; gap: 11px; align-items: center; margin: 3px 0; padding: 11px 12px; color: var(--muted); text-decoration: none; border-radius: 9px; font-size: 14px; }
    nav a[aria-current="page"], nav a:hover { color: white; background: #1b2440; }
    nav a[aria-current="page"] { box-shadow: inset 3px 0 var(--accent); }
    .nav-icon { width: 18px; text-align: center; color: var(--accent); }
    .sidebar-footer { position: absolute; inset: auto 18px 22px; border-top: 1px solid var(--line); padding: 17px 8px 0; }
    .sidebar-footer a { display: block; padding: 8px 0; color: var(--muted); text-decoration: none; font-size: 13px; }
    main { width: 100%; max-width: 1540px; min-width: 0; margin-inline: auto; padding: 34px clamp(20px, 3vw, 48px) 48px; }
    .topbar { display: flex; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 26px; }
    h1 { margin: 0; font-size: clamp(24px, 2.2vw, 32px); letter-spacing: -.035em; }
    .page-description { margin: 7px 0 0; color: var(--muted); font-size: 14px; }
    .top-actions { display: flex; align-items: center; gap: 12px; }
    .admin-chip, .logout { display: inline-flex; align-items: center; gap: 8px; min-height: 40px; padding: 9px 12px; border: 1px solid var(--line); border-radius: 9px; color: var(--text); text-decoration: none; font-size: 13px; }
    .admin-chip { background: rgba(19, 26, 46, .7); }
    .logout:hover { background: var(--panel-raised); }
    .live-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--success); box-shadow: 0 0 12px #52d6a366; }
    .section-heading { display: flex; justify-content: space-between; align-items: end; gap: 14px; margin: 34px 0 14px; }
    .section-heading h2 { margin: 0; font-size: 17px; }
    .section-heading p { margin: 5px 0 0; color: var(--muted); font-size: 12px; }
    .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    article.card { position: relative; overflow: hidden; min-width: 0; padding: 18px; border: 1px solid var(--line); border-radius: 13px; background: linear-gradient(145deg, rgba(24,33,58,.92), rgba(19,26,46,.96)); }
    .card::after { position: absolute; content: ""; width: 84px; height: 84px; right: -34px; top: -34px; border: 1px solid #ffffff0d; border-radius: 50%; box-shadow: 0 0 0 13px #ffffff08, 0 0 0 27px #ffffff05; }
    .card-heading { display: flex; justify-content: space-between; align-items: center; gap: 8px; color: var(--muted); font-size: 12px; font-weight: 600; }
    .card-icon { display: grid; place-items: center; width: 30px; height: 30px; border-radius: 9px; background: #818dff1a; color: var(--accent); font-size: 15px; }
    .card strong { display: block; margin-top: 14px; font-size: clamp(26px, 2.6vw, 34px); line-height: 1; letter-spacing: -.04em; font-variant-numeric: tabular-nums; }
    .card-note { margin: 9px 0 0; color: var(--muted); font-size: 11px; }
    .card-note strong { display: inline; margin: 0; color: var(--text); font-size: inherit; letter-spacing: 0; }
    .card-note .warning-text { color: var(--warning); }
    .card-note .danger-text { color: var(--danger); }
    .content-grid { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(320px, .9fr); gap: 16px; }
    .panel { min-width: 0; overflow: hidden; border: 1px solid var(--line); border-radius: 13px; background: rgba(19, 26, 46, .92); }
    .panel-header { display: flex; justify-content: space-between; align-items: start; gap: 12px; padding: 17px 19px; border-bottom: 1px solid var(--line); }
    .panel-header h2 { margin: 0; font-size: 15px; }
    .panel-header p { margin: 5px 0 0; color: var(--muted); font-size: 11px; }
    .panel-link { color: var(--accent); text-decoration: none; font-size: 12px; white-space: nowrap; }
    .panel-link:hover { text-decoration: underline; }
    .activity-legend { display: flex; gap: 14px; align-items: center; padding: 14px 20px 0; color: var(--muted); font-size: 11px; }
    .legend-item { display: inline-flex; align-items: center; gap: 6px; }
    .legend-dot { width: 8px; height: 8px; border-radius: 3px; background: var(--accent); }
    .legend-dot.messages { background: var(--success); }
    .activity-chart { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 10px; align-items: end; min-height: 190px; padding: 20px 20px 16px; }
    .activity-day { display: grid; grid-template-rows: 1fr auto; gap: 10px; min-width: 0; height: 150px; text-align: center; }
    .bar-pair { display: flex; align-items: end; justify-content: center; gap: 4px; height: 125px; border-bottom: 1px solid #ffffff16; }
    .bar { width: min(14px, 35%); min-height: 3px; border-radius: 5px 5px 1px 1px; background: var(--accent); }
    .bar.messages { background: var(--success); }
    .activity-day time { color: var(--muted); font-size: 10px; }
    .table-wrapper { overflow: auto; max-width: 100%; }
    table { width: 100%; border-collapse: collapse; }
    caption { padding: 10px 18px; color: var(--muted); text-align: left; font-size: 11px; }
    th, td { padding: 11px 15px; border-bottom: 1px solid #29324a9c; text-align: left; white-space: nowrap; font-size: 12px; }
    th { color: var(--muted); font-size: 10px; font-weight: 600; }
    tbody tr:last-child td { border-bottom: 0; }
    tbody tr:hover { background: #ffffff06; }
    .user-cell { display: flex; align-items: center; gap: 9px; }
    .avatar { display: grid; place-items: center; flex: 0 0 28px; width: 28px; height: 28px; border-radius: 50%; background: #818dff20; color: var(--accent); font-size: 11px; font-weight: 700; }
    .status-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 7px; border-radius: 999px; background: #52d6a31c; color: var(--success); font-size: 10px; }
    .status-pill.pending { background: #f6b84a1c; color: var(--warning); }
    .status-code { display: inline-block; min-width: 42px; padding: 4px 7px; border-radius: 999px; font-weight: 700; text-align: center; font-variant-numeric: tabular-nums; }
    .status-code-success { color: #082117; background: var(--success); }
    .status-code-processing { color: #231707; background: var(--warning); }
    .status-code-failure { color: white; background: #dc3f4f; }
    .purpose { color: #d7ddf0; }
    .muted { color: var(--muted); }
    .rank { width: 28px; color: var(--muted); font-variant-numeric: tabular-nums; }
    .thread-name { max-width: 180px; overflow: hidden; text-overflow: ellipsis; }
    .empty-state { padding: 24px 18px; color: var(--muted); font-size: 12px; text-align: center; }
    .section-block { scroll-margin-top: 18px; }
    :focus-visible { outline: 3px solid #aeb7ff; outline-offset: 3px; }
    @media (max-width: 1120px) {
        .shell { grid-template-columns: 200px minmax(0, 1fr); }
        .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .content-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 700px) {
        .shell { display: block; }
        .sidebar { position: static; height: auto; padding: 12px 16px; border-right: 0; border-bottom: 1px solid var(--line); }
        .brand { margin: 0 0 10px; }
        .sidebar nav { display: flex; gap: 4px; overflow-x: auto; }
        .nav-label, .sidebar-footer { display: none; }
        nav a { flex: 0 0 auto; padding: 9px 10px; font-size: 12px; }
        nav a[aria-current="page"] { box-shadow: inset 0 -2px var(--accent); }
        main { padding: 22px 16px 36px; }
    }
    @media (max-width: 480px) {
        .topbar { align-items: start; }
        .top-actions { flex-direction: column; align-items: end; gap: 6px; }
        .admin-chip, .logout { min-height: 34px; padding: 7px 9px; font-size: 11px; }
        .stats { gap: 9px; }
        article.card { padding: 14px; }
        .card strong { margin-top: 11px; }
        .activity-chart { gap: 4px; padding-inline: 12px; }
        .activity-legend { padding-inline: 12px; }
        th, td { padding-inline: 10px; }
    }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
</style>
</head>
<body>
<div class="shell">
<aside class="sidebar" aria-label="管理者ナビゲーション">
    <div class="brand"><span class="brand-mark" aria-hidden="true">S</span><span>SYCS Admin</span></div>
    <p class="nav-label">Workspace</p>
    <nav>
        <a href="#overview" aria-current="page"><span class="nav-icon" aria-hidden="true">▦</span>概要</a>
        <a href="#users"><span class="nav-icon" aria-hidden="true">⌁</span>ユーザー</a>
        <a href="#activity"><span class="nav-icon" aria-hidden="true">♙</span>利用状況</a>
        <a href="#logins"><span class="nav-icon" aria-hidden="true">⌑</span>ログイン履歴</a>
    </nav>
    <div class="sidebar-footer">
        <a href="index.php">← チャットへ戻る</a>
        <a href="logout.php">ログアウト</a>
    </div>
</aside>
<main id="content">
    <header class="topbar">
        <div>
            <h1 id="dashboard-heading" tabindex="-1">管理者ダッシュボード</h1>
            <p class="page-description">SYCS の利用状況と最近のアクティビティ</p>
        </div>
        <div class="top-actions">
            <span class="admin-chip"><span class="live-dot" aria-hidden="true"></span><?= htmlspecialchars($_SESSION['user'] ?? 'admin', ENT_QUOTES, 'UTF-8') ?></span>
            <a class="logout" href="logout.php">ログアウト</a>
        </div>
    </header>

    <section class="section-block" id="overview" aria-labelledby="overview-heading">
        <div class="section-heading">
            <div><h2 id="overview-heading">サービス概要</h2><p>主要な利用指標をまとめています。</p></div>
            <span class="muted"><?= date('Y年n月j日 H:i') ?> 時点</span>
        </div>
        <div class="stats">
            <article class="card">
                <div class="card-heading"><span>登録ユーザー</span><span class="card-icon" aria-hidden="true">♙</span></div>
                <strong><?= number_format((int)$overview['users_total']) ?></strong>
                <p class="card-note"><strong><?= number_format((int)$overview['users_verified']) ?></strong> 確認済み</p>
            </article>
            <article class="card">
                <div class="card-heading"><span>確認待ちユーザー</span><span class="card-icon" aria-hidden="true">◷</span></div>
                <strong><?= number_format((int)$overview['users_pending']) ?></strong>
                <p class="card-note"><span class="<?= (int)$overview['users_pending'] > 0 ? 'warning-text' : '' ?>">アカウント確認が必要</span></p>
            </article>
            <article class="card">
                <div class="card-heading"><span>スレッド</span><span class="card-icon" aria-hidden="true">≡</span></div>
                <strong><?= number_format((int)$overview['threads_total']) ?></strong>
                <p class="card-note">現在利用可能なスレッド</p>
            </article>
            <article class="card">
                <div class="card-heading"><span>メッセージ</span><span class="card-icon" aria-hidden="true">↗</span></div>
                <strong><?= number_format((int)$overview['messages_total']) ?></strong>
                <p class="card-note">過去24時間 <strong><?= number_format((int)$overview['messages_day']) ?></strong> 件</p>
            </article>
            <article class="card">
                <div class="card-heading"><span>ダイレクトメッセージ</span><span class="card-icon" aria-hidden="true">↔</span></div>
                <strong><?= number_format((int)$overview['direct_messages_total']) ?></strong>
                <p class="card-note">過去24時間 <strong><?= number_format((int)$overview['direct_messages_day']) ?></strong> 件</p>
            </article>
            <article class="card">
                <div class="card-heading"><span>ログイン失敗</span><span class="card-icon" aria-hidden="true">!</span></div>
                <strong><?= number_format((int)$overview['login_failures_day']) ?></strong>
                <p class="card-note">過去24時間の認証エラー</p>
            </article>
            <article class="card">
                <div class="card-heading"><span>開催中の会議</span><span class="card-icon" aria-hidden="true">◉</span></div>
                <strong><?= number_format((int)$overview['rooms_open']) ?></strong>
                <p class="card-note">現在オープン中の会議室</p>
            </article>
            <article class="card">
                <div class="card-heading"><span>新規ユーザー</span><span class="card-icon" aria-hidden="true">＋</span></div>
                <strong><?= number_format((int)$overview['users_week']) ?></strong>
                <p class="card-note">過去7日間の登録</p>
            </article>
        </div>
    </section>

    <section class="section-block" id="users" aria-labelledby="users-heading">
        <div class="section-heading">
            <div><h2 id="users-heading">ユーザー管理の概要</h2><p>メール確認待ちのアカウントを優先して表示しています。</p></div>
            <span class="muted"><?= number_format((int)$overview['users_pending']) ?> 件が確認待ち</span>
        </div>
        <section class="panel" aria-labelledby="recent-users-heading">
            <div class="panel-header">
                <div><h2 id="recent-users-heading">最近のユーザー</h2><p>確認待ちユーザーを先頭に表示</p></div>
            </div>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="recent-users-heading">
                <table>
                    <thead><tr><th scope="col">ユーザー</th><th scope="col">アカウント状態</th><th scope="col">登録日時</th></tr></thead>
                    <tbody>
                    <?php $userRows = 0; while ($user = $recentUsers->fetch_assoc()): $userRows++; ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <span class="avatar" aria-hidden="true"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr($user['username'], 0, 1, 'UTF-8') : substr($user['username'], 0, 1), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </td>
                            <td><span class="status-pill <?= (int)$user['is_verified'] ? '' : 'pending' ?>"><?= (int)$user['is_verified'] ? '確認済み' : '確認待ち' ?></span></td>
                            <td class="muted"><?= htmlspecialchars($user['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endwhile; if ($userRows === 0): ?>
                        <tr><td colspan="3" class="empty-state">ユーザーはまだ登録されていません。</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>

    <section class="section-block" id="activity" aria-labelledby="activity-heading">
        <div class="section-heading">
            <div><h2 id="activity-heading">利用状況</h2><p>日ごとの新規登録とチャットメッセージ数です。</p></div>
            <span class="muted">直近7日間</span>
        </div>
        <div class="content-grid">
            <section class="panel" aria-labelledby="weekly-activity-heading">
                <div class="panel-header">
                    <div><h2 id="weekly-activity-heading">日別アクティビティ</h2><p>登録とメッセージの推移</p></div>
                </div>
                <div class="activity-legend" aria-hidden="true">
                    <span class="legend-item"><span class="legend-dot"></span>新規登録</span>
                    <span class="legend-item"><span class="legend-dot messages"></span>メッセージ</span>
                </div>
                <div class="activity-chart" role="img" aria-label="過去7日間の日別登録数とメッセージ数">
                    <?php foreach ($activityDays as $day):
                        $userHeight = max(3, (int) round($day['users'] / $maxDailyActivity * 100));
                        $messageHeight = max(3, (int) round($day['messages'] / $maxDailyActivity * 100));
                    ?>
                        <div class="activity-day" title="<?= htmlspecialchars($day['label'], ENT_QUOTES, 'UTF-8') ?>: 登録 <?= $day['users'] ?> 件、メッセージ <?= $day['messages'] ?> 件">
                            <div class="bar-pair" aria-hidden="true">
                                <span class="bar" style="height:<?= $userHeight ?>%"></span>
                                <span class="bar messages" style="height:<?= $messageHeight ?>%"></span>
                            </div>
                            <time><?= htmlspecialchars($day['label'], ENT_QUOTES, 'UTF-8') ?></time>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel section-block" id="threads" aria-labelledby="threads-heading">
                <div class="panel-header">
                    <div><h2 id="threads-heading">活発なスレッド</h2><p>メッセージ数の多い順</p></div>
                    <span class="muted">上位6件</span>
                </div>
                <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="threads-heading">
                    <table>
                        <thead><tr><th scope="col">#</th><th scope="col">スレッド</th><th scope="col">投稿数</th><th scope="col">最終投稿</th></tr></thead>
                        <tbody>
                        <?php $threadRank = 0; while ($thread = $activeThreads->fetch_assoc()): $threadRank++; ?>
                            <tr>
                                <td class="rank"><?= $threadRank ?></td>
                                <td class="thread-name" title="<?= htmlspecialchars($thread['name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($thread['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= number_format((int)$thread['message_count']) ?></td>
                                <td class="muted"><?= htmlspecialchars($thread['latest_message'] ?? '投稿なし', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endwhile; if ($threadRank === 0): ?>
                            <tr><td colspan="4" class="empty-state">スレッドはまだありません。</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>

    <section class="section-block" id="logins" aria-labelledby="logins-heading">
        <div class="section-heading">
            <div><h2 id="logins-heading">認証アクティビティ</h2><p>直近のログイン・確認コード処理と失敗を確認できます。</p></div>
            <span class="muted">過去24時間の失敗 <?= number_format((int)$overview['login_failures_day']) ?> 件</span>
        </div>
        <section class="panel" aria-labelledby="recent-logins-heading">
            <div class="panel-header">
                <div><h2 id="recent-logins-heading">最近の認証イベント</h2><p>最新10件 ・ 全期間 <?= number_format((int)$overview['logins_total']) ?> 件</p></div>
            </div>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="recent-logins-heading">
                <table>
                    <thead><tr><th scope="col">アカウント / 識別子</th><th scope="col">イベント</th><th scope="col">結果</th><th scope="col">IPアドレス</th><th scope="col">日時</th></tr></thead>
                    <tbody>
                    <?php $loginRows = 0; while ($login = $recentLogins->fetch_assoc()): $loginRows++;
                        $identifier = htmlspecialchars($login['identifier'] ?? '-', ENT_QUOTES, 'UTF-8');
                        $rawPurpose = $login['purpose'] ?? '';
                        $purposeDetails = match ($rawPurpose) {
                            'password_success' => ['label' => 'パスワード認証', 'code' => 100],
                            'password_failure' => ['label' => 'パスワード失敗', 'code' => 401],
                            'code_verified', 'code_verify' => ['label' => '確認コード認証', 'code' => 200],
                            'code_sent', 'code_issue' => ['label' => '確認コード送信', 'code' => 102],
                            'code_failure' => ['label' => '確認コード失敗', 'code' => 401],
                            default => ['label' => 'その他', 'code' => (int)($login['status_code'] ?? 0)],
                        };
                        $statusCode = $purposeDetails['code'] ?: (int)($login['status_code'] ?? 0);
                        $statusClass = match ($statusCode) {
                            100, 200 => 'status-code-success',
                            102 => 'status-code-processing',
                            401 => 'status-code-failure',
                            default => 'status-code-processing',
                        };
                        $ip = htmlspecialchars($login['ip_address'] ?? '-', ENT_QUOTES, 'UTF-8');
                        $attempted = htmlspecialchars($login['attempted_at'] ?? '-', ENT_QUOTES, 'UTF-8');
                    ?>
                        <tr>
                            <td><?= $identifier ?></td>
                            <td class="purpose"><?= htmlspecialchars($purposeDetails['label'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="status-code <?= $statusClass ?>"><?= $statusCode ?: '—' ?></span></td>
                            <td class="muted"><?= $ip ?></td>
                            <td class="muted"><?= $attempted ?></td>
                        </tr>
                    <?php endwhile; if ($loginRows === 0): ?>
                        <tr><td colspan="5" class="empty-state">認証履歴はまだありません。</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</main>
</div>
</body>
</html>
