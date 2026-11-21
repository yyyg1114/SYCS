<?php
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/db_init.php';

db_init($mysqli);

/**
 * ユーザーがログインしているかをチェック
 */
function isLoggedIn()
{
    return Session::getInstance()->has('user_id');
}

/**
 * ログイン必須ページで呼ぶ
 * ログインしていなければ login.php にリダイレクト
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: ../frontend/login.php');
        exit();
    }
}

/**
 * 現在のログインユーザー情報を取得
 */
function getCurrentUser()
{
    global $mysqli;
    $userId = Session::getInstance()->get('user_id');
    if (!$userId) return null;

    $stmt = $mysqli->prepare("SELECT id, username, email FROM users WHERE id=?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * 管理者専用ページで認証し、セッション値をDBのアカウント名と照合する。
 */
function requireAdmin()
{
    global $mysqli;
    if (!isLoggedIn()) {
        header('Location: ../frontend/login.php');
        exit();
    }

    $userId = (int) Session::getInstance()->get('user_id');
    $stmt = $mysqli->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || strcasecmp($row['username'], 'admin') !== 0 || Session::getInstance()->get('is_admin') !== true) {
        header('Location: ../frontend/index.php');
        exit();
    }
}

/**
 * ログアウト処理
 */
function logout()
{
    // Session ユーティリティを使用してセッションを破棄
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
    }

    // セッションクッキーを明示的に削除
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // セッションIDを再生成してから破棄（古いIDを無効化）
    session_regenerate_id(true);
    session_destroy();

    header('Location: ../frontend/login.php');
    exit();
}
