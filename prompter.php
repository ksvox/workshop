<?php
// プロンプター ― 曲目選択（一覧）
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
prompterSeedIfNeeded();
$isAdmin = $me['kind'] === 'admin';
$songs = prompterSongs();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>プロンプター｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="plain">
  <div class="plainWrap">
    <p class="back"><a href="index.php">← トップ（メニュー）へ</a></p>
    <h1>プロンプター ― 曲目選択</h1>

    <?php if (count($songs) === 0): ?>
      <p>登録されている曲はまだありません。</p>
    <?php else: ?>
      <div class="songList">
        <?php foreach ($songs as $s): ?>
          <div class="songRow">
            <a class="songMain" href="prompter_play.php?id=<?= (int)$s['id'] ?>">
              <span class="songTitle"><?= h($s['title'] !== '' ? $s['title'] : '（無題）') ?></span>
              <span class="songGo">プロンプターで開く ▶</span>
            </a>
            <?php if ($isAdmin): ?>
              <a class="smallBtn linkBtn" href="prompter_edit.php?id=<?= (int)$s['id'] ?>">編集</a>
              <form method="post" action="prompter_save.php" onsubmit="return confirm('この曲を削除しますか？');">
                <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                <button type="submit" class="smallBtn danger">削除</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
      <p style="margin-top:26px;"><a class="smallBtn linkBtn big" href="prompter_edit.php">＋ 新規登録</a></p>
    <?php endif; ?>
    <p class="note">曲名を選ぶとプロンプターが開きます。</p>
  </div>
</body>
</html>
