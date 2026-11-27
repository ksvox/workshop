<?php
// 歌詞表示（メモ付き）― 曲目選択。課題曲が決まったらここに登録する（今は土台のみ）。
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
$songs = lyricsSongs();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>歌詞表示（メモ付き）｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="plain">
  <div class="plainWrap">
    <p class="back"><a href="index.php">← トップ（メニュー）へ</a></p>
    <h1>歌詞表示 ― メモ付き</h1>

    <?php if (count($songs) === 0): ?>
      <p>まだ曲が登録されていません。</p>
      <p class="note">課題曲が決まったら、ここに「内容語・アクセント・リンキング」のメモ付き歌詞が表示されます。</p>
    <?php else: ?>
      <div class="songList">
        <?php foreach ($songs as $s): ?>
          <div class="songRow">
            <a class="songMain" href="lyrics_view.php?id=<?= (int)$s['id'] ?>">
              <span class="songTitle"><?= h($s['title'] !== '' ? $s['title'] : '（無題）') ?></span>
              <span class="songGo">歌詞を表示 ▶</span>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
