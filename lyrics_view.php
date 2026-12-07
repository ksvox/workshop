<?php
// 歌詞表示（メモ付き）― 全面表示。内容語は赤、アクセントの音は黄色、
// リンキングは「つながる音の区間」にスペースも含めて1本の白い波線（図形で描く）。
// 管理者は注釈（内容語・アクセント・リンキング）をその場で直せる。
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
$isAdmin = ($me['kind'] ?? '') === 'admin';
lyricsSeedIfNeeded();
lyricsUrlSync20261130();
lyricsUrlSync20261207();
lyricsDataSeedIfNeeded();
lyricsData2SeedIfNeeded();
lyricsData3SeedIfNeeded();
lyricsData4SeedIfNeeded();
lyricsData5SeedIfNeeded();
lyricsData6SeedIfNeeded();
$id = (int)($_GET['id'] ?? 0);
$song = $id > 0 ? lyricsSong($id) : null;
if ($song === null) { header('Location: lyrics.php'); exit; }

// 埋め込みプレーヤー用に、先生の公式コードのアドレス（なければ標準形）を用意する。取れない場合は従来のリンクのままにする。
$karaSrc = lyricsEmbedSrc($song['youtube_url'] ?? null);
$origSrc = lyricsEmbedSrc($song['original_url'] ?? null);

// マーカー行（★ Chorus（繰り返し）など）かどうか。
function isMarkerLine(array $line): bool {
    return isset($line['segs']) && count($line['segs']) === 1 && !empty($line['segs'][0]['mk']);
}

