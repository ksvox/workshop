<?php
// 管理画面（管理者のみ）― ゲストパスの発行・削除
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
if ($me['kind'] !== 'admin') {
    header('Location: index.php');
    exit;
}
$pdo = db();
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    if (isset($_POST['issue'])) {
        $label = trim((string)($_POST['label'] ?? ''));
        $pw = (string)($_POST['guest_password'] ?? '');
        $expires = (string)($_POST['expires_on'] ?? '');
        $guests = guestPassRows();
        if (count($guests) >= 2) {
            $error = 'ゲストパスは2つまでです。先に古いパスを削除してください。';
        } elseif (mb_strlen($pw) < 4) {
            $error = 'ゲストパスは4文字以上にしてください。';
        } elseif ($expires === '' || $expires < date('Y-m-d')) {
            $error = '終了日は今日以降の日付にしてください。';
        } else {
            $st = $pdo->prepare("INSERT INTO passes (kind, pass_hash, label, expires_on) VALUES ('guest', ?, ?, ?)");
            $st->execute([password_hash($pw, PASSWORD_DEFAULT), $label, $expires]);
            $msg = 'ゲストパスを発行しました。';
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int)($_POST['delete'] ?? 0);
        $st = $pdo->prepare("DELETE FROM login_tokens WHERE pass_id = ?");
        $st->execute([$id]);
        $st = $pdo->prepare("DELETE FROM passes WHERE id = ? AND kind = 'guest'");
        $st->execute([$id]);
        $msg = 'ゲストパスを削除しました。そのパスではもう開けません。';
    }
}
$guests = guestPassRows();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>管理画面｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="plain">
  <div class="plainWrap">
    <p class="back"><a href="index.php">← トップ（メニュー）へ</a></p>
    <h1>管理画面</h1>

    <?php if ($msg): ?><p class="okMsg"><?= h($msg) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="errMsg"><?= h($error) ?></p><?php endif; ?>

    <h2>ゲストパス（講座参加者用）</h2>
    <?php if (count($guests) === 0): ?>
      <p>発行中のゲストパスはありません。</p>
    <?php else: ?>
      <table class="passTable">
        <tr><th>メモ</th><th>終了日</th><th>状態</th><th></th></tr>
        <?php foreach ($guests as $g): ?>
          <tr>
            <td><?= h($g['label'] !== '' ? $g['label'] : '（メモなし）') ?></td>
            <td><?= h($g['expires_on'] ?? '') ?></td>
            <td><?= passIsValid($g) ? '有効' : '期限切れ' ?></td>
            <td>
              <form method="post" onsubmit="return confirm('このゲストパスを削除しますか？');">
                <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                <button type="submit" name="delete" value="<?= (int)$g['id'] ?>" class="smallBtn danger">削除</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <h2>新しいゲストパスを発行</h2>
    <form method="post" class="adminForm">
      <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
      <label>メモ（例：春の講座）</label>
      <input type="text" name="label" maxlength="100">
      <label>ゲストパス（4文字以上）</label>
      <input type="text" name="guest_password" autocomplete="off" required>
      <label>終了日（この日まで開けます）</label>
      <input type="date" name="expires_on" required>
      <button type="submit" name="issue" value="1">発行する</button>
    </form>
    <p class="note">ゲストパスは同時に2つまで発行できます。パスを削除すると、そのパスで開いていた端末も含めて、すぐ開けなくなります。</p>
  </div>
</body>
</html>
