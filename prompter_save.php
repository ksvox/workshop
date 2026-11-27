<?php
// プロンプターの曲の保存・削除・BPM保存（管理者のみ）
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
if ($me['kind'] !== 'admin') {
    http_response_code(403);
    exit('管理者だけが操作できます。');
}
$pdo = db();

// JSON（編集画面の保存・再生画面のBPM保存）とフォーム（削除）の両方を受ける
$json = null;
$ct = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($ct, 'application/json') !== false) {
    $json = json_decode((string)file_get_contents('php://input'), true) ?: [];
    startSession();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($json['csrf'] ?? ''))) {
        http_response_code(400);
        exit('不正な送信です。');
    }
    $action = (string)($json['action'] ?? '');
} else {
    csrfCheck();
    $action = (string)($_POST['action'] ?? '');
}

header('Content-Type: application/json; charset=UTF-8');

if ($action === 'save') {
    $id = (int)($json['id'] ?? 0);
    $title = trim((string)($json['title'] ?? ''));
    $bpm = max(40, min(200, (int)($json['bpm'] ?? 84)));
    $blocks = $json['blocks'] ?? [];
    // 形の軽いチェック（壊れたデータを入れない）
    $clean = [];
    foreach ((array)$blocks as $b) {
        $type = (string)($b['type'] ?? '');
        if ($type === 'lyrics') {
            $lines = [];
            foreach ((array)($b['lines'] ?? []) as $ln) {
                $lines[] = [
                    'text' => (string)($ln['text'] ?? ''),
                    'bars' => max(1, min(4, (int)($ln['bars'] ?? 2))),
                ];
            }
            $clean[] = ['type' => 'lyrics', 'lines' => $lines];
        } elseif ($type === 'intro' || $type === 'interlude') {
            $clean[] = ['type' => $type, 'bars' => max(1, min(4, (int)($b['bars'] ?? 4)))];
        }
    }
    $data = json_encode($clean, JSON_UNESCAPED_UNICODE);
    if ($id > 0) {
        $st = $pdo->prepare("UPDATE prompter_songs SET title = ?, bpm = ?, data = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $st->execute([$title, $bpm, $data, $id]);
    } else {
        $st = $pdo->prepare("INSERT INTO prompter_songs (title, bpm, data) VALUES (?, ?, ?)");
        $st->execute([$title, $bpm, $data]);
        $id = (int)$pdo->lastInsertId();
    }
    echo json_encode(['ok' => true, 'id' => $id]);
    exit;
}

if ($action === 'bpm') {
    $id = (int)($json['id'] ?? 0);
    $bpm = max(40, min(200, (int)($json['bpm'] ?? 84)));
    $st = $pdo->prepare("UPDATE prompter_songs SET bpm = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $st->execute([$bpm, $id]);
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? ($json['id'] ?? 0));
    $st = $pdo->prepare("DELETE FROM prompter_songs WHERE id = ?");
    $st->execute([$id]);
    if ($json === null) {
        header('Location: prompter.php');
        exit;
    }
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false]);
