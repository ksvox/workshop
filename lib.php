<?php
// 英語で歌おう！練習アプリ ― 土台（DB・ログイン共通）
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo');

function env(string $key, string $default = ''): string {
    $v = getenv($key);
    if ($v !== false && $v !== '') return $v;
    // DeployNow は接続情報を .env ファイルとして配置するため、そちらも読む
    static $fileEnv = null;
    if ($fileEnv === null) {
        $fileEnv = [];
        $path = __DIR__ . '/.env';
        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') continue;
                $pos = strpos($line, '=');
                if ($pos === false) continue;
                $k = trim(substr($line, 0, $pos));
                $val = trim(substr($line, $pos + 1));
                if (strlen($val) >= 2 && ($val[0] === '"' || $val[0] === "'")) $val = substr($val, 1, -1);
                $fileEnv[$k] = $val;
            }
        }
    }
    return $fileEnv[$key] ?? $default;
}

// DATABASE_URL（mysql://ユーザー:パスワード@ホスト:ポート/DB名）の形でも受け取れるようにする
function dsnFromUrl(string $url): ?array {
    $p = parse_url($url);
    if ($p === false || ($p['scheme'] ?? '') !== 'mysql' || empty($p['host'])) return null;
    $dbname = ltrim((string)($p['path'] ?? ''), '/');
    if ($dbname === '') return null;
    $dsn = 'mysql:host=' . $p['host'] . ';dbname=' . $dbname . ';charset=utf8mb4';
    if (!empty($p['port'])) $dsn = 'mysql:host=' . $p['host'] . ';port=' . $p['port'] . ';dbname=' . $dbname . ';charset=utf8mb4';
    return [$dsn, urldecode((string)($p['user'] ?? '')), urldecode((string)($p['pass'] ?? ''))];
}

// DB_HOST / DB_DATABASE / DB_USERNAME … のバラバラの形からも組み立てる（DeployNow の .env の標準形）
function dsnFromParts(): ?array {
    $host = env('DB_HOST');
    $name = env('DB_DATABASE', env('DB_NAME'));
    if ($host === '' || $name === '') return null;
    $port = env('DB_PORT', '3306');
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    return [$dsn, env('DB_USER', env('DB_USERNAME')), env('DB_PASS', env('DB_PASSWORD'))];
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dsn = env('DB_DSN');
    $user = env('DB_USER');
    $pass = env('DB_PASS');
    if ($dsn === '' && env('DATABASE_URL') !== '') {
        // DeployNow が接続情報を URL の形で渡してくる場合の受け口
        $parsed = dsnFromUrl(env('DATABASE_URL'));
        if ($parsed !== null) [$dsn, $user, $pass] = $parsed;
    }
    if ($dsn === '') {
        $parsed = dsnFromParts();
        if ($parsed !== null) [$dsn, $user, $pass] = $parsed;
    }
    if ($dsn !== '') {
        // 本番（DeployNow / MariaDB）: DB_DSN, DB_USER, DB_PASS を環境変数で渡す
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } else {
        // ローカル確認用（SQLite）
        $dir = __DIR__ . '/data';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $dir . '/app.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    createTables($pdo);
    return $pdo;
}

function createTables(PDO $pdo): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS passes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kind VARCHAR(10) NOT NULL,
            pass_hash VARCHAR(255) NOT NULL,
            label VARCHAR(100) NOT NULL DEFAULT '',
            expires_on DATE NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_tokens (
            selector VARCHAR(24) PRIMARY KEY,
            pass_id INT NOT NULL,
            token_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            skey VARCHAR(100) PRIMARY KEY,
            svalue TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS prompter_songs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL DEFAULT '',
            bpm INT NOT NULL DEFAULT 84,
            data LONGTEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS lyrics_songs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL DEFAULT '',
            data LONGTEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS passes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kind TEXT NOT NULL,
            pass_hash TEXT NOT NULL,
            label TEXT NOT NULL DEFAULT '',
            expires_on TEXT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_tokens (
            selector TEXT PRIMARY KEY,
            pass_id INTEGER NOT NULL,
            token_hash TEXT NOT NULL,
            expires_at TEXT NOT NULL
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            skey TEXT PRIMARY KEY,
            svalue TEXT
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS prompter_songs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL DEFAULT '',
            bpm INTEGER NOT NULL DEFAULT 84,
            data TEXT NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS lyrics_songs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL DEFAULT '',
            data TEXT NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
    }
}

/* ---------- 設定（キー・値） ---------- */
function settingGet(string $key): ?string {
    $st = db()->prepare("SELECT svalue FROM settings WHERE skey = ?");
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? null : (string)$v;
}
function settingSet(string $key, string $value): void {
    $driver = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $st = db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)");
    } else {
        $st = db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue");
    }
    $st->execute([$key, $value]);
}

