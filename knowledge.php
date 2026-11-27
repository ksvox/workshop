<?php
// 英語の基礎知識 ― 板書の代わり（プレゼン表示）＋受講者の自習
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();

$page1 = [
    ['item' => '呼吸が違う⁉️', 'desc' => '英語は「腹式呼吸」、日本語は「胸式呼吸」'],
    ['item' => '骨格が違う⁉️', 'desc' => '英語は「子音骨格」、日本語は「母音骨格」'],
    ['item' => 'リズムが違う⁉️', 'desc' => '英語は「強弱アクセント」、日本語は「高低アクセント」'],
    ['item' => '伝え方の仕組みが違う⁉️', 'desc' => '英語は「表音文字」、日本語は「表意文字」'],
    ['item' => '英語は「主張する」言語、日本語は「察する」言語', 'desc' => ''],
];
$page2 = [
    ['item' => '内容語と機能語を区別❗', 'desc' => '優先すべき単語にフォーカス'],
    ['item' => '英語の音節を理解❗', 'desc' => '日本語(カタカナ)とは別物'],
    ['item' => 'アクセントがある音節はひとつ❗', 'desc' => '日本語にはない“あいまい母音”に注意'],
    ['item' => '英語には“促音”と“長音”がない❗', 'desc' => 'カタカナ語に惑わされない'],
    ['item' => '日本語フィルターを通さない❗', 'desc' => 'カタカナ読み(読み仮名)禁止'],
];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>英語の基礎知識｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
<style>
  body.boardKnow {
    margin:0; color:#f7f4e9; min-height:100dvh;
    background:
      radial-gradient(ellipse at 50% 38%, rgba(255,255,255,.06), rgba(0,0,0,.28) 78%),
      linear-gradient(160deg, #275844, #1d4634 55%, #173a2b);
    border:14px solid #6d4a2f; box-sizing:border-box;
    font-family:'Kaisei Decol','Hiragino Maru Gothic ProN','Hiragino Sans','Noto Sans JP',sans-serif;
  }
  .kShell { display:flex; flex-direction:column; height:calc(100dvh - 28px); }
  .kHead {
    flex:none; display:flex; align-items:center; gap:10px; padding:10px 16px 4px; flex-wrap:wrap;
  }
  .kBack {
    color:#fdfbf3; text-decoration:none; font-size:15px; font-weight:700;
    border:1.5px solid rgba(253,251,243,.55); border-radius:999px; padding:7px 16px;
  }
  .kTabs { display:flex; gap:8px; margin-left:auto; }
  .kTab {
    border:1.5px solid rgba(253,251,243,.55); background:transparent; color:#d8d3bd; cursor:pointer;
    border-radius:999px; padding:7px 16px; font-size:15px; font-weight:700; font-family:inherit;
  }
  .kTab.on { background:rgba(255,233,168,.16); color:#ffe9a8; border-color:#ffe9a8; }
  .kMain { flex:1; overflow-y:auto; padding:6px 5% 18px; }
  .kTitle {
    text-align:center; margin:.25em 0 .05em; font-weight:800; letter-spacing:.04em;
    font-size:calc(clamp(34px, 6.4vw, 64px) * var(--fscale, 1));
    text-shadow:0 0 2px rgba(255,255,255,.75), 0 0 14px rgba(255,255,255,.22);
  }
  .kSub { text-align:center; color:#ffe9a8; margin:0 0 .4em; font-size:calc(clamp(18px, 3.2vw, 30px) * var(--fscale, 1)); letter-spacing:.14em; }
  .kHeading {
    text-align:center; margin:.35em 0 .55em; font-weight:800;
    font-size:calc(clamp(27px, 5.2vw, 52px) * var(--fscale, 1));
    text-shadow:0 0 2px rgba(255,255,255,.7), 0 0 12px rgba(255,255,255,.2);
  }
  .kRows { display:flex; flex-direction:column; gap:.55em; max-width:1000px; margin:0 auto; }
  .kRow { display:flex; align-items:flex-start; gap:.6em; }
  .kNum {
    flex:none; width:2.1em; height:2.1em; border-radius:50%; margin-top:.18em;
    border:2.5px solid rgba(253,251,243,.85); background:rgba(255,255,255,.05);
    color:#fdfbf3; font-size:calc(clamp(19px, 3.4vw, 34px) * var(--fscale, 1)); font-weight:800;
    cursor:pointer; font-family:inherit; line-height:1;
  }
  .kNum:active { transform:scale(.94); }
  .kRow.on .kNum { background:#ffd166; border-color:#ffd166; color:#4a3517; }
  .kRev { display:none; padding-top:.28em; }
  .kRow.on .kRev { display:block; animation:kFade .35s ease; }
  @keyframes kFade { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
  .kItem {
    margin:0; font-weight:800; line-height:1.3;
    font-size:calc(clamp(23px, 4.4vw, 46px) * var(--fscale, 1));
    text-shadow:0 0 1px rgba(255,255,255,.6);
  }
  .kDesc { margin:.12em 0 0; color:#ffe9a8; line-height:1.35; font-size:calc(clamp(18px, 3.3vw, 36px) * var(--fscale, 1)); }
  .kNext {
    display:none; max-width:1000px; margin:1em auto 0; text-align:center; text-decoration:none;
    border:2.5px solid #ffd166; color:#ffd166; border-radius:16px; padding:.55em 1em;
    font-size:calc(clamp(21px, 4vw, 40px) * var(--fscale, 1)); font-weight:800;
  }
  .kNext.show { display:block; animation:kFade .35s ease; }
  .kRow.locked { display:none; }
  .kBar {
    flex:none; display:flex; align-items:center; gap:8px; flex-wrap:nowrap; overflow-x:auto;
    padding:10px 12px calc(10px + env(safe-area-inset-bottom));
    border-top:1.5px solid rgba(253,251,243,.25);
  }
  .kBtn {
    flex:none; border:1.5px solid rgba(253,251,243,.6); background:rgba(255,255,255,.06); color:#fdfbf3;
    border-radius:10px; padding:10px 14px; font-size:16px; font-weight:700; cursor:pointer; font-family:inherit;
  }
  .kBtn:disabled { opacity:.35; cursor:default; }
  #pagePos { flex:none; font-size:15px; color:#d8d3bd; font-variant-numeric:tabular-nums; }
  .kSpacer { flex:1; }
  .kBar .pbLabel { flex:none; font-size:13px; color:#d8d3bd; }
  #fsVal { flex:none; font-size:16px; font-weight:700; min-width:3.4em; text-align:center; font-variant-numeric:tabular-nums; }
  @media (orientation: portrait) {
    .kTab { padding:6px 11px; font-size:13.5px; }
    .kBtn { padding:9px 10px; font-size:15px; }
  }
</style>
</head>
<body class="boardKnow">
  <div class="kShell">
    <header class="kHead">
      <a class="kBack" href="index.php">← メニュー</a>
      <div class="kTabs">
        <button class="kTab on" data-goto="0">英語の言語ルール</button>
        <button class="kTab" data-goto="1">歌うために必要なこと</button>
      </div>
    </header>

    <main class="kMain">
      <section class="kPage" data-page="0">
        <h1 class="kTitle">英語の基礎知識</h1>
        <p class="kSub">― 英語の言語ルール ―</p>
        <h2 class="kHeading">英語と日本語の違いは？</h2>
        <div class="kRows">
          <?php foreach ($page1 as $i => $r): ?>
            <div class="kRow">
              <button class="kNum"><?= $i + 1 ?></button>
              <div class="kRev">
                <p class="kItem"><?= h($r['item']) ?></p>
                <?php if ($r['desc'] !== ''): ?><p class="kDesc"><?= h($r['desc']) ?></p><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="kPage" data-page="1" hidden>
        <h2 class="kHeading">英語で歌うために必要なこと</h2>
        <div class="kRows">
          <?php foreach ($page2 as $i => $r): ?>
            <div class="kRow">
              <button class="kNum"><?= $i + 1 ?></button>
              <div class="kRev">
                <p class="kItem"><?= h($r['item']) ?></p>
                <?php if ($r['desc'] !== ''): ?><p class="kDesc"><?= h($r['desc']) ?></p><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <a class="kNext" href="practice.php?p=1">⬇ 英語の音素を練習 💪</a>
      </section>
    </main>

    <footer class="kBar">
      <button class="kBtn" id="prevPage">◀ 前へ</button>
      <span id="pagePos">1 / 2</span>
      <button class="kBtn" id="nextPage">次へ ▶</button>
      <span class="kSpacer"></span>
      <span class="pbLabel">字</span>
      <button class="kBtn" id="fsDown">−</button>
      <span id="fsVal">100%</span>
      <button class="kBtn" id="fsUp">＋</button>
    </footer>
  </div>

<script>
'use strict';
const $ = id => document.getElementById(id);
const pages = [...document.querySelectorAll('.kPage')];
const tabs = [...document.querySelectorAll('.kTab')];
let curPage = 0;
function showPage(i) {
  curPage = Math.max(0, Math.min(pages.length - 1, i));
  pages.forEach((pg, j) => { pg.hidden = j !== curPage; });
  tabs.forEach((t, j) => t.classList.toggle('on', j === curPage));
  $('pagePos').textContent = (curPage + 1) + ' / ' + pages.length;
  $('prevPage').disabled = curPage === 0;
  $('nextPage').disabled = curPage === pages.length - 1;
  document.querySelector('.kMain').scrollTop = 0;
}
tabs.forEach(t => t.addEventListener('click', () => showPage(Number(t.dataset.goto))));
$('prevPage').addEventListener('click', () => showPage(curPage - 1));
$('nextPage').addEventListener('click', () => showPage(curPage + 1));

// 順番に開く仕組み：最初は①のボタンだけ。
// 次のボタンを押すとその内容が出て、さらに次のボタンが出る。
// 開いたボタンをもう一度押すと、そこから先が消えて、そのボタンの手前まで戻る。
const counts = pages.map(() => 0);
function renderRows(pi) {
  const rows = [...pages[pi].querySelectorAll('.kRow')];
  rows.forEach((row, i) => {
    row.classList.toggle('on', i < counts[pi]);
    row.classList.toggle('locked', i > counts[pi]);
  });
  const next = pages[pi].querySelector('.kNext');
  if (next) next.classList.toggle('show', counts[pi] >= rows.length);
}
pages.forEach((pg, pi) => {
  pg.querySelectorAll('.kRow').forEach((row, i) => {
    row.querySelector('.kNum').addEventListener('click', () => {
      if (i === counts[pi]) {
        counts[pi] = i + 1;
        renderRows(pi);
        setTimeout(() => row.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 60);
      } else if (i < counts[pi]) {
        counts[pi] = i;
        renderRows(pi);
      }
    });
  });
  renderRows(pi);
});

// 文字の大きさ（70%〜140%、5%刻み。この端末に覚える）
let fscale = parseFloat(localStorage.getItem('knowledge_fscale') || '1');
if (isNaN(fscale)) fscale = 1;
fscale = Math.min(1.4, Math.max(0.7, fscale));
function applyFs() {
  document.querySelector('.kShell').style.setProperty('--fscale', fscale);
  $('fsVal').textContent = Math.round(fscale * 100) + '%';
}
function stepFs(d) {
  fscale = Math.min(1.4, Math.max(0.7, Math.round((fscale + d) * 100) / 100));
  localStorage.setItem('knowledge_fscale', String(fscale));
  applyFs();
}
$('fsDown').addEventListener('click', () => stepFs(-0.05));
$('fsUp').addEventListener('click', () => stepFs(0.05));

showPage(0);
applyFs();
window.__know = { showPage, get curPage() { return curPage; } };
</script>
</body>
</html>
