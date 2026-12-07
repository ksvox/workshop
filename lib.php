<?php
// 英語で歌おう！練習アプリ ― 土台（DB・ログイン共通）
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo');

function env(string $key, string $default = ''): string {
    $v = getenv($key);
    if ($v !== false && $v !== '') return $v;
    // 接続情報は .env ファイルからも読む。探す場所は、アプリのフォルダ内 → 1つ上 → 2つ上
    // の順（ロリポップでは2つ上に置くと、ウェブから直接見えないホームフォルダに置ける）
    static $fileEnv = null;
    if ($fileEnv === null) {
        $fileEnv = [];
        $path = null;
        foreach ([__DIR__ . '/.env', dirname(__DIR__) . '/.env', dirname(__DIR__, 2) . '/.env'] as $cand) {
            if (is_file($cand)) { $path = $cand; break; }
        }
        if ($path !== null) {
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
            youtube_url VARCHAR(500) NOT NULL DEFAULT '',
            original_url VARCHAR(500) NOT NULL DEFAULT '',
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
            youtube_url TEXT NOT NULL DEFAULT '',
            original_url TEXT NOT NULL DEFAULT '',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
    }
    // 既存テーブルへの列の追加（後付けの列追加）
    $wantedCols = ['youtube_url', 'original_url'];
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $existingCols = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lyrics_songs'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($wantedCols as $c) {
            if (!in_array($c, $existingCols, true)) $pdo->exec("ALTER TABLE lyrics_songs ADD COLUMN $c VARCHAR(500) NOT NULL DEFAULT ''");
        }
    } else {
        $existingCols = [];
        foreach ($pdo->query("PRAGMA table_info(lyrics_songs)") as $col) $existingCols[] = $col['name'];
        foreach ($wantedCols as $c) {
            if (!in_array($c, $existingCols, true)) $pdo->exec("ALTER TABLE lyrics_songs ADD COLUMN $c TEXT NOT NULL DEFAULT ''");
        }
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
// 講座の課題曲（2026-11-27、先生が指定）。タイトルで照合するので、曲やURLの差し替えにも追随する。
// 歌詞データ（data）はここでは触らない。歌詞シートを受け取ってから別途入れる。
function lyricsSeedIfNeeded(): void {
    if (settingGet('lyrics_seeded_v2') !== null) return;
    $songs = [
        ['Rhythm of the Rain（悲しき雨音）', 'https://youtu.be/SVKT-kfPJVg', 'https://youtu.be/JQTMInKatiw'],
        ['Tie a Yellow Ribbon Round the Ole Oak Tree（幸せの黄色いリボン）', 'https://youtu.be/SFl808SyhCE', 'https://youtu.be/9g_jJyVX4BU'],
        ['Ob-La-Di, Ob-La-Da', 'https://youtu.be/MEm2Shlwd4k', 'https://youtu.be/ys2MjtnUSSY'],
        ['Top of the World', 'https://youtu.be/Y5AXZHTUNsw', 'https://youtu.be/cdKYecxwp6M'],
        ['Can\'t Take My Eyes Off You（君の瞳に恋してる）', 'https://youtu.be/0s2vKMGKfm4', 'https://youtu.be/tABdf6huu7g'],
        ['Daydream Believer', 'https://youtu.be/DcKJWXmTHIo', 'https://youtu.be/vnHEg_NLN5k'],
    ];
    db()->exec("DELETE FROM lyrics_songs WHERE title = 'Sing'"); // 差し替え前の曲が残っていたら消す
    $find = db()->prepare("SELECT id FROM lyrics_songs WHERE title = ?");
    $ins = db()->prepare("INSERT INTO lyrics_songs (title, data, youtube_url, original_url) VALUES (?, '[]', ?, ?)");
    $upd = db()->prepare("UPDATE lyrics_songs SET youtube_url = ?, original_url = ? WHERE id = ?");
    foreach ($songs as [$t, $karaoke, $original]) {
        $find->execute([$t]);
        $id = $find->fetchColumn();
        if ($id === false) $ins->execute([$t, $karaoke, $original]);
        else $upd->execute([$karaoke, $original, (int)$id]);
    }
    settingSet('lyrics_seeded_v2', '1');
}
// Daydream Believer のカラオケ差し替え（2026-11-30、先生が新しい動画の埋め込みコードを送付）。
// 初期投入が済んだ後でも1回だけ追随する。
function lyricsUrlSync20261130(): void {
    if (settingGet('lyrics_url_sync_20261130') !== null) return;
    $st = db()->prepare("UPDATE lyrics_songs SET youtube_url = ? WHERE title = ?");
    $st->execute(['https://youtu.be/DcKJWXmTHIo', 'Daydream Believer']);
    settingSet('lyrics_url_sync_20261130', '1');
}
// Ob-La-Di, Ob-La-Da のカラオケ差し替え（2026-12-07、先生が新しい動画の埋め込みコードを送付）。
// 初期投入が済んだ後でも1回だけ追随する。
function lyricsUrlSync20261207(): void {
    if (settingGet('lyrics_url_sync_20261207') !== null) return;
    $st = db()->prepare("UPDATE lyrics_songs SET youtube_url = ? WHERE title = ?");
    $st->execute(['https://youtu.be/MEm2Shlwd4k', 'Ob-La-Di, Ob-La-Da']);
    settingSet('lyrics_url_sync_20261207', '1');
}
// 先生がYouTubeから取得した公式の埋め込みコードのアドレス（2026-11-30受領、Ob-La-Di は2026-12-07差し替え）。動画IDで引く。
// 一覧にない動画は、IDから組み立てた標準の埋め込みアドレスを使う。
function lyricsEmbedSrc(?string $url): ?string {
    if (!$url) return null;
    if (!preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})~', $url, $m)) return null;
    $map = [
        'SVKT-kfPJVg' => 'https://www.youtube.com/embed/SVKT-kfPJVg?si=t3_4ACXjLpxNStXY',
        'JQTMInKatiw' => 'https://www.youtube.com/embed/JQTMInKatiw?si=Lpmlr-33lqb8xuNy',
        'SFl808SyhCE' => 'https://www.youtube.com/embed/SFl808SyhCE?si=c8cc9_GqCRD2xUKW',
        '9g_jJyVX4BU' => 'https://www.youtube.com/embed/9g_jJyVX4BU?si=qfmxvy2wcafyIO0L',
        'MEm2Shlwd4k' => 'https://www.youtube.com/embed/MEm2Shlwd4k?si=o1BJaQeDFtKUxVEj',
        'ys2MjtnUSSY' => 'https://www.youtube.com/embed/ys2MjtnUSSY?si=2Ln3NpC7ZBXHBz04',
        'Y5AXZHTUNsw' => 'https://www.youtube.com/embed/Y5AXZHTUNsw?si=Jn-W4ut9cBJqH_2_',
        'cdKYecxwp6M' => 'https://www.youtube.com/embed/cdKYecxwp6M?si=ZjvcAxFTdjoFk6yI',
        '0s2vKMGKfm4' => 'https://www.youtube.com/embed/0s2vKMGKfm4?si=l5_B3HP-zNmxLBhB',
        'tABdf6huu7g' => 'https://www.youtube.com/embed/tABdf6huu7g?si=VXOxrfvUF8OmMofL',
        'DcKJWXmTHIo' => 'https://www.youtube.com/embed/DcKJWXmTHIo?si=6hFYGZmbk5GneU9e',
        'vnHEg_NLN5k' => 'https://www.youtube.com/embed/vnHEg_NLN5k?si=Mf-WtIad7TiNmSPc',
    ];
    return $map[$m[1]] ?? ('https://www.youtube.com/embed/' . $m[1]);
}