/* ---------- ログインの総当たり対策（失敗が続くほど応答を遅くする。締め出しはしない） ---------- */
function loginFailKey(): string {
    return 'login_fails_' . substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16);
}
function loginFailDelay(): void {
    $raw = settingGet(loginFailKey());
    $count = 0; $since = 0;
    if ($raw !== null && str_contains($raw, ':')) {
        [$c, $t] = explode(':', $raw);
        $count = (int)$c; $since = (int)$t;
    }
    if (time() - $since > 600) $count = 0; // 10分経ったら数え直し
    $count++;
    settingSet(loginFailKey(), $count . ':' . time());
    if ($count >= 3) sleep(min(8, 1 << min(3, $count - 3))); // 3回目から 1・2・4・8秒
}
function loginFailClear(): void {
    settingSet(loginFailKey(), '0:' . time());
}

/* ---------- プロンプターの曲 ---------- */
function prompterSongs(): array {
    $st = db()->query("SELECT id, title, bpm, updated_at FROM prompter_songs ORDER BY id");
    return $st->fetchAll();
}
function prompterSong(int $id): ?array {
    $st = db()->prepare("SELECT * FROM prompter_songs WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) return null;
    $row['blocks'] = json_decode((string)$row['data'], true) ?: [];
    return $row;
}
function prompterSeedIfNeeded(): void {
    if (settingGet('prompter_seeded') !== null) return;
    $chorus = [];
    foreach ([
        'Oh, when the saints go marching in',
        'Oh, when the saints go marching in',
        'Oh, Lord, I wanna be in that number',
        'When the saints go marching in',
    ] as $t) { $chorus[] = ['text' => $t, 'bars' => 2]; }
    $blocks = [
        ['type' => 'intro', 'bars' => 4],
        ['type' => 'lyrics', 'lines' => $chorus],
        ['type' => 'lyrics', 'lines' => $chorus],
    ];
    $st = db()->prepare("INSERT INTO prompter_songs (title, bpm, data) VALUES (?, ?, ?)");
    $st->execute(['聖者の行進', 84, json_encode($blocks, JSON_UNESCAPED_UNICODE)]);
    settingSet('prompter_seeded', '1');
}

/* ---------- 歌詞表示（メモ付き）の曲 ---------- */
// data の形式: 行の配列。各行は断片の配列。
// 断片: { t: 文字, cw: 1=内容語（赤）, b: [開始位置, 長さ]=アクセント（太字）, lk: 番号=リンキング（同じ番号が続くと波線でつなぐ） }
function lyricsSongs(): array {
    $st = db()->query("SELECT id, title, updated_at FROM lyrics_songs ORDER BY id");
    return $st->fetchAll();
}
function lyricsSong(int $id): ?array {
    $st = db()->prepare("SELECT * FROM lyrics_songs WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) return null;
    $row['lines'] = json_decode((string)$row['data'], true) ?: [];
    return $row;
}

/* ---------- パスワード（パス）管理 ---------- */
function adminPassRow(): ?array {
    $st = db()->query("SELECT * FROM passes WHERE kind = 'admin' ORDER BY id LIMIT 1");
    $row = $st->fetch();
    return $row ?: null;
}
function guestPassRows(): array {
    $st = db()->query("SELECT * FROM passes WHERE kind = 'guest' ORDER BY id");
    return $st->fetchAll();
}
function passIsValid(array $row): bool {
    if ($row['kind'] === 'admin') return true;
    if (empty($row['expires_on'])) return true;
    return date('Y-m-d') <= $row['expires_on']; // 終了日当日まで有効
}
function findPassByPassword(string $password): ?array {
    $admin = adminPassRow();
    if ($admin && password_verify($password, $admin['pass_hash'])) return $admin;
    foreach (guestPassRows() as $g) {
        if (passIsValid($g) && password_verify($password, $g['pass_hash'])) return $g;
    }
    return null;
}

/* ---------- ログイン状態 ---------- */
function startSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}
function currentPass(): ?array {
    startSession();
    if (!empty($_SESSION['pass_id'])) {
        $st = db()->prepare("SELECT * FROM passes WHERE id = ?");
        $st->execute([$_SESSION['pass_id']]);
        $row = $st->fetch();
        if ($row && passIsValid($row)) return $row;
        unset($_SESSION['pass_id'], $_SESSION['role']);
    }
    // 「開いたまま」用のクッキー
    if (!empty($_COOKIE['eigo_remember'])) {
        $parts = explode(':', $_COOKIE['eigo_remember'], 2);
        if (count($parts) === 2) {
            [$selector, $token] = $parts;
            $st = db()->prepare("SELECT t.*, p.kind FROM login_tokens t JOIN passes p ON p.id = t.pass_id WHERE t.selector = ?");
            $st->execute([$selector]);
            $t = $st->fetch();
            if ($t && hash_equals($t['token_hash'], hash('sha256', $token)) && $t['expires_at'] >= date('Y-m-d H:i:s')) {
                $st2 = db()->prepare("SELECT * FROM passes WHERE id = ?");
                $st2->execute([$t['pass_id']]);
                $row = $st2->fetch();
                if ($row && passIsValid($row)) {
                    $_SESSION['pass_id'] = (int)$row['id'];
                    $_SESSION['role'] = $row['kind'];
                    return $row;
                }
            }
        }
    }
    return null;
}
function doLogin(array $passRow): void {
    startSession();
    session_regenerate_id(true);
    $_SESSION['pass_id'] = (int)$passRow['id'];
    $_SESSION['role'] = $passRow['kind'];
    // 開いたまま用トークン（ゲストはパスの終了日まで、管理者は180日）
    $selector = bin2hex(random_bytes(9));
    $token = bin2hex(random_bytes(32));
    if ($passRow['kind'] === 'guest' && !empty($passRow['expires_on'])) {
        $expires = $passRow['expires_on'] . ' 23:59:59';
    } else {
        $expires = date('Y-m-d H:i:s', strtotime('+180 days'));
    }
    $st = db()->prepare("INSERT INTO login_tokens (selector, pass_id, token_hash, expires_at) VALUES (?, ?, ?, ?)");
    $st->execute([$selector, (int)$passRow['id'], hash('sha256', $token), $expires]);
    setcookie('eigo_remember', $selector . ':' . $token, [
        'expires' => strtotime($expires),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
function doLogout(): void {
    startSession();
    if (!empty($_COOKIE['eigo_remember'])) {
        $parts = explode(':', $_COOKIE['eigo_remember'], 2);
        if (count($parts) === 2) {
            $st = db()->prepare("DELETE FROM login_tokens WHERE selector = ?");
            $st->execute([$parts[0]]);
        }
        setcookie('eigo_remember', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', false, true);
    }
    session_destroy();
}
function requireLogin(): array {
    $row = currentPass();
    if ($row === null) {
        header('Location: index.php');
        exit;
    }
    return $row;
}
function csrfToken(): string {
    startSession();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrfCheck(): void {
    startSession();
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', (string)$_POST['csrf'])) {
        http_response_code(400);
        exit('不正な送信です。画面を戻ってやり直してください。');
    }
}
function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

/* ---------- 準備中ページの共通表示 ---------- */
function stubPage(string $title, array $passRow): void {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . h($title) . '｜英語で歌おう！練習アプリ</title>'
        . '<link rel="stylesheet" href="style.css"></head><body class="plain">'
        . '<div class="plainWrap"><p class="back"><a href="index.php">← トップ（メニュー）へ</a></p>'
        . '<h1>' . h($title) . '</h1><p>このページは準備中です。</p></div>'
        . '</body></html>';
}
