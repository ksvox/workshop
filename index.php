<?php
// トップページ（黒板）― ログイン窓／ログイン後はメニュー
declare(strict_types=1);
require __DIR__ . '/lib.php';

$pdo = db();
$error = '';
$me = currentPass();

// 初期設定（管理者パスがまだ無い時だけ）
if (adminPassRow() === null) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup_password'])) {
        csrfCheck();
        $pw = (string)($_POST['setup_password'] ?? '');
        $pw2 = (string)($_POST['setup_password2'] ?? '');
        if (mb_strlen($pw) < 6) {
            $error = 'パスワードは6文字以上にしてください。';
        } elseif ($pw !== $pw2) {
            $error = '確認用のパスワードが一致しません。';
        } else {
            $st = $pdo->prepare("INSERT INTO passes (kind, pass_hash, label) VALUES ('admin', ?, '管理者')");
            $st->execute([password_hash($pw, PASSWORD_DEFAULT)]);
            $row = adminPassRow();
            doLogin($row);
            header('Location: index.php');
            exit;
        }
    }
    ?><!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="英語で歌おう">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="manifest.webmanifest">
<title>初期設定｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="board">
  <div class="boardInner">
    <h1 class="boardTitle">英語で歌おう！<br><span class="boardSub">練習アプリ</span></h1>
    <p class="chalkNote">はじめに、管理者（先生）のパスワードを決めてください。<br>この設定は最初の1回だけです。</p>
    <?php if ($error): ?><p class="chalkError"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="chalkForm">
      <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
      <label>管理者パスワード（6文字以上）</label>
      <input type="password" name="setup_password" autocomplete="new-password" required>
      <label>もう一度入力してください</label>
      <input type="password" name="setup_password2" autocomplete="new-password" required>
      <button type="submit">設定する</button>
    </form>
  </div>
<script>document.addEventListener('click',function(e){var a=e.target.closest('a');if(!a||!a.href||a.target)return;var u=new URL(a.href,location.href);if(u.origin!==location.origin)return;if(u.pathname===location.pathname&&u.hash)return;if(u.href===location.href)return;e.preventDefault();location.href=a.href;},true);</script>
</body>
</html><?php
    exit;
}

// ログイン処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    csrfCheck();
    $row = findPassByPassword((string)($_POST['password'] ?? ''));
    if ($row !== null) {
        loginFailClear();
        doLogin($row);
        header('Location: index.php');
        exit;
    }
    loginFailDelay();
    $error = 'パスワードが違うようです。';
    $me = null;
}
$me = $me ?? currentPass();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="英語で歌おう">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="manifest.webmanifest">
<title>英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
<style>
  .menuBtn.wide { grid-column:1 / -1; flex-direction:row; justify-content:center; padding:13px 4px; }
  .menuBtn.off { opacity:.35; filter:grayscale(1); pointer-events:none; }
  .boardCopy { margin-top:34px; font-size:13px; letter-spacing:.08em; }
  .boardCopy a { color:#cfc9ae; text-decoration:none; border-bottom:1px solid rgba(207,201,174,.45); padding-bottom:1px; }
</style>
</head>
<body class="board">
  <div class="boardInner">
    <div class="notes">♪ ♫ ♪</div>
    <h1 class="boardTitle">英語で歌おう！<br><span class="boardSub">練習アプリ</span></h1>

    <?php if ($me === null): ?>
      <p class="chalkNote">パスワードを入力してください。</p>
      <?php if ($error): ?><p class="chalkError"><?= h($error) ?></p><?php endif; ?>
      <form method="post" class="chalkForm">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="password" name="password" autocomplete="current-password" placeholder="パスワード" required>
        <button type="submit">入る</button>
      </form>
    <?php else: ?>
      <nav class="boardMenu">
        <a class="menuBtn" href="knowledge.php"><span class="mark">📕</span><span class="cap">英語の<small>基礎知識</small></span></a>
        <a class="menuBtn" href="practice.php?p=1"><span class="mark">🔤</span><span class="cap">音素練習<small>Practice 1</small></span></a>
        <a class="menuBtn" href="practice.php?p=2"><span class="mark">🔡</span><span class="cap">音素練習<small>Practice 2</small></span></a>
        <a class="menuBtn" href="song.php"><span class="mark">🎤</span><span class="cap">基礎練習<small>聖者の行進</small></span></a>
        <a class="menuBtn" href="lyrics.php"><span class="mark">📝</span><span class="cap">歌詞表示<small>メモ付き</small></span></a>
        <?php if ($me['kind'] === 'admin'): ?>
        <a class="menuBtn" href="prompter.php"><span class="mark">📺</span><span class="cap">プロンプター</span></a>
        <?php else: ?>
        <span class="menuBtn off" aria-disabled="true"><span class="mark">📺</span><span class="cap">プロンプター</span></span>
        <?php endif; ?>
        <a class="menuBtn wide" href="metronome.php"><span class="mark">⏱️</span><span class="cap">メトロノーム</span></a>
      </nav>
      <p class="boardFoot">
        <?php if ($me['kind'] === 'guest' && !empty($me['expires_on'])): ?>
          <span class="chalkNote"><?= h($me['expires_on']) ?> まで利用できます</span><br>
        <?php endif; ?>
        <a href="logout.php" class="logoutLink">ログアウト</a>
      </p>
    <?php endif; ?>
    <p class="boardCopy"><a href="https://www.ksvox.net/" target="_blank" rel="noopener">©K's VOX</a></p>
  </div>
  <?php if ($me !== null && $me['kind'] === 'admin'): ?>
    <span class="chalkStick"></span>
    <a href="admin.php" class="eraser" title="管理画面">
      <span class="eraserTop"></span><span class="eraserFelt">管理画面</span>
    </a>
  <?php endif; ?>
<script>document.addEventListener('click',function(e){var a=e.target.closest('a');if(!a||!a.href||a.target)return;var u=new URL(a.href,location.href);if(u.origin!==location.origin)return;if(u.pathname===location.pathname&&u.hash)return;if(u.href===location.href)return;e.preventDefault();location.href=a.href;},true);</script>
</body>
</html>
