<?php
// 歌詞表示（メモ付き）― 全面表示。内容語は赤、アクセントは太字、リンキングは波線。
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
$id = (int)($_GET['id'] ?? 0);
$song = $id > 0 ? lyricsSong($id) : null;
if ($song === null) { header('Location: lyrics.php'); exit; }

// 1行（断片の配列）をHTMLにする。lk が同じ断片が続く間は1本の波線でつなぐ。
function renderLyricLine(array $segments): string {
    $html = '';
    $openLk = null;
    foreach ($segments as $seg) {
        $lk = $seg['lk'] ?? null;
        if ($lk !== $openLk) {
            if ($openLk !== null) $html .= '</span>';
            if ($lk !== null) $html .= '<span class="lk">';
            $openLk = $lk;
        }
        $raw = (string)($seg['t'] ?? '');
        if (isset($seg['b']) && is_array($seg['b'])) {
            [$off, $len] = [(int)$seg['b'][0], (int)$seg['b'][1]];
            $t = h(mb_substr($raw, 0, $off)) . '<b>' . h(mb_substr($raw, $off, $len)) . '</b>' . h(mb_substr($raw, $off + $len));
        } else {
            $t = h($raw);
        }
        if (!empty($seg['cw'])) $t = '<span class="cw">' . $t . '</span>';
        $html .= $t;
    }
    if ($openLk !== null) $html .= '</span>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($song['title']) ?>｜歌詞表示</title>
<link rel="stylesheet" href="style.css">
<style>
  .lyrShell { display:flex; flex-direction:column; height:100dvh; }
  .lyrTop { flex:none; display:flex; align-items:center; gap:14px; padding:10px 16px; font-size:14.5px; }
  .lyrTop a { color:#8fb4ff; text-decoration:none; font-weight:700; }
  .lyrTitle { flex:1; color:#c9cfdd; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .lyrMain { flex:1; overflow-y:auto; padding:2vh 5% 4vh; }
  .lyrLine {
    font-size:calc(clamp(26px, 4.6vw, 54px) * var(--fscale, 1)); font-weight:600; line-height:1.5;
    margin-bottom:.9em; text-align:center;
  }
  .lyrLine .no { color:#77809a; font-size:.55em; margin-right:.8em; }
  .cw { color:#ff6b6b; }
  .cw b, .lyrLine b { font-weight:900; }
  .lk { text-decoration-line:underline; text-decoration-style:wavy; text-decoration-color:#ffd166; text-decoration-thickness:3px; text-underline-offset:9px; }
  .lyrBar {
    flex:none; display:flex; align-items:center; gap:8px; padding:10px 12px calc(10px + env(safe-area-inset-bottom));
    background:rgba(16,20,32,.97); border-top:1px solid #2c3550;
  }
  .lyrBar .pbLabel { flex:none; font-size:13px; color:#9aa3b8; }
  #fsVal { flex:none; font-size:16px; font-weight:700; min-width:3.4em; text-align:center; font-variant-numeric:tabular-nums; }
  .lbtn { flex:none; border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer; border-radius:10px; padding:10px 14px; font-size:16px; font-weight:700; font-family:inherit; }
  .lyrNote { text-align:center; color:#77809a; font-size:13.5px; padding-bottom:2vh; }
</style>
</head>
<body class="plain">
  <div class="lyrShell">
    <div class="lyrTop">
      <a href="lyrics.php">← 曲目選択</a>
      <span class="lyrTitle"><?= h($song['title']) ?></span>
    </div>
    <div class="lyrMain">
      <?php foreach ($song['lines'] as $i => $line): ?>
        <p class="lyrLine"><span class="no"><?= $i + 1 ?></span><?= renderLyricLine($line) ?></p>
      <?php endforeach; ?>
      <p class="lyrNote"><span style="color:#ff6b6b">赤＝内容語</span>、太字＝アクセント、<span style="text-decoration:underline wavy #ffd166 2px; text-underline-offset:4px;">波線＝リンキング</span></p>
    </div>
    <div class="lyrBar">
      <span class="pbLabel">字</span>
      <button class="lbtn" id="fsDown">−</button>
      <span id="fsVal">100%</span>
      <button class="lbtn" id="fsUp">＋</button>
    </div>
  </div>
<script>
'use strict';
const $ = id => document.getElementById(id);
let fscale = parseFloat(localStorage.getItem('lyrics_fscale') || '1');
if (isNaN(fscale)) fscale = 1;
fscale = Math.min(1.4, Math.max(0.7, fscale));
function applyFs() {
  document.querySelector('.lyrShell').style.setProperty('--fscale', fscale);
  $('fsVal').textContent = Math.round(fscale * 100) + '%';
}
function stepFs(d) {
  fscale = Math.min(1.4, Math.max(0.7, Math.round((fscale + d) * 100) / 100));
  localStorage.setItem('lyrics_fscale', String(fscale));
  applyFs();
}
$('fsDown').addEventListener('click', () => stepFs(-0.05));
$('fsUp').addEventListener('click', () => stepFs(0.05));
applyFs();
</script>
</body>
</html>