// 1行をHTMLにする（v3形式: {segs:[...], links:[[開始, 終了), ...]}）。
// 内容語＝赤（cw）、アクセントの音＝黄色（a または acc の範囲）、
// リンキング＝行の文字位置で指定された区間を、スペースも含めて1本の波線（lnk）でつなぐ。
function renderLyricLine(array $line): string {
    if (!isset($line['segs'])) $line = ['segs' => $line, 'links' => []]; // 旧形式の保険
    $segs = $line['segs'];
    if (isMarkerLine($line)) return '<span class="mk">' . h((string)$segs[0]['t']) . '</span>';
    // 文字ごとの印（内容語か／アクセントか）を並べる
    $chars = []; // [文字, cw, acc]
    foreach ($segs as $seg) {
        $t = (string)($seg['t'] ?? '');
        $ranges = [];
        if (isset($seg['acc']) && is_array($seg['acc'])) $ranges = $seg['acc'];
        elseif (isset($seg['a']) && is_array($seg['a'])) $ranges = [$seg['a']];
        foreach (mb_str_split($t) as $i => $c) {
            $acc = false;
            foreach ($ranges as $r) if ($i >= (int)$r[0] && $i < (int)$r[0] + (int)$r[1]) { $acc = true; break; }
            $chars[] = [$c, !empty($seg['cw']), $acc];
        }
    }
    $n = count($chars);
    $linkId = array_fill(0, max(1, $n), -1);
    foreach (($line['links'] ?? []) as $li => $rg) {
        for ($i = (int)$rg[0]; $i < (int)$rg[1] && $i < $n; $i++) if ($i >= 0) $linkId[$i] = $li;
    }
    // 波線の区間ごとにまとめ、その中で内容語・アクセントの切れ目で分ける（波線は区間の中で1本につながる）
    $html = '';
    $i = 0;
    while ($i < $n) {
        $j = $i;
        while ($j < $n && $linkId[$j] === $linkId[$i]) $j++;
        $inner = '';
        $k = $i;
        while ($k < $j) {
            $m = $k;
            while ($m < $j && $chars[$m][1] === $chars[$k][1] && $chars[$m][2] === $chars[$k][2]) $m++;
            $txt = '';
            for ($x = $k; $x < $m; $x++) $txt .= $chars[$x][0];
            $piece = h($txt);
            if ($chars[$k][2]) $piece = '<span class="acc">' . $piece . '</span>';
            if ($chars[$k][1]) $piece = '<span class="cw">' . $piece . '</span>';
            $inner .= $piece;
            $k = $m;
        }
        if ($linkId[$i] >= 0) $inner = '<span class="lnk">' . $inner . '</span>';
        $html .= $inner;
        $i = $j;
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="英語で歌おう">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="manifest.webmanifest">
<title><?= h($song['title']) ?>｜歌詞表示</title>
<link rel="stylesheet" href="style.css">
<style>
  .lyrShell { display:flex; flex-direction:column; height:100dvh; }
  .lyrTop { flex:none; display:flex; align-items:center; gap:14px; padding:10px 16px; font-size:14.5px; }
  .lyrTop a { color:#8fb4ff; text-decoration:none; font-weight:700; }
  .lyrTitle { flex:1; color:#c9cfdd; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .lyrMain { flex:1; overflow-y:auto; padding:2vh 5% 4vh; position:relative; }
  .lyrContent { position:relative; z-index:1; }
  #drawLayer { position:absolute; top:0; left:0; z-index:5; pointer-events:none; touch-action:none; }
  #drawLayer.on { pointer-events:auto; cursor:crosshair; }
  #drawBar {
    display:none; flex:none; align-items:center; gap:8px; flex-wrap:wrap; padding:8px 12px;
    background:rgba(24,29,45,.97); border-top:1px solid #2c3550;
  }
  #drawBar.show { display:flex; }
  .swatch { flex:none; width:38px; height:38px; border-radius:50%; border:3px solid rgba(255,255,255,.25); cursor:pointer; padding:0; }
  .swatch.on { border-color:#fff; }
  .lbtn.on { background:#ffd166; color:#141824; border-color:#ffd166; }
  .ytBtn { text-decoration:none; background:#c4302b; border-color:#c4302b; color:#fff; }
  .orgBtn { text-decoration:none; background:#2e4a7a; border-color:#2e4a7a; color:#fff; }
  .lyrLine {
    font-size:calc(clamp(26px, 4.6vw, 54px) * var(--fscale, 1)); font-weight:600; line-height:1.5;
    margin-bottom:.9em; text-align:center;
  }
  .lyrLine .no { color:#77809a; font-size:.55em; margin-right:.8em; }
  .lyrLine.mark { font-size:calc(clamp(19px, 3.1vw, 36px) * var(--fscale, 1)); }
  .mk { color:#93b29b; letter-spacing:.04em; }
  .cw { color:#ff6b6b; }
  .cw b, .lyrLine b { font-weight:900; }
  .acc { color:#ffd94d; }
  /* リンキングの波線：ブラウザの飾りではなく、細い波の図形を文字の下に敷く。区間の中では1本につながる */
  .lnk {
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='6' viewBox='0 0 14 6'%3E%3Cpath d='M0 3 Q 3.5 0.2, 7 3 T 14 3' fill='none' stroke='%23ffffff' stroke-width='1.7' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat:repeat-x; background-position:0 100%; background-size:.44em .19em; padding-bottom:.17em;
  }
  /* 注釈なおし（管理者だけ） */
  #editPanel {
    display:none; flex:none; align-items:center; gap:8px; flex-wrap:wrap; padding:8px 12px;
    background:rgba(24,29,45,.97); border-top:1px solid #2c3550;
  }
  #editPanel.show { display:flex; }
  .emode.on { background:#ffd166; color:#141824; border-color:#ffd166; }
  body.editing .lyrLine { cursor:default; }
  .ech { border-radius:4px; }
  body.editing .ech { cursor:pointer; }
  body.editing .ech:hover { background:rgba(255,255,255,.16); }
  .ech.pend { background:rgba(255,217,77,.5); }
  #editHint { flex:1 1 220px; }
  .lyrBar {
    flex:none; display:flex; align-items:center; gap:8px; padding:10px 12px calc(10px + env(safe-area-inset-bottom));
    background:rgba(16,20,32,.97); border-top:1px solid #2c3550;
  }
  .lyrBar .pbLabel { flex:none; font-size:13px; color:#9aa3b8; }
  #fsVal { flex:none; font-size:16px; font-weight:700; min-width:3.4em; text-align:center; font-variant-numeric:tabular-nums; }
  .lbtn { flex:none; border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer; border-radius:10px; padding:10px 14px; font-size:16px; font-weight:700; font-family:inherit; }
  .lyrNote { text-align:center; color:#77809a; font-size:13.5px; padding-bottom:2vh; }
  .lyrShell { position:relative; }
  .lyrShell.uiHidden .lyrTop, .lyrShell.uiHidden .lyrBar, .lyrShell.uiHidden #drawBar, .lyrShell.uiHidden #editPanel { display:none !important; }
  #uiShowBtn {
    display:none; position:absolute; top:10px; right:12px; z-index:30;
    background:rgba(38,46,71,.78); color:#f5f2ea; border:1px solid #46506e; border-radius:999px;
    padding:8px 14px; font-size:14px; font-weight:700; font-family:inherit; cursor:pointer;
  }
  .lyrShell.uiHidden #uiShowBtn { display:block; }
  .lyrLine { cursor:pointer; transition:opacity .15s ease; }
  .lyrMain.hasHl .lyrLine { opacity:.3; }
  .lyrMain.hasHl .lyrNote { opacity:.3; }
  .lyrMain.hasHl .lyrLine.hl { opacity:1; background:rgba(255,217,77,.14); border-radius:12px; box-shadow:0 0 0 7px rgba(255,217,77,.14); }
  #metroBtn {
    position:absolute; right:10px; top:50%; transform:translateY(-50%); z-index:30;
    width:54px; height:54px; border-radius:50%; border:1px solid #46506e;
    background:rgba(38,46,71,.82); color:#f5f2ea; font-size:21px; font-family:inherit; cursor:pointer;
  }
  #metroBtn.on { background:#c4302b; border-color:#c4302b; }
  /* YouTube埋め込みプレーヤー（アプリの中で動画だけを大きく見せる） */
  #ytOverlay { display:none; position:fixed; inset:0; z-index:60; background:#000; flex-direction:column; }
  #ytOverlay.show { display:flex; }
  #ytFrame { flex:1; width:100%; border:0; }
  .ytBar { flex:none; display:flex; align-items:center; gap:12px; padding:10px 12px calc(10px + env(safe-area-inset-bottom)); background:rgba(16,20,32,.97); }
  .ytBar a { color:#8fb4ff; font-size:14.5px; flex:1; }
</style>
</head>
<body class="plain">
  <div class="lyrShell">
    <button id="uiShowBtn">▲ 出す</button>
    <button id="metroBtn" aria-label="メトロノーム再生・停止">▶</button>
    <div class="lyrTop">
      <a href="lyrics.php">← 曲目選択</a>
      <span class="lyrTitle"><?= h($song['title']) ?></span>
      <button class="lbtn" id="uiHideBtn" style="padding:6px 12px; font-size:13px;">▼ 隠す</button>
    </div>
    <div class="lyrMain" id="lyrMain">
      <div class="lyrContent">
        <?php foreach ($song['lines'] as $i => $line): ?>
          <p class="lyrLine<?= isMarkerLine($line) ? ' mark' : '' ?>"><span class="no"><?= $i + 1 ?></span><?= renderLyricLine($line) ?></p>
        <?php endforeach; ?>
        <p class="lyrNote"><span style="color:#ff6b6b">赤＝内容語</span>、<span style="color:#ffd94d">黄＝アクセントの音</span>、<span class="lnk">白い波線</span>＝リンキング（つながる音の間）</p>
      </div>
      <canvas id="drawLayer"></canvas>
    </div>
    <div id="drawBar">
      <span class="pbLabel">ペン</span>
      <button class="swatch on" data-color="#ffd94d" style="background:#ffd94d" aria-label="黄色"></button>
      <button class="swatch" data-color="#ff5252" style="background:#ff5252" aria-label="明るい赤"></button>
      <button class="swatch" data-color="#4db2ff" style="background:#4db2ff" aria-label="明るい青"></button>
      <button class="lbtn wbtn" data-w="3">細</button>
      <button class="lbtn wbtn on" data-w="6">中</button>
      <button class="lbtn wbtn" data-w="11">太</button>
      <button class="lbtn" id="eraserBtn">消しゴム</button>
      <button class="lbtn" id="undoBtn">↩ 戻す</button>
      <button class="lbtn" id="clearBtn">全部消す</button>
    </div>
    <?php if ($isAdmin): ?>
    <div id="editPanel">
      <span class="pbLabel">注釈なおし</span>
      <button class="lbtn emode on" data-m="cw">内容語</button>
      <button class="lbtn emode" data-m="acc">アクセント</button>
      <button class="lbtn emode" data-m="link">リンキング</button>
      <span class="pbLabel" id="editHint"></span>
      <button class="lbtn" id="editSave">保存して終わる</button>
      <button class="lbtn" id="editCancel">やめる</button>
    </div>
    <?php endif; ?>
    <div class="lyrBar">
      <span class="pbLabel">字</span>
      <button class="lbtn" id="fsDown">−</button>
      <span id="fsVal">100%</span>
      <button class="lbtn" id="fsUp">＋</button>
      <?php if ($isAdmin): ?>
      <button class="lbtn" id="editBtn" style="margin-left:auto">✎ 注釈なおし</button>
      <button class="lbtn" id="drawBtn">✏️ 書き込み</button>
      <?php else: ?>
      <button class="lbtn" id="drawBtn" style="margin-left:auto">✏️ 書き込み</button>
      <?php endif; ?>
      <?php if (!empty($song['original_url'])): ?>
        <?php if ($origSrc !== null): ?>
          <button type="button" class="lbtn orgBtn" data-ytsrc="<?= h($origSrc) ?>" data-ytorig="<?= h($song['original_url']) ?>">▶ 原曲（和訳付き）</button>
        <?php else: ?>
          <a class="lbtn orgBtn" href="<?= h($song['original_url']) ?>">▶ 原曲（和訳付き）</a>
        <?php endif; ?>
      <?php endif; ?>
      <?php if (!empty($song['youtube_url'])): ?>
        <?php if ($karaSrc !== null): ?>
          <button type="button" class="lbtn ytBtn" data-ytsrc="<?= h($karaSrc) ?>" data-ytorig="<?= h($song['youtube_url']) ?>">▶ YouTubeカラオケ</button>
        <?php else: ?>
          <a class="lbtn ytBtn" href="<?= h($song['youtube_url']) ?>">▶ YouTubeカラオケ</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<div id="ytOverlay">
  <iframe id="ytFrame" title="YouTube動画" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
  <div class="ytBar">
    <a id="ytFallback" href="#" target="_blank" rel="noopener">うまく再生できない時は、こちら（YouTubeで開く）</a>
    <button type="button" class="lbtn" id="ytClose">✕ 閉じる</button>
  </div>
</div>
<script src="metro.js"></script>
<script>
'use strict';
const $ = id => document.getElementById(id);
const SONG_ID = <?= (int)$song['id'] ?>;
let CSRF = <?= json_encode(csrfToken()) ?>;
const EDIT_LINES = <?= $isAdmin ? json_encode($song['lines'], JSON_UNESCAPED_UNICODE) : 'null' ?>;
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
  clearDrawings();
}
$('fsDown').addEventListener('click', () => stepFs(-0.05));
$('fsUp').addEventListener('click', () => stepFs(0.05));
applyFs();

/* ================= 書き込み（このページだけ。タッチペン・指で歌詞の上に書ける） ================= */
const canvas = $('drawLayer'), dctx = canvas.getContext('2d');
let strokes = [], curStroke = null;
let penColor = '#ffd94d', penWidth = 6, drawMode = false;

function sizeCanvas() {
  const m = $('lyrMain');
  const w = m.clientWidth, hgt = m.clientHeight, dpr = window.devicePixelRatio || 1;
  canvas.style.width = w + 'px'; canvas.style.height = hgt + 'px';
  canvas.style.top = m.scrollTop + 'px';
  canvas.width = Math.round(w * dpr); canvas.height = Math.round(hgt * dpr);
  dctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  redrawAll();
}
function drawStrokePath(s) {
  dctx.strokeStyle = s.color; dctx.lineWidth = s.width; dctx.lineCap = 'round'; dctx.lineJoin = 'round';
  dctx.beginPath();
  s.pts.forEach((pt, i) => { if (i) dctx.lineTo(pt.x, pt.y); else dctx.moveTo(pt.x, pt.y); });
  if (s.pts.length === 1) dctx.lineTo(s.pts[0].x + 0.01, s.pts[0].y + 0.01);
  dctx.stroke();
}
function redrawAll() {
  dctx.clearRect(0, 0, canvas.width, canvas.height);
  dctx.save();
  dctx.translate(0, -$('lyrMain').scrollTop);
  strokes.forEach(drawStrokePath);
  dctx.restore();
}
function clearDrawings() { strokes = []; curStroke = null; sizeCanvas(); }
function canvasPos(e) {
  const r = canvas.getBoundingClientRect();
  return { x: e.clientX - r.left, y: e.clientY - r.top + $('lyrMain').scrollTop };
}
let tool = 'pen', erasing = false;
function eraseAt(x, y) {
  const R = 18;
  const out = [];
  for (const s of strokes) {
    let run = [];
    const flush = () => { if (run.length) { out.push({ color: s.color, width: s.width, pts: run }); run = []; } };
    for (const pt of s.pts) {
      if (Math.hypot(pt.x - x, pt.y - y) <= R) flush(); else run.push(pt);
    }
    flush();
  }
  strokes = out;
  redrawAll();
}
canvas.addEventListener('pointerdown', e => {
  if (!drawMode) return;
  e.preventDefault();
  try { canvas.setPointerCapture(e.pointerId); } catch (err) {}
  const pos = canvasPos(e);
  if (tool === 'eraser') { erasing = true; eraseAt(pos.x, pos.y); return; }
  curStroke = { color: penColor, width: penWidth, pts: [pos] };
  strokes.push(curStroke);
  dctx.save();
  dctx.translate(0, -$('lyrMain').scrollTop);
  drawStrokePath(curStroke);
  dctx.restore();
});
canvas.addEventListener('pointermove', e => {
  const pt = canvasPos(e);
  if (erasing) { eraseAt(pt.x, pt.y); return; }
  if (!curStroke) return;
  const prev = curStroke.pts[curStroke.pts.length - 1];
  curStroke.pts.push(pt);
  dctx.save();
  dctx.translate(0, -$('lyrMain').scrollTop);
  dctx.strokeStyle = curStroke.color; dctx.lineWidth = curStroke.width; dctx.lineCap = 'round';
  dctx.beginPath(); dctx.moveTo(prev.x, prev.y); dctx.lineTo(pt.x, pt.y); dctx.stroke();
  dctx.restore();
});
canvas.addEventListener('pointerup', () => { curStroke = null; erasing = false; });
canvas.addEventListener('pointercancel', () => { curStroke = null; erasing = false; });
function setDrawMode(on) {
  drawMode = on;
  canvas.classList.toggle('on', drawMode);
  $('drawBar').classList.toggle('show', drawMode);
  $('drawBtn').classList.toggle('on', drawMode);
  if (drawMode) sizeCanvas();
}
$('drawBtn').addEventListener('click', () => setDrawMode(!drawMode));
$('eraserBtn').addEventListener('click', () => {
  tool = tool === 'eraser' ? 'pen' : 'eraser';
  $('eraserBtn').classList.toggle('on', tool === 'eraser');
});
document.querySelectorAll('.swatch').forEach(b => b.addEventListener('click', () => {
  penColor = b.dataset.color;
  tool = 'pen'; $('eraserBtn').classList.remove('on');
  document.querySelectorAll('.swatch').forEach(x => x.classList.toggle('on', x === b));
}));
document.querySelectorAll('.wbtn').forEach(b => b.addEventListener('click', () => {
  penWidth = parseInt(b.dataset.w, 10);
  tool = 'pen'; $('eraserBtn').classList.remove('on');
  document.querySelectorAll('.wbtn').forEach(x => x.classList.toggle('on', x === b));
}));
/* スクロールに合わせて、書き込みシートを見えている範囲へ追随させる */
$('lyrMain').addEventListener('scroll', () => {
  canvas.style.top = $('lyrMain').scrollTop + 'px';
  redrawAll();
});
/* 上下のバーを全部畳む／戻す（書き込みの開閉は「✏️ 書き込み」ボタンだけ） */
$('uiHideBtn').addEventListener('click', () => { document.querySelector('.lyrShell').classList.add('uiHidden'); sizeCanvas(); });
$('uiShowBtn').addEventListener('click', () => { document.querySelector('.lyrShell').classList.remove('uiHidden'); sizeCanvas(); });
$('undoBtn').addEventListener('click', () => { strokes.pop(); redrawAll(); });
$('clearBtn').addEventListener('click', () => { strokes = []; redrawAll(); });
window.addEventListener('resize', () => { strokes = []; sizeCanvas(); });
sizeCanvas();

/* ============ 行ハイライト（説明中の行をタップで光らせる） ============ */
document.querySelector('.lyrContent').addEventListener('click', e => {
  if (editing) { handleEditTap(e); return; }
  const line = e.target.closest('.lyrLine');
  if (!line) return;
  const main = $('lyrMain');
  if (line.classList.contains('hl')) {
    line.classList.remove('hl');
    main.classList.remove('hasHl');
  } else {
    document.querySelectorAll('.lyrLine.hl').forEach(x => x.classList.remove('hl'));
    line.classList.add('hl');
    main.classList.add('hasHl');
    line.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
});

/* ============ 注釈なおし（管理者だけ：内容語・アクセント・リンキングをタップで直す） ============ */
let editing = false, editMode = 'cw', pending = null, eLines = null, accSets = null;
const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const isMarkerJS = line => !!(line.segs && line.segs.length === 1 && line.segs[0].mk);
function segAccRanges(seg) { return seg.acc ? seg.acc : (seg.a ? [seg.a] : []); }
function lineChars(line) {
  const chars = [];
  (line.segs || []).forEach((seg, si) => {
    const ranges = segAccRanges(seg);
    [...String(seg.t || '')].forEach((c, li) => {
      let acc = false;
      for (const r of ranges) if (li >= r[0] && li < r[0] + r[1]) acc = true;
      chars.push({ ch: c, seg: si, loc: li, cw: !!seg.cw, acc });
    });
  });
  return chars;
}
function renderEditLine(li) {
  const el = document.querySelector('.lyrLine[data-el="' + li + '"]');
  if (!el) return;
  const line = eLines[li];
  if (isMarkerJS(line)) {
    el.innerHTML = '<span class="no">' + (li + 1) + '</span><span class="mk">' + esc(line.segs[0].t) + '</span>';
    return;
  }
  const chars = lineChars(line);
  const links = line.links || [];
  const linkId = chars.map((c, i) => {
    for (let k = 0; k < links.length; k++) if (i >= links[k][0] && i < links[k][1]) return k;
    return -1;
  });
  let html = '<span class="no">' + (li + 1) + '</span>';
  let i = 0;
  while (i < chars.length) {
    let j = i;
    while (j < chars.length && linkId[j] === linkId[i]) j++;
    let inner = '';
    for (let k = i; k < j; k++) {
      const c = chars[k];
      let cls = 'ech' + (c.cw ? ' cw' : '') + (c.acc ? ' acc' : '');
      if (pending && pending.l === li && pending.p === k) cls += ' pend';
      inner += '<span class="' + cls + '" data-l="' + li + '" data-p="' + k + '">' + esc(c.ch) + '</span>';
    }
    if (linkId[i] >= 0) inner = '<span class="lnk">' + inner + '</span>';
    html += inner;
    i = j;
  }
  el.innerHTML = html;
}
function segAccApply(li, si) {
  const set = accSets[li][si];
  const seg = eLines[li].segs[si];
  const runs = [];
  [...set].sort((a, b) => a - b).forEach(v => {
    if (runs.length && v === runs[runs.length - 1][0] + runs[runs.length - 1][1]) runs[runs.length - 1][1]++;
    else runs.push([v, 1]);
  });
  delete seg.a;
  if (runs.length) seg.acc = runs; else delete seg.acc;
}
function updateHint() {
  const hints = {
    cw: '単語をタップすると、赤（内容語）の付け外しができます',
    acc: '音の文字をタップすると、黄（アクセント）の付け外しができます。2文字で1つの音は、2文字ともタップしてください',
    link: '波線の始まりの文字→終わりの文字の順にタップ。引いてある波線をタップすると消えます'
  };
  const hEl = $('editHint');
  if (hEl) hEl.textContent = hints[editMode];
}
function enterEdit() {
  if (!EDIT_LINES) return;
  setDrawMode(false);
  editing = true; pending = null; editMode = 'cw';
  document.body.classList.add('editing');
  $('lyrMain').classList.remove('hasHl');
  document.querySelectorAll('.lyrLine.hl').forEach(x => x.classList.remove('hl'));
  eLines = JSON.parse(JSON.stringify(EDIT_LINES));
  accSets = eLines.map(line => (line.segs || []).map(seg => {
    const s = new Set();
    for (const r of segAccRanges(seg)) for (let k = r[0]; k < r[0] + r[1]; k++) s.add(k);
    return s;
  }));
  document.querySelectorAll('.lyrLine').forEach((el, li) => { el.dataset.el = li; });
  eLines.forEach((_, li) => renderEditLine(li));
  document.querySelectorAll('.emode').forEach(b => b.classList.toggle('on', b.dataset.m === 'cw'));
  $('editPanel').classList.add('show');
  updateHint();
}
function handleEditTap(e) {
  const chEl = e.target.closest('.ech');
  if (!chEl) return;
  const li = +chEl.dataset.l, p = +chEl.dataset.p;
  const line = eLines[li];
  const chars = lineChars(line);
  const c = chars[p];
  if (!c) return;
  if (editMode === 'cw') {
    const seg = line.segs[c.seg];
    if (seg.cw) delete seg.cw; else seg.cw = 1;
    renderEditLine(li);
  } else if (editMode === 'acc') {
    if (c.ch === ' ') return;
    const set = accSets[li][c.seg];
    if (set.has(c.loc)) set.delete(c.loc); else set.add(c.loc);
    segAccApply(li, c.seg);
    renderEditLine(li);
  } else if (editMode === 'link') {
    if (!pending) {
      const links = line.links || [];
      const idx = links.findIndex(r => p >= r[0] && p < r[1]);
      if (idx >= 0) { links.splice(idx, 1); line.links = links; renderEditLine(li); return; }
      pending = { l: li, p };
      renderEditLine(li);
    } else if (pending.l !== li) {
      const old = pending.l;
      pending = { l: li, p };
      renderEditLine(old);
      renderEditLine(li);
    } else {
      const s = Math.min(pending.p, p), en = Math.max(pending.p, p) + 1;
      let links = (line.links || []).concat([[s, en]]);
      links.sort((a, b) => a[0] - b[0]);
      const merged = [];
      for (const r of links) {
        if (merged.length && r[0] <= merged[merged.length - 1][1]) merged[merged.length - 1][1] = Math.max(merged[merged.length - 1][1], r[1]);
        else merged.push(r);
      }
      line.links = merged;
      pending = null;
      renderEditLine(li);
    }
  }
}
if ($('editBtn')) {
  $('editBtn').addEventListener('click', enterEdit);
  document.querySelectorAll('.emode').forEach(b => b.addEventListener('click', () => {
    editMode = b.dataset.m;
    pending = null;
    document.querySelectorAll('.emode').forEach(x => x.classList.toggle('on', x === b));
    eLines.forEach((_, li) => renderEditLine(li));
    updateHint();
  }));
  $('editCancel').addEventListener('click', () => location.reload());
  $('editSave').addEventListener('click', async () => {
    eLines.forEach((line, li) => (line.segs || []).forEach((seg, si) => { if (accSets[li]) segAccApply(li, si); }));
    const postSave = async () => {
      const fd = new FormData();
      fd.append('id', String(SONG_ID));
      fd.append('data', JSON.stringify(eLines));
      fd.append('csrf', CSRF);
      const r = await fetch('lyrics_save.php', { method: 'POST', body: fd });
      return await r.json().catch(() => null);
    };
    let j = await postSave().catch(() => null);
    if (j && !j.ok && j.reason === 'csrf') {
      // ページを開いたまま時間が経つと、安全確認の合言葉が古くなることがある。
      // 新しい合言葉を取り直して、1回だけ自動でやり直す
      const t = await fetch('csrf.php').then(r => r.json()).catch(() => null);
      if (t && t.ok && t.token) { CSRF = t.token; j = await postSave().catch(() => null); }
    }
    if (j && j.ok) { location.reload(); return; }
    const msgs = {
      login: '保存できませんでした。ログインが切れています。一度メニューに戻ってから開き直してください。',
      admin: '保存できませんでした。管理者でログインしている時だけ保存できます。',
      csrf: '保存できませんでした。もう一度「保存して終わる」を押してください。',
      data: '保存できませんでした。データの形が合わなかったようです。シロに伝えてください。',
      song: '保存できませんでした。曲が見つかりませんでした。'
    };
    alert((j && msgs[j.reason]) || '保存できませんでした。もう一度お試しください。');
  });
}

/* ============ メトロノーム（端のボタン。設定はメトロノーム画面と共用） ============ */
Metro.init({
  autoResume: true,
  onState: audible => {
    $('metroBtn').textContent = audible ? '■' : '▶';
    $('metroBtn').classList.toggle('on', audible);
  }
});
$('metroBtn').addEventListener('click', () => Metro.toggle());

/* ============ YouTube埋め込みプレーヤー ============ */
document.querySelectorAll('[data-ytsrc]').forEach(b => b.addEventListener('click', () => {
  $('ytFrame').src = b.dataset.ytsrc;
  $('ytFallback').href = b.dataset.ytorig;
  $('ytOverlay').classList.add('show');
}));
$('ytClose').addEventListener('click', () => {
  $('ytOverlay').classList.remove('show');
  $('ytFrame').src = '';
});
</script>
<script>document.addEventListener('click',function(e){var a=e.target.closest('a');if(!a||!a.href||a.target)return;var u=new URL(a.href,location.href);if(u.origin!==location.origin)return;if(u.pathname===location.pathname&&u.hash)return;if(u.href===location.href)return;e.preventDefault();location.href=a.href;},true);</script>
</body>
</html>