// 「Rhythm of the Rain」の歌詞（2026-11-27、先生から歌詞シートを受領。注釈はシロの下書き）
function lyricsDataSeedIfNeeded(): void {
    if (settingGet('lyrics_data_rhythm_v3') !== null) return;
    $json = <<<'JSON'
[{"segs":[{"t":"Listen ","cw":1,"a":[1,1]},{"t":"to "},{"t":"the "},{"t":"rhythm ","cw":1,"a":[2,1]},{"t":"of "},{"t":"the "},{"t":"falling ","cw":1,"a":[1,1]},{"t":"rain","cw":1,"a":[1,2]}],"links":[[19,22]]},{"segs":[{"t":"Telling ","cw":1,"a":[1,1]},{"t":"me "},{"t":"just ","cw":1,"a":[1,1]},{"t":"what ","cw":1,"a":[2,1]},{"t":"a "},{"t":"fool ","cw":1,"a":[1,2]},{"t":"I've "},{"t":"been"}],"links":[[14,18],[19,22],[26,29]]},{"segs":[{"t":"I "},{"t":"wish ","cw":1,"a":[1,1]},{"t":"that "},{"t":"it "},{"t":"would "},{"t":"go ","cw":1,"a":[1,1]},{"t":"and "},{"t":"let ","cw":1,"a":[1,1]},{"t":"me "},{"t":"cry ","cw":1,"a":[2,1]},{"t":"in "},{"t":"vain","cw":1,"a":[1,2]}],"links":[[10,16],[19,22],[26,29],[30,33]]},{"segs":[{"t":"And "},{"t":"let ","cw":1,"a":[1,1]},{"t":"me "},{"t":"be "},{"t":"alone ","cw":1,"a":[2,1]},{"t":"again","cw":1,"a":[2,2]}],"links":[[2,5],[6,9],[17,21]]},{"segs":[{"t":"The "},{"t":"only ","cw":1,"a":[0,1]},{"t":"girl ","cw":1,"a":[1,1]},{"t":"I "},{"t":"care ","cw":1,"a":[1,1]},{"t":"about "},{"t":"has "},{"t":"gone ","cw":1,"a":[1,1]},{"t":"away","cw":1,"a":[2,2]}],"links":[[12,15],[18,22],[25,28],[29,32],[33,37]]},{"segs":[{"t":"Looking ","cw":1,"a":[1,2]},{"t":"for "},{"t":"a "},{"t":"brand-new ","cw":1,"a":[2,1]},{"t":"start","cw":1,"a":[2,1]}],"links":[[10,13]]},{"segs":[{"t":"But "},{"t":"little ","cw":1,"a":[1,1]},{"t":"does "},{"t":"she "},{"t":"know ","cw":1,"a":[2,2]},{"t":"that "},{"t":"when "},{"t":"she "},{"t":"left ","cw":1,"a":[1,1]},{"t":"that "},{"t":"day","cw":1,"a":[1,2]}],"links":[[2,5],[28,32],[42,46],[47,50]]},{"segs":[{"t":"Along ","cw":1,"a":[2,1]},{"t":"with "},{"t":"her, "},{"t":"she "},{"t":"took ","cw":1,"a":[1,2]},{"t":"my "},{"t":"heart","cw":1,"a":[1,2]}],"links":[[23,26]]},{"segs":[{"t":"Rain, ","cw":1,"a":[1,2]},{"t":"please ","cw":1,"a":[2,2]},{"t":"tell ","cw":1,"a":[1,1]},{"t":"me "},{"t":"now ","cw":1,"a":[1,2]},{"t":"does "},{"t":"that "},{"t":"seem ","cw":1,"a":[1,2]},{"t":"fair","cw":1,"a":[1,2]}],"links":[[10,14],[33,36]]},{"segs":[{"t":"For "},{"t":"her "},{"t":"to "},{"t":"steal ","cw":1,"a":[2,2]},{"t":"my "},{"t":"heart ","cw":1,"a":[1,2]},{"t":"away ","cw":1,"a":[2,2]},{"t":"when "},{"t":"she "},{"t":"don't "},{"t":"care?","cw":1,"a":[1,1]}],"links":[[24,27],[44,47]]},{"segs":[{"t":"I "},{"t":"can't "},{"t":"love ","cw":1,"a":[1,1]},{"t":"another ","cw":1,"a":[2,1]},{"t":"when "},{"t":"my "},{"t":"heart's ","cw":1,"a":[1,2]},{"t":"somewhere ","cw":1,"a":[1,1]},{"t":"far ","cw":1,"a":[1,1]},{"t":"away","cw":1,"a":[2,2]}],"links":[[6,9],[10,14],[35,38],[49,52]]},{"segs":[{"t":"★ Verse 2（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"Rain, ","cw":1,"a":[1,2]},{"t":"won't "},{"t":"you "},{"t":"tell ","cw":1,"a":[1,1]},{"t":"her "},{"t":"that "},{"t":"I "},{"t":"love ","cw":1,"a":[1,1]},{"t":"her "},{"t":"so?","cw":1,"a":[1,1]}],"links":[[10,13],[28,31]]},{"segs":[{"t":"Please ","cw":1,"a":[2,2]},{"t":"ask ","cw":1,"a":[0,1]},{"t":"the "},{"t":"sun ","cw":1,"a":[1,1]},{"t":"to "},{"t":"set ","cw":1,"a":[1,1]},{"t":"her "},{"t":"heart ","cw":1,"a":[1,2]},{"t":"aglow","cw":1,"a":[3,2]}],"links":[[4,8],[9,13],[24,27],[34,37]]},{"segs":[{"t":"Rain ","cw":1,"a":[1,2]},{"t":"in "},{"t":"her "},{"t":"heart ","cw":1,"a":[1,2]},{"t":"and "},{"t":"let ","cw":1,"a":[1,1]},{"t":"the "},{"t":"love ","cw":1,"a":[1,1]},{"t":"we "},{"t":"knew ","cw":1,"a":[2,2]},{"t":"start ","cw":1,"a":[2,1]},{"t":"to "},{"t":"grow","cw":1,"a":[2,2]}],"links":[[3,6],[16,19],[20,23],[24,28],[47,50]]},{"segs":[{"t":"★ Verse 1（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"Oh, "},{"t":"listen ","cw":1,"a":[1,1]},{"t":"to "},{"t":"the "},{"t":"falling ","cw":1,"a":[1,1]},{"t":"rain","cw":1,"a":[1,2]}],"links":[]},{"segs":[{"t":"Pitter-patter, ","cw":1,"a":[1,1]},{"t":"pitter-patter","cw":1,"a":[1,1]}],"links":[]},{"segs":[{"t":"Oh, "},{"t":"oh, "},{"t":"oh, "},{"t":"listen ","cw":1,"a":[1,1]},{"t":"to "},{"t":"the "},{"t":"falling ","cw":1,"a":[1,1]},{"t":"rain","cw":1,"a":[1,2]}],"links":[]},{"segs":[{"t":"Pitter-patter, ","cw":1,"a":[1,1]},{"t":"pitter-patter","cw":1,"a":[1,1]}],"links":[]}]
JSON;
    $st = db()->prepare("UPDATE lyrics_songs SET data = ? WHERE title = ?");
    $st->execute([$json, 'Rhythm of the Rain（悲しき雨音）']);
    settingSet('lyrics_data_rhythm_v3', '1');
}

// 「Tie a Yellow Ribbon」の歌詞（2026-11-27、先生から歌詞シートを受領。注釈はシロの下書き）
function lyricsData2SeedIfNeeded(): void {
    if (settingGet('lyrics_data_ribbon_v3') !== null) return;
    $json = <<<'JSON'
[{"segs":[{"t":"I'm "},{"t":"coming ","cw":1,"a":[1,1]},{"t":"home. ","cw":1,"a":[1,1]},{"t":"I've "},{"t":"done ","cw":1,"a":[1,1]},{"t":"my "},{"t":"time","cw":1,"a":[1,1]}],"links":[]},{"segs":[{"t":"Now ","cw":1,"a":[1,2]},{"t":"I've "},{"t":"got ","cw":1,"a":[1,1]},{"t":"to "},{"t":"know ","cw":1,"a":[2,2]},{"t":"what ","cw":1,"a":[2,1]},{"t":"is "},{"t":"and "},{"t":"isn't "},{"t":"mine","cw":1,"a":[1,1]}],"links":[[11,14],[24,30],[31,34],[37,40]]},{"segs":[{"t":"If "},{"t":"you "},{"t":"received ","cw":1,"a":[3,2]},{"t":"my "},{"t":"letter ","cw":1,"a":[1,1]},{"t":"telling ","cw":1,"a":[1,1]},{"t":"you "},{"t":"I'd "},{"t":"soon ","cw":1,"a":[1,2]},{"t":"be "},{"t":"free","cw":1,"a":[2,2]}],"links":[[14,17],[40,43]]},{"segs":[{"t":"Then "},{"t":"you'll "},{"t":"know ","cw":1,"a":[2,2]},{"t":"just ","cw":1,"a":[1,1]},{"t":"what ","cw":1,"a":[2,1]},{"t":"to "},{"t":"do ","cw":1,"a":[1,1]},{"t":"if "},{"t":"you "},{"t":"still ","cw":1,"a":[2,1]},{"t":"want ","cw":1,"a":[1,1]},{"t":"me"}],"links":[[20,24],[25,28],[49,52]]},{"segs":[{"t":"If "},{"t":"you "},{"t":"still ","cw":1,"a":[2,1]},{"t":"want ","cw":1,"a":[1,1]},{"t":"me"}],"links":[[16,19]]},{"segs":[{"t":"Oh, "},{"t":"tie ","cw":1,"a":[1,2]},{"t":"a "},{"t":"yellow ","cw":1,"a":[1,1]},{"t":"ribbon ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree","cw":1,"a":[2,2]}],"links":[[29,33],[36,44]]},{"segs":[{"t":"It's "},{"t":"been "},{"t":"three ","cw":1,"a":[3,2]},{"t":"long ","cw":1,"a":[1,1]},{"t":"years","cw":1,"a":[1,2]}],"links":[[3,6]]},{"segs":[{"t":"Do "},{"t":"you "},{"t":"still ","cw":1,"a":[2,1]},{"t":"want ","cw":1,"a":[1,1]},{"t":"me? "},{"t":"(Still ","cw":1,"a":[3,1]},{"t":"want ","cw":1,"a":[1,1]},{"t":"me?)"}],"links":[[16,19],[32,35]]},{"segs":[{"t":"If "},{"t":"I "},{"t":"don't "},{"t":"see ","cw":1,"a":[1,2]},{"t":"a "},{"t":"ribbon ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree","cw":1,"a":[2,2]}],"links":[[1,4],[9,12],[29,33],[36,44]]},{"segs":[{"t":"I'll "},{"t":"stay ","cw":1,"a":[2,2]},{"t":"on "},{"t":"the "},{"t":"bus","cw":1,"a":[1,1]}],"links":[]},{"segs":[{"t":"Forget ","cw":1,"a":[4,1]},{"t":"about "},{"t":"us","cw":1,"a":[0,1]}],"links":[[5,8],[11,14]]},{"segs":[{"t":"Put ","cw":1,"a":[1,1]},{"t":"the "},{"t":"blame ","cw":1,"a":[2,1]},{"t":"on "},{"t":"me"}],"links":[[2,6],[11,15]]},{"segs":[{"t":"If "},{"t":"I "},{"t":"don't "},{"t":"see ","cw":1,"a":[1,2]},{"t":"a "},{"t":"yellow ","cw":1,"a":[1,1]},{"t":"ribbon ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree","cw":1,"a":[2,2]}],"links":[[1,4],[9,12],[36,40],[43,51]]},{"segs":[{"t":"Bus ","cw":1,"a":[1,1]},{"t":"driver, ","cw":1,"a":[2,1]},{"t":"please ","cw":1,"a":[2,2]},{"t":"look ","cw":1,"a":[1,2]},{"t":"for "},{"t":"me"}],"links":[[2,5],[22,25]]},{"segs":[{"t":"'Cause "},{"t":"I "},{"t":"couldn't "},{"t":"bear ","cw":1,"a":[1,2]},{"t":"to "},{"t":"see ","cw":1,"a":[1,2]},{"t":"what ","cw":1,"a":[2,1]},{"t":"I "},{"t":"might "},{"t":"see","cw":1,"a":[1,2]}],"links":[[4,8],[16,19],[33,36],[41,44]]},{"segs":[{"t":"I'm "},{"t":"really ","cw":1,"a":[1,2]},{"t":"still ","cw":1,"a":[2,1]},{"t":"in "},{"t":"prison, ","cw":1,"a":[2,1]},{"t":"and "},{"t":"my "},{"t":"love, ","cw":1,"a":[1,1]},{"t":"she "},{"t":"holds ","cw":1,"a":[1,1]},{"t":"the "},{"t":"key","cw":1,"a":[1,2]}],"links":[[14,18],[25,29],[30,33]]},{"segs":[{"t":"A "},{"t":"simple ","cw":1,"a":[1,1]},{"t":"yellow ","cw":1,"a":[1,1]},{"t":"ribbon's ","cw":1,"a":[1,1]},{"t":"what ","cw":1,"a":[2,1]},{"t":"I "},{"t":"need ","cw":1,"a":[1,2]},{"t":"to "},{"t":"set ","cw":1,"a":[1,1]},{"t":"me "},{"t":"free","cw":1,"a":[2,2]}],"links":[[28,31],[35,38],[42,45]]},{"segs":[{"t":"I "},{"t":"wrote ","cw":1,"a":[2,1]},{"t":"and "},{"t":"told ","cw":1,"a":[1,1]},{"t":"her "},{"t":"please","cw":1,"a":[2,2]}],"links":[[5,9],[10,13],[15,18]]},{"segs":[{"t":"★ 「Oh, tie a yellow ribbon〜」（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"Now ","cw":1,"a":[1,2]},{"t":"the "},{"t":"whole ","cw":1,"a":[2,1]},{"t":"damn ","cw":1,"a":[1,1]},{"t":"bus ","cw":1,"a":[1,1]},{"t":"is "},{"t":"cheering","cw":1,"a":[2,2]}],"links":[[21,24]]},{"segs":[{"t":"And "},{"t":"I "},{"t":"can't "},{"t":"believe ","cw":1,"a":[3,2]},{"t":"I "},{"t":"see","cw":1,"a":[1,2]}],"links":[[2,5],[10,13],[17,21]]},{"segs":[{"t":"A "},{"t":"hundred ","cw":1,"a":[1,1]},{"t":"yellow ","cw":1,"a":[1,1]},{"t":"ribbons ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree","cw":1,"a":[2,2]}],"links":[[8,11],[30,34],[37,45]]},{"segs":[{"t":"I'm "},{"t":"coming ","cw":1,"a":[1,1]},{"t":"home, ","cw":1,"a":[1,1]},{"t":"mm-hmm"}],"links":[[13,18]]},{"segs":[{"t":"(Tie ","cw":1,"a":[2,2]},{"t":"a "},{"t":"ribbon ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree","cw":1,"a":[2,2]}],"links":[[19,23],[26,34]]},{"segs":[{"t":"Tie ","cw":1,"a":[1,2]},{"t":"a "},{"t":"ribbon ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree","cw":1,"a":[2,2]}],"links":[[18,22],[25,33]]},{"segs":[{"t":"Tie ","cw":1,"a":[1,2]},{"t":"a "},{"t":"ribbon ","cw":1,"a":[1,1]},{"t":"'round ","cw":1,"a":[2,2]},{"t":"the "},{"t":"ole ","cw":1,"a":[0,1]},{"t":"oak ","cw":1,"a":[0,2]},{"t":"tree…)","cw":1,"a":[2,2]}],"links":[[18,22],[25,33]]}]
JSON;
    $st = db()->prepare("UPDATE lyrics_songs SET data = ? WHERE title = ?");
    $st->execute([$json, 'Tie a Yellow Ribbon Round the Ole Oak Tree（幸せの黄色いリボン）']);
    settingSet('lyrics_data_ribbon_v3', '1');
}

// 「Ob-La-Di, Ob-La-Da」の歌詞（2026-11-27、先生から歌詞シートを受領。注釈はシロの下書き）
function lyricsData3SeedIfNeeded(): void {
    if (settingGet('lyrics_data_obla_v3') !== null) return;
    $json = <<<'JSON'
[{"segs":[{"t":"Desmond ","cw":1,"a":[1,1]},{"t":"has ","cw":1,"a":[1,1]},{"t":"a "},{"t":"barrow ","cw":1,"a":[1,1]},{"t":"in "},{"t":"the "},{"t":"marketplace","cw":1,"a":[1,1]}],"links":[[6,9],[10,13]]},{"segs":[{"t":"Molly ","cw":1,"a":[1,1]},{"t":"is "},{"t":"the "},{"t":"singer ","cw":1,"a":[1,1]},{"t":"in "},{"t":"a "},{"t":"band","cw":1,"a":[1,1]}],"links":[[18,24]]},{"segs":[{"t":"Desmond ","cw":1,"a":[1,1]},{"t":"says ","cw":1,"a":[1,2]},{"t":"to "},{"t":"Molly, ","cw":1,"a":[1,1]},{"t":"\"Girl, ","cw":1,"a":[2,1]},{"t":"I "},{"t":"like ","cw":1,"a":[1,1]},{"t":"your "},{"t":"face\"","cw":1,"a":[1,1]}],"links":[[6,9],[11,14],[27,31],[34,38]]},{"segs":[{"t":"And "},{"t":"Molly ","cw":1,"a":[1,1]},{"t":"says ","cw":1,"a":[1,2]},{"t":"this "},{"t":"as "},{"t":"she "},{"t":"takes ","cw":1,"a":[1,1]},{"t":"him "},{"t":"by "},{"t":"the "},{"t":"hand","cw":1,"a":[1,1]}],"links":[[2,5],[18,21]]},{"segs":[{"t":"Ob-la-di, "},{"t":"ob-la-da"}],"links":[]},{"segs":[{"t":"Life ","cw":1,"a":[1,1]},{"t":"goes ","cw":1,"a":[1,2]},{"t":"on, ","cw":1,"a":[0,1]},{"t":"brah"}],"links":[[8,11]]},{"segs":[{"t":"La-la, "},{"t":"how ","cw":1,"a":[1,2]},{"t":"the "},{"t":"life ","cw":1,"a":[1,1]},{"t":"goes ","cw":1,"a":[1,2]},{"t":"on","cw":1,"a":[0,1]}],"links":[[23,26]]},{"segs":[{"t":"Ob-la-di, "},{"t":"ob-la-da"}],"links":[]},{"segs":[{"t":"Life ","cw":1,"a":[1,1]},{"t":"goes ","cw":1,"a":[1,2]},{"t":"on, ","cw":1,"a":[0,1]},{"t":"brah"}],"links":[[8,11]]},{"segs":[{"t":"La-la, "},{"t":"how ","cw":1,"a":[1,2]},{"t":"the "},{"t":"life ","cw":1,"a":[1,1]},{"t":"goes ","cw":1,"a":[1,2]},{"t":"on","cw":1,"a":[0,1]}],"links":[[23,26]]},{"segs":[{"t":"Desmond ","cw":1,"a":[1,1]},{"t":"takes ","cw":1,"a":[1,1]},{"t":"a "},{"t":"trolley ","cw":1,"a":[2,1]},{"t":"to "},{"t":"the "},{"t":"jeweler's ","cw":1,"a":[1,2]},{"t":"store ","cw":1,"a":[2,1]},{"t":"(Choo-choo-choo)"}],"links":[[6,9],[12,15],[39,42]]},{"segs":[{"t":"Buys ","cw":1,"a":[1,2]},{"t":"a "},{"t":"twenty-karat ","cw":1,"a":[2,1]},{"t":"golden ","cw":1,"a":[1,1]},{"t":"ring ","cw":1,"a":[1,1]},{"t":"(Ring)","cw":1,"a":[2,1]}],"links":[[3,6],[18,21]]},{"segs":[{"t":"Takes ","cw":1,"a":[1,1]},{"t":"it "},{"t":"back ","cw":1,"a":[1,1]},{"t":"to "},{"t":"Molly ","cw":1,"a":[1,1]},{"t":"waiting ","cw":1,"a":[1,2]},{"t":"at "},{"t":"the "},{"t":"door","cw":1,"a":[1,2]}],"links":[[4,10],[12,15],[28,36]]},{"segs":[{"t":"And "},{"t":"as "},{"t":"he "},{"t":"gives ","cw":1,"a":[1,1]},{"t":"it "},{"t":"to "},{"t":"her, "},{"t":"she "},{"t":"begins ","cw":1,"a":[3,1]},{"t":"to "},{"t":"sing ","cw":1,"a":[1,1]},{"t":"(Sing)","cw":1,"a":[2,1]}],"links":[[2,5],[14,20],[36,39]]},{"segs":[{"t":"★ Chorus（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"In "},{"t":"a "},{"t":"couple ","cw":1,"a":[1,2]},{"t":"of "},{"t":"years, ","cw":1,"a":[1,2]},{"t":"they "},{"t":"have "},{"t":"built ","cw":1,"a":[1,2]},{"t":"a "},{"t":"home, ","cw":1,"a":[1,1]},{"t":"sweet ","cw":1,"a":[2,2]},{"t":"home","cw":1,"a":[1,1]}],"links":[[1,4],[9,13],[36,39],[50,53]]},{"segs":[{"t":"With "},{"t":"a "},{"t":"couple ","cw":1,"a":[1,2]},{"t":"of "},{"t":"kids ","cw":1,"a":[1,1]},{"t":"running ","cw":1,"a":[1,1]},{"t":"in "},{"t":"the "},{"t":"yard","cw":1,"a":[1,1]}],"links":[[2,6],[11,15],[27,31]]},{"segs":[{"t":"Of "},{"t":"Desmond ","cw":1,"a":[1,1]},{"t":"and "},{"t":"Molly ","cw":1,"a":[1,1]},{"t":"Jones","cw":1,"a":[1,1]}],"links":[[9,12],[13,16]]},{"segs":[{"t":"(Ha, "},{"t":"ha, "},{"t":"ha, "},{"t":"ha, "},{"t":"ha, "},{"t":"ha)"}],"links":[]},{"segs":[{"t":"Happy ","cw":1,"a":[1,1]},{"t":"ever ","cw":1,"a":[0,1]},{"t":"after ","cw":1,"a":[0,1]},{"t":"in "},{"t":"the "},{"t":"marketplace","cw":1,"a":[1,1]}],"links":[[9,12],[15,18]]},{"segs":[{"t":"Desmond ","cw":1,"a":[1,1]},{"t":"lets ","cw":1,"a":[1,1]},{"t":"the "},{"t":"children ","cw":1,"a":[2,1]},{"t":"lend ","cw":1,"a":[1,1]},{"t":"a "},{"t":"hand ","cw":1,"a":[1,1]},{"t":"(Arm, ","cw":1,"a":[1,1]},{"t":"leg)","cw":1,"a":[1,1]}],"links":[[6,9],[29,32],[36,40]]},{"segs":[{"t":"Molly ","cw":1,"a":[1,1]},{"t":"stays ","cw":1,"a":[2,2]},{"t":"at "},{"t":"home ","cw":1,"a":[1,1]},{"t":"and "},{"t":"does ","cw":1,"a":[1,1]},{"t":"her "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"face","cw":1,"a":[1,1]}],"links":[[10,16],[17,21],[22,25]]},{"segs":[{"t":"And "},{"t":"in "},{"t":"the "},{"t":"evening, ","cw":1,"a":[0,1]},{"t":"she "},{"t":"still ","cw":1,"a":[2,1]},{"t":"sings ","cw":1,"a":[1,1]},{"t":"it "},{"t":"with "},{"t":"the "},{"t":"band","cw":1,"a":[1,1]}],"links":[[2,5],[34,40],[41,46]]},{"segs":[{"t":"★ Chorus（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"★ Bridge（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"Happy ","cw":1,"a":[1,1]},{"t":"ever ","cw":1,"a":[0,1]},{"t":"after ","cw":1,"a":[0,1]},{"t":"in "},{"t":"the "},{"t":"marketplace","cw":1,"a":[1,1]}],"links":[[9,12],[15,18]]},{"segs":[{"t":"Molly ","cw":1,"a":[1,1]},{"t":"lets ","cw":1,"a":[1,1]},{"t":"the "},{"t":"children ","cw":1,"a":[2,1]},{"t":"lend ","cw":1,"a":[1,1]},{"t":"a "},{"t":"hand","cw":1,"a":[1,1]}],"links":[[27,30]]},{"segs":[{"t":"Desmond ","cw":1,"a":[1,1]},{"t":"stays ","cw":1,"a":[2,2]},{"t":"at "},{"t":"home ","cw":1,"a":[1,1]},{"t":"and "},{"t":"does ","cw":1,"a":[1,1]},{"t":"his "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"face","cw":1,"a":[1,1]}],"links":[[6,9],[12,18],[19,23],[24,27],[33,36]]},{"segs":[{"t":"And "},{"t":"in "},{"t":"the "},{"t":"evening, ","cw":1,"a":[0,1]},{"t":"she's "},{"t":"a "},{"t":"singer ","cw":1,"a":[1,1]},{"t":"with "},{"t":"the "},{"t":"band","cw":1,"a":[1,1]}],"links":[[2,5],[24,27],[37,42]]},{"segs":[{"t":"★ Chorus（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"And "},{"t":"if "},{"t":"you "},{"t":"want ","cw":1,"a":[1,1]},{"t":"some ","cw":1,"a":[1,1]},{"t":"fun ","cw":1,"a":[1,1]},{"t":"Take ","cw":1,"a":[1,1]},{"t":"Ob-la-di, "},{"t":"Blah-da"}],"links":[[2,5],[14,17],[27,31]]}]
JSON;
    $st = db()->prepare("UPDATE lyrics_songs SET data = ? WHERE title = ?");
    $st->execute([$json, 'Ob-La-Di, Ob-La-Da']);
    settingSet('lyrics_data_obla_v3', '1');
}

// 「Top of the World」の歌詞（2026-11-27、先生から歌詞シートを受領。注釈はシロの下書き）
function lyricsData4SeedIfNeeded(): void {
    if (settingGet('lyrics_data_top_v3') !== null) return;
    $json = <<<'JSON'
[{"segs":[{"t":"Such "},{"t":"a "},{"t":"feeling's ","cw":1,"a":[1,2]},{"t":"coming ","cw":1,"a":[1,1]},{"t":"over "},{"t":"me"}],"links":[[2,6],[15,18],[21,25]]},{"segs":[{"t":"There "},{"t":"is "},{"t":"wonder ","cw":1,"a":[1,1]},{"t":"in "},{"t":"most ","cw":1,"a":[1,1]},{"t":"everything ","cw":1,"a":[0,1]},{"t":"I "},{"t":"see","cw":1,"a":[1,2]}],"links":[[3,7],[14,17],[22,25],[32,36]]},{"segs":[{"t":"Not "},{"t":"a "},{"t":"cloud ","cw":1,"a":[2,2]},{"t":"in "},{"t":"the "},{"t":"sky, ","cw":1,"a":[2,1]},{"t":"got ","cw":1,"a":[1,1]},{"t":"the "},{"t":"sun ","cw":1,"a":[1,1]},{"t":"in "},{"t":"my "},{"t":"eyes","cw":1,"a":[0,1]}],"links":[[2,5],[10,13],[26,30],[34,37]]},{"segs":[{"t":"And "},{"t":"I "},{"t":"won't "},{"t":"be "},{"t":"surprised ","cw":1,"a":[5,1]},{"t":"if "},{"t":"it's "},{"t":"a "},{"t":"dream","cw":1,"a":[2,2]}],"links":[[2,5],[10,13],[23,29],[31,34]]},{"segs":[{"t":"Everything ","cw":1,"a":[0,1]},{"t":"I "},{"t":"want ","cw":1,"a":[1,1]},{"t":"the "},{"t":"world ","cw":1,"a":[1,1]},{"t":"to "},{"t":"be"}],"links":[[8,12],[16,20],[26,29]]},{"segs":[{"t":"Is "},{"t":"now ","cw":1,"a":[1,2]},{"t":"coming ","cw":1,"a":[1,1]},{"t":"true ","cw":1,"a":[2,2]},{"t":"especially ","cw":1,"a":[3,1]},{"t":"for "},{"t":"me"}],"links":[]},{"segs":[{"t":"And "},{"t":"the "},{"t":"reason ","cw":1,"a":[1,2]},{"t":"is "},{"t":"clear, ","cw":1,"a":[2,2]},{"t":"it's "},{"t":"because "},{"t":"you "},{"t":"are "},{"t":"here","cw":1,"a":[1,1]}],"links":[[2,6],[13,19],[22,26],[28,31]]},{"segs":[{"t":"You're "},{"t":"the "},{"t":"nearest ","cw":1,"a":[1,2]},{"t":"thing ","cw":1,"a":[2,1]},{"t":"to "},{"t":"heaven ","cw":1,"a":[1,2]},{"t":"that "},{"t":"I've "},{"t":"seen","cw":1,"a":[1,2]}],"links":[[17,21],[38,41]]},{"segs":[{"t":"I'm "},{"t":"on "},{"t":"the "},{"t":"top ","cw":1,"a":[1,1]},{"t":"of "},{"t":"the "},{"t":"world, ","cw":1,"a":[1,1]},{"t":"looking ","cw":1,"a":[1,2]},{"t":"down ","cw":1,"a":[1,1]},{"t":"on "},{"t":"creation","cw":1,"a":[3,1]}],"links":[[2,5],[13,16],[26,30],[40,43]]},{"segs":[{"t":"And "},{"t":"the "},{"t":"only ","cw":1,"a":[0,1]},{"t":"explanation ","cw":1,"a":[6,1]},{"t":"I "},{"t":"can "},{"t":"find","cw":1,"a":[1,1]}],"links":[[2,6],[23,26]]},{"segs":[{"t":"Is "},{"t":"the "},{"t":"love ","cw":1,"a":[1,1]},{"t":"that "},{"t":"I've "},{"t":"found ","cw":1,"a":[1,2]},{"t":"ever ","cw":1,"a":[0,1]},{"t":"since "},{"t":"you've "},{"t":"been "},{"t":"around","cw":1,"a":[2,2]}],"links":[[15,18],[19,23],[26,29],[49,52]]},{"segs":[{"t":"Your "},{"t":"love's ","cw":1,"a":[1,1]},{"t":"put ","cw":1,"a":[1,1]},{"t":"me "},{"t":"at "},{"t":"the "},{"t":"top ","cw":1,"a":[1,1]},{"t":"of "},{"t":"the "},{"t":"world","cw":1,"a":[1,1]}],"links":[[10,13],[14,17],[20,24],[28,31]]},{"segs":[{"t":"Something ","cw":1,"a":[1,1]},{"t":"in "},{"t":"the "},{"t":"wind ","cw":1,"a":[1,1]},{"t":"has "},{"t":"learned ","cw":1,"a":[1,2]},{"t":"my "},{"t":"name","cw":1,"a":[1,1]}],"links":[[7,11],[20,23],[32,35]]},{"segs":[{"t":"And "},{"t":"it's "},{"t":"tellin' ","cw":1,"a":[1,1]},{"t":"me "},{"t":"that "},{"t":"things ","cw":1,"a":[2,1]},{"t":"are "},{"t":"not "},{"t":"the "},{"t":"same","cw":1,"a":[1,1]}],"links":[[2,5],[7,10],[23,27],[30,33],[38,42]]},{"segs":[{"t":"In "},{"t":"the "},{"t":"leaves ","cw":1,"a":[1,2]},{"t":"on "},{"t":"the "},{"t":"trees ","cw":1,"a":[2,2]},{"t":"and "},{"t":"the "},{"t":"touch ","cw":1,"a":[1,2]},{"t":"of "},{"t":"the "},{"t":"breeze","cw":1,"a":[2,2]}],"links":[[12,15],[25,28],[29,33],[38,42]]},{"segs":[{"t":"There's "},{"t":"a "},{"t":"pleasing ","cw":1,"a":[2,2]},{"t":"sense ","cw":1,"a":[1,1]},{"t":"of "},{"t":"happiness ","cw":1,"a":[1,1]},{"t":"for "},{"t":"me"}],"links":[[6,9],[22,26]]},{"segs":[{"t":"There "},{"t":"is "},{"t":"only ","cw":1,"a":[0,1]},{"t":"one ","cw":1,"a":[0,1]},{"t":"wish ","cw":1,"a":[1,1]},{"t":"on "},{"t":"my "},{"t":"mind","cw":1,"a":[1,1]}],"links":[[3,10],[20,24]]},{"segs":[{"t":"When "},{"t":"this "},{"t":"day ","cw":1,"a":[1,2]},{"t":"is "},{"t":"through, ","cw":1,"a":[3,2]},{"t":"I "},{"t":"hope ","cw":1,"a":[1,1]},{"t":"that "},{"t":"I "},{"t":"will "},{"t":"find","cw":1,"a":[1,1]}],"links":[[8,11],[30,35],[36,39]]},{"segs":[{"t":"That "},{"t":"tomorrow ","cw":1,"a":[3,1]},{"t":"will "},{"t":"be "},{"t":"just ","cw":1,"a":[1,1]},{"t":"the "},{"t":"same ","cw":1,"a":[1,1]},{"t":"for "},{"t":"you "},{"t":"and "},{"t":"me"}],"links":[[3,6],[25,29],[46,49]]},{"segs":[{"t":"All ","cw":1,"a":[0,1]},{"t":"I "},{"t":"need ","cw":1,"a":[1,2]},{"t":"will "},{"t":"be "},{"t":"mine ","cw":1,"a":[1,1]},{"t":"if "},{"t":"you "},{"t":"are "},{"t":"here","cw":1,"a":[1,1]}],"links":[[1,5],[9,12],[21,25]]},{"segs":[{"t":"★ Chorus（繰り返し ×2）","mk":1}],"links":[]}]
JSON;
    $st = db()->prepare("UPDATE lyrics_songs SET data = ? WHERE title = ?");
    $st->execute([$json, 'Top of the World']);
    settingSet('lyrics_data_top_v3', '1');
}

// 「Can't Take My Eyes Off You」の歌詞（2026-11-27、先生から歌詞シートを受領。注釈はシロの下書き）
function lyricsData5SeedIfNeeded(): void {
    if (settingGet('lyrics_data_eyes_v3') !== null) return;
    $json = <<<'JSON'
[{"segs":[{"t":"You're "},{"t":"just ","cw":1,"a":[1,1]},{"t":"too ","cw":1,"a":[1,2]},{"t":"good ","cw":1,"a":[1,2]},{"t":"to "},{"t":"be "},{"t":"true","cw":1,"a":[2,2]}],"links":[[10,13],[19,22]]},{"segs":[{"t":"Can't "},{"t":"take ","cw":1,"a":[1,1]},{"t":"my "},{"t":"eyes ","cw":1,"a":[0,1]},{"t":"off ","cw":1,"a":[0,1]},{"t":"of "},{"t":"you"}],"links":[[4,7],[8,12],[17,24]]},{"segs":[{"t":"You'd "},{"t":"be "},{"t":"like "},{"t":"heaven ","cw":1,"a":[1,2]},{"t":"to "},{"t":"touch","cw":1,"a":[1,2]}],"links":[[4,7],[11,15]]},{"segs":[{"t":"Oh, "},{"t":"I "},{"t":"want ","cw":1,"a":[1,1]},{"t":"to "},{"t":"hold ","cw":1,"a":[1,1]},{"t":"you "},{"t":"so ","cw":1,"a":[1,1]},{"t":"much","cw":1,"a":[1,1]}],"links":[[9,12],[17,20]]},{"segs":[{"t":"At "},{"t":"long ","cw":1,"a":[1,1]},{"t":"last ","cw":1,"a":[1,1]},{"t":"love ","cw":1,"a":[1,1]},{"t":"has "},{"t":"arrived","cw":1,"a":[3,1]}],"links":[[1,4],[11,14],[20,23]]},{"segs":[{"t":"And "},{"t":"I "},{"t":"thank ","cw":1,"a":[2,1]},{"t":"God ","cw":1,"a":[1,1]},{"t":"I'm "},{"t":"alive","cw":1,"a":[2,1]}],"links":[[2,5],[10,13],[14,17],[18,21]]},{"segs":[{"t":"You're "},{"t":"just ","cw":1,"a":[1,1]},{"t":"too ","cw":1,"a":[1,2]},{"t":"good ","cw":1,"a":[1,2]},{"t":"to "},{"t":"be "},{"t":"true","cw":1,"a":[2,2]}],"links":[[10,13],[19,22]]},{"segs":[{"t":"I "},{"t":"can't "},{"t":"take ","cw":1,"a":[1,1]},{"t":"my "},{"t":"eyes ","cw":1,"a":[0,1]},{"t":"off ","cw":1,"a":[0,1]},{"t":"of "},{"t":"you"}],"links":[[6,9],[10,14],[19,26]]},{"segs":[{"t":"Pardon ","cw":1,"a":[1,1]},{"t":"the "},{"t":"way ","cw":1,"a":[1,2]},{"t":"that "},{"t":"I "},{"t":"stare","cw":1,"a":[2,1]}],"links":[[18,21]]},{"segs":[{"t":"There's "},{"t":"nothin' ","cw":1,"a":[1,1]},{"t":"else ","cw":1,"a":[0,1]},{"t":"to "},{"t":"compare","cw":1,"a":[4,1]}],"links":[[13,17],[18,22]]},{"segs":[{"t":"The "},{"t":"thought ","cw":1,"a":[2,2]},{"t":"of "},{"t":"you "},{"t":"leaves ","cw":1,"a":[1,2]},{"t":"me "},{"t":"weak","cw":1,"a":[1,2]}],"links":[[10,13]]},{"segs":[{"t":"There're "},{"t":"no ","cw":1,"a":[1,1]},{"t":"words ","cw":1,"a":[1,1]},{"t":"left ","cw":1,"a":[1,1]},{"t":"to "},{"t":"speak","cw":1,"a":[2,2]}],"links":[[21,24]]},{"segs":[{"t":"But "},{"t":"if "},{"t":"you "},{"t":"feel ","cw":1,"a":[1,2]},{"t":"like "},{"t":"I "},{"t":"feel","cw":1,"a":[1,2]}],"links":[[2,5],[14,17],[18,22]]},{"segs":[{"t":"Oh, "},{"t":"then ","cw":1,"a":[2,1]},{"t":"let ","cw":1,"a":[1,1]},{"t":"me "},{"t":"know ","cw":1,"a":[2,2]},{"t":"that "},{"t":"it's "},{"t":"real","cw":1,"a":[1,2]}],"links":[[11,14],[24,27]]},{"segs":[{"t":"You're "},{"t":"just ","cw":1,"a":[1,1]},{"t":"too ","cw":1,"a":[1,2]},{"t":"good ","cw":1,"a":[1,2]},{"t":"to "},{"t":"be "},{"t":"true","cw":1,"a":[2,2]}],"links":[[10,13],[19,22]]},{"segs":[{"t":"Can't "},{"t":"take ","cw":1,"a":[1,1]},{"t":"my "},{"t":"eyes ","cw":1,"a":[0,1]},{"t":"off ","cw":1,"a":[0,1]},{"t":"of "},{"t":"you"}],"links":[[4,7],[8,12],[17,24]]},{"segs":[{"t":"I "},{"t":"love ","cw":1,"a":[1,1]},{"t":"you, "},{"t":"baby ","cw":1,"a":[1,1]},{"t":"and "},{"t":"if "},{"t":"it's "},{"t":"quite ","cw":1,"a":[2,1]},{"t":"alright","cw":1,"a":[3,1]}],"links":[[19,25],[27,31],[32,36]]},{"segs":[{"t":"I "},{"t":"need ","cw":1,"a":[1,2]},{"t":"you, "},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"to "},{"t":"warm ","cw":1,"a":[1,1]},{"t":"a "},{"t":"lonely ","cw":1,"a":[1,1]},{"t":"night","cw":1,"a":[1,1]}],"links":[[5,8],[24,27]]},{"segs":[{"t":"I "},{"t":"love ","cw":1,"a":[1,1]},{"t":"you, "},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"trust ","cw":1,"a":[2,1]},{"t":"in "},{"t":"me "},{"t":"when "},{"t":"I "},{"t":"say","cw":1,"a":[1,2]}],"links":[[22,25],[33,36]]},{"segs":[{"t":"Oh, "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"don't "},{"t":"bring ","cw":1,"a":[2,1]},{"t":"me "},{"t":"down, ","cw":1,"a":[1,1]},{"t":"I "},{"t":"pray","cw":1,"a":[2,2]}],"links":[[21,24],[35,39]]},{"segs":[{"t":"Oh, "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"now ","cw":1,"a":[1,2]},{"t":"that "},{"t":"I "},{"t":"found ","cw":1,"a":[1,2]},{"t":"you, "},{"t":"stay","cw":1,"a":[2,2]}],"links":[[24,27],[32,35]]},{"segs":[{"t":"And "},{"t":"let ","cw":1,"a":[1,1]},{"t":"me "},{"t":"love ","cw":1,"a":[1,1]},{"t":"you, "},{"t":"baby","cw":1,"a":[1,1]}],"links":[[2,5],[6,9]]},{"segs":[{"t":"Let ","cw":1,"a":[1,1]},{"t":"me "},{"t":"love ","cw":1,"a":[1,1]},{"t":"you"}],"links":[[2,5]]},{"segs":[{"t":"★ Verse 1（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"★ Chorus（繰り返し）","mk":1}],"links":[]},{"segs":[{"t":"I "},{"t":"love ","cw":1,"a":[1,1]},{"t":"you, "},{"t":"baby ","cw":1,"a":[1,1]},{"t":"and "},{"t":"if "},{"t":"it's "},{"t":"quite ","cw":1,"a":[2,1]},{"t":"alright","cw":1,"a":[3,1]}],"links":[[19,25],[27,31],[32,36]]},{"segs":[{"t":"I "},{"t":"need ","cw":1,"a":[1,2]},{"t":"you, "},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"to "},{"t":"warm ","cw":1,"a":[1,1]},{"t":"a "},{"t":"lonely ","cw":1,"a":[1,1]},{"t":"night","cw":1,"a":[1,1]}],"links":[[5,8],[24,27]]},{"segs":[{"t":"I "},{"t":"love ","cw":1,"a":[1,1]},{"t":"you, "},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"trust ","cw":1,"a":[2,1]},{"t":"in "},{"t":"me "},{"t":"when "},{"t":"I "},{"t":"say","cw":1,"a":[1,2]}],"links":[[22,25],[33,36]]},{"segs":[{"t":"Oh, "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"don't "},{"t":"bring ","cw":1,"a":[2,1]},{"t":"me "},{"t":"down, ","cw":1,"a":[1,1]},{"t":"I "},{"t":"pray","cw":1,"a":[2,2]}],"links":[[21,24],[35,39]]},{"segs":[{"t":"Oh, "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"now ","cw":1,"a":[1,2]},{"t":"that "},{"t":"I "},{"t":"found ","cw":1,"a":[1,2]},{"t":"you, "},{"t":"stay","cw":1,"a":[2,2]}],"links":[[24,27],[32,35]]},{"segs":[{"t":"Oh, "},{"t":"pretty ","cw":1,"a":[2,1]},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"trust ","cw":1,"a":[2,1]},{"t":"in "},{"t":"me "},{"t":"when "},{"t":"I "},{"t":"say……","cw":1,"a":[1,2]}],"links":[[21,24],[32,35]]}]
JSON;
    $st = db()->prepare("UPDATE lyrics_songs SET data = ? WHERE title = ?");
    $st->execute([$json, 'Can\'t Take My Eyes Off You（君の瞳に恋してる）']);
    settingSet('lyrics_data_eyes_v3', '1');
}

// 「Daydream Believer」の歌詞（2026-11-27、先生から歌詞シートを受領。注釈はシロの下書き）
function lyricsData6SeedIfNeeded(): void {
    if (settingGet('lyrics_data_daydream_v3') !== null) return;
    $json = <<<'JSON'
[{"segs":[{"t":"Oh, "},{"t":"I "},{"t":"could "},{"t":"hide ","cw":1,"a":[1,1]},{"t":"'neath "},{"t":"the "},{"t":"wings","cw":1,"a":[1,1]}],"links":[[10,13],[14,19],[21,26]]},{"segs":[{"t":"Of "},{"t":"the "},{"t":"bluebird ","cw":1,"a":[2,2]},{"t":"as "},{"t":"she "},{"t":"sings","cw":1,"a":[1,1]}],"links":[[14,17]]},{"segs":[{"t":"The "},{"t":"six ","cw":1,"a":[1,1]},{"t":"o'clock ","cw":1,"a":[4,1]},{"t":"alarm ","cw":1,"a":[2,1]},{"t":"would "},{"t":"never ","cw":1,"a":[1,1]},{"t":"ring","cw":1,"a":[1,1]}],"links":[[6,9],[14,17],[26,29],[32,35]]},{"segs":[{"t":"But "},{"t":"six ","cw":1,"a":[1,1]},{"t":"rings ","cw":1,"a":[1,1]},{"t":"and "},{"t":"I "},{"t":"rise","cw":1,"a":[1,1]}],"links":[[2,5],[12,15],[16,19]]},{"segs":[{"t":"Wipe ","cw":1,"a":[1,1]},{"t":"the "},{"t":"sleep ","cw":1,"a":[2,2]},{"t":"out ","cw":1,"a":[0,2]},{"t":"of "},{"t":"my "},{"t":"eyes","cw":1,"a":[0,1]}],"links":[[2,7],[13,20]]},{"segs":[{"t":"My "},{"t":"shavin' ","cw":1,"a":[2,1]},{"t":"razor's ","cw":1,"a":[1,1]},{"t":"cold ","cw":1,"a":[1,1]},{"t":"and "},{"t":"it "},{"t":"stings","cw":1,"a":[2,1]}],"links":[[17,20],[22,25],[26,32]]},{"segs":[{"t":"Cheer ","cw":1,"a":[2,2]},{"t":"up, ","cw":1,"a":[0,1]},{"t":"sleepy ","cw":1,"a":[2,2]},{"t":"Jean","cw":1,"a":[1,2]}],"links":[[4,11]]},{"segs":[{"t":"Oh, "},{"t":"what ","cw":1,"a":[2,1]},{"t":"can "},{"t":"it "},{"t":"mean","cw":1,"a":[1,2]}],"links":[[7,10],[11,17]]},{"segs":[{"t":"To "},{"t":"a "},{"t":"daydream ","cw":1,"a":[1,2]},{"t":"believer","cw":1,"a":[3,2]}],"links":[]},{"segs":[{"t":"And "},{"t":"a "},{"t":"homecoming ","cw":1,"a":[1,1]},{"t":"queen?","cw":1,"a":[2,2]}],"links":[[2,5]]},{"segs":[{"t":"You "},{"t":"once ","cw":1,"a":[0,1]},{"t":"thought ","cw":1,"a":[2,2]},{"t":"of "},{"t":"me"}],"links":[[15,18]]},{"segs":[{"t":"As "},{"t":"a "},{"t":"white ","cw":1,"a":[2,1]},{"t":"knight ","cw":1,"a":[2,1]},{"t":"on "},{"t":"his "},{"t":"steed","cw":1,"a":[2,2]}],"links":[[1,4],[8,13],[16,19],[23,26]]},{"segs":[{"t":"Now ","cw":1,"a":[1,2]},{"t":"you "},{"t":"know ","cw":1,"a":[2,2]},{"t":"how ","cw":1,"a":[1,2]},{"t":"happy ","cw":1,"a":[1,1]},{"t":"I "},{"t":"can "},{"t":"be"}],"links":[]},{"segs":[{"t":"Oh, "},{"t":"and "},{"t":"our "},{"t":"good ","cw":1,"a":[1,2]},{"t":"time ","cw":1,"a":[1,1]},{"t":"starts ","cw":1,"a":[2,1]},{"t":"and "},{"t":"ends","cw":1,"a":[0,1]}],"links":[[6,10],[15,18],[27,30],[31,34]]},{"segs":[{"t":"Without "},{"t":"dollar ","cw":1,"a":[1,1]},{"t":"one ","cw":1,"a":[0,1]},{"t":"to "},{"t":"spend","cw":1,"a":[2,1]}],"links":[[6,9]]},{"segs":[{"t":"But "},{"t":"how ","cw":1,"a":[1,2]},{"t":"much, ","cw":1,"a":[1,1]},{"t":"baby, ","cw":1,"a":[1,1]},{"t":"do "},{"t":"we "},{"t":"really ","cw":1,"a":[1,2]},{"t":"need?","cw":1,"a":[1,2]}],"links":[[2,5]]},{"segs":[{"t":"★ Chorus（繰り返し ×2）","mk":1}],"links":[]},{"segs":[{"t":"★ Chorus（繰り返し ×2）","mk":1}],"links":[]},{"segs":[{"t":"Cheer ","cw":1,"a":[2,2]},{"t":"up, ","cw":1,"a":[0,1]},{"t":"sleepy ","cw":1,"a":[2,2]},{"t":"Jean","cw":1,"a":[1,2]}],"links":[[4,11]]},{"segs":[{"t":"Oh, "},{"t":"what ","cw":1,"a":[2,1]},{"t":"can "},{"t":"it "},{"t":"mean","cw":1,"a":[1,2]}],"links":[[7,10],[11,17]]}]
JSON;
    $st = db()->prepare("UPDATE lyrics_songs SET data = ? WHERE title = ?");
    $st->execute([$json, 'Daydream Believer']);
    settingSet('lyrics_data_daydream_v3', '1');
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
