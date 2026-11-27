<?php
// プロンプター ― 再生画面
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
$id = (int)($_GET['id'] ?? 0);
$song = $id > 0 ? prompterSong($id) : null;
if ($song === null) { header('Location: prompter.php'); exit; }
$isAdmin = $me['kind'] === 'admin';
$init = [
    'id' => (int)$song['id'],
    'title' => (string)$song['title'],
    'bpm' => (int)$song['bpm'],
    'blocks' => $song['blocks'],
];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($init['title'] !== '' ? $init['title'] : 'プロンプター') ?>｜プロンプター</title>
<link rel="stylesheet" href="style.css">
<style>
  .playShell { position:relative; height:100dvh; }
  .playTop {
    position:absolute; top:0; left:0; right:0; z-index:5;
    display:flex; align-items:center; gap:14px; padding:8px 16px; font-size:14px;
    background:rgba(16,20,32,.88); transition:opacity .3s ease;
  }
  .playTop a { color:#8fb4ff; text-decoration:none; }
  .playTitle { flex:1; color:#c9cfdd; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .stage { position:absolute; inset:0; overflow:hidden; }
  .playShell.uiHide .playTop, .playShell.uiHide .playBar { opacity:0; pointer-events:none; }
  .stageInner { position:absolute; left:0; right:0; top:0; transition:transform .45s ease; padding:0 3%; }
  .pLine {
    text-align:center; color:#8b93a8; font-weight:700; line-height:1.4;
    font-size:calc(clamp(28px, 5.6vw, 72px) * var(--fscale, 1)); padding:.5em 0; white-space:pre-wrap; word-break:break-word;
  }
  .pLine.now { color:#ffffff; text-shadow:0 0 22px rgba(255,209,102,.4); }
  .pLine.next { color:#c9cfdd; }
  .pBlock { text-align:center; color:#77809a; font-size:calc(clamp(22px, 4.2vw, 48px) * var(--fscale, 1)); font-weight:700; padding:.7em 0; }
  #fsVal { flex:none; font-size:16px; font-weight:700; min-width:3.4em; text-align:center; font-variant-numeric:tabular-nums; }
  .pBlock.now { color:#ffd166; }
  .playBar {
    position:absolute; bottom:0; left:0; right:0; z-index:5;
    display:flex; align-items:center; gap:8px; flex-wrap:nowrap; overflow-x:auto;
    padding:10px 12px calc(10px + env(safe-area-inset-bottom));
    background:rgba(16,20,32,.97); border-top:1px solid #2c3550;
    transition:opacity .3s ease;
  }
  .pbtn { flex:none; border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer; border-radius:10px; padding:12px 16px; font-size:18px; font-weight:700; font-family:inherit; }
  .pbtn.main { background:#ffd166; color:#141824; border:none; min-width:128px; }
  #posLabel { flex:none; font-size:15px; color:#c9cfdd; font-variant-numeric:tabular-nums; }
  .pbSpacer { flex:1; }
  .pbLabel { flex:none; font-size:13px; color:#9aa3b8; }
  #bpmVal { flex:none; font-size:22px; font-weight:800; min-width:2.6em; text-align:center; font-variant-numeric:tabular-nums; }
  @media (orientation: portrait) {
    .pLine { font-size:calc(7vw * var(--fscale, 1)); }
    .pBlock { font-size:calc(5.6vw * var(--fscale, 1)); }
    .playBar { gap:5px; padding-left:6px; padding-right:6px; }
    .pbtn { padding:9px 8px; font-size:15px; }
    .pbtn.main { min-width:92px; }
    #posLabel { display:none; }
    #bpmVal { font-size:18px; min-width:2.2em; }
  }
</style>
</head>
<body class="plain">
  <div class="playShell">
    <div class="playTop">
      <a href="prompter.php">← 曲目選択</a>
      <span class="playTitle"><?= h($init['title'] !== '' ? $init['title'] : '（無題）') ?></span>
      <?php if ($isAdmin): ?>
        <a href="prompter_edit.php?id=<?= (int)$song['id'] ?>">編集</a>
      <?php endif; ?>
    </div>

    <div class="stage"><div class="stageInner" id="stageInner"></div></div>

    <div class="playBar">
      <button class="pbtn" id="backBar">⏮</button>
      <button class="pbtn main" id="playBtn">▶ 再生</button>
      <button class="pbtn" id="fwdBar">⏭</button>
      <button class="pbtn" id="toTop">先頭へ</button>
      <span id="posLabel"></span>
      <span class="pbLabel" style="margin-left:6px;">字</span>
      <button class="pbtn" id="fsDown">−</button>
      <span id="fsVal">100%</span>
      <button class="pbtn" id="fsUp">＋</button>
      <span class="pbSpacer"></span>
      <span class="pbLabel">BPM</span>
      <button class="pbtn" id="bpmDown">−</button>
      <span id="bpmVal"></span>
      <button class="pbtn" id="bpmUp">＋</button>
    </div>
  </div>

<script>
'use strict';
const $ = id => document.getElementById(id);
const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
const CSRF = <?= json_encode(csrfToken()) ?>;
const song = <?= json_encode($init, JSON_UNESCAPED_UNICODE) ?>;
let bpm = song.bpm || 84;

// 曲を「小節スロット」の並びに展開する
function buildSlots() {
  const slots = [];
  song.blocks.forEach((b, bi) => {
    if (b.type === 'lyrics') {
      b.lines.forEach((ln, li) => {
        for (let k = 0; k < ln.bars; k++) {
          slots.push({ kind: 'line', block: bi, line: li, first: k === 0, text: ln.text });
        }
      });
    } else {
      for (let k = 0; k < b.bars; k++) {
        slots.push({ kind: 'block', block: bi, type: b.type, total: b.bars, left: b.bars - k, first: k === 0 });
      }
    }
  });
  return slots;
}
const TYPE_LABEL = { intro: '前奏', interlude: '間奏' };
let slots = buildSlots();
const totalBars = slots.length;

const stageInner = $('stageInner');
let rowEls = [];
let displayRows = [];
function renderStage() {
  displayRows = [];
  song.blocks.forEach((b) => {
    if (b.type === 'lyrics') b.lines.forEach(ln => displayRows.push({ kind: 'line', text: ln.text }));
    else displayRows.push({ kind: 'block', type: b.type, bars: b.bars });
  });
  stageInner.innerHTML = '';
  rowEls = displayRows.map(row => {
    const el = document.createElement('div');
    if (row.kind === 'line') { el.className = 'pLine'; el.textContent = row.text; }
    else { el.className = 'pBlock'; el.textContent = '（' + TYPE_LABEL[row.type] + ' ' + row.bars + '小節）'; }
    stageInner.appendChild(el);
    return el;
  });
}

// 現在の小節 → 表示行インデックス
function rowIndexAt(barIdx) {
  const s = slots[barIdx];
  if (!s) return -1;
  let idx = 0;
  for (let bi = 0; bi < s.block; bi++) {
    const b = song.blocks[bi];
    idx += (b.type === 'lyrics') ? b.lines.length : 1;
  }
  if (song.blocks[s.block].type === 'lyrics') idx += s.line;
  return idx;
}

let cur = -1;
function paint() {
  const ri = cur >= 0 ? rowIndexAt(cur) : -1;
  rowEls.forEach((el, i) => {
    el.classList.toggle('now', i === ri);
    el.classList.toggle('next', i === ri + 1);
    if (el.classList.contains('pBlock')) {
      const row = displayRows[i];
      if (row && row.kind === 'block') {
        if (i === ri && cur >= 0) {
          const s = slots[cur];
          el.textContent = '（' + TYPE_LABEL[row.type] + ' あと' + s.left + '小節）';
        } else {
          el.textContent = '（' + TYPE_LABEL[row.type] + ' ' + row.bars + '小節）';
        }
      }
    }
  });
  if (ri >= 0 && rowEls[ri]) {
    const stage = stageInner.parentElement;
    const el = rowEls[ri];
    const y = el.offsetTop - stage.clientHeight / 2 + el.clientHeight / 2;
    stageInner.style.transform = 'translateY(' + (-Math.max(0, y)) + 'px)';
  } else {
    stageInner.style.transform = 'translateY(0px)';
  }
  $('posLabel').textContent = totalBars === 0 ? '' :
    (cur < 0 ? '全 ' + totalBars + ' 小節' : (cur + 1) + ' / ' + totalBars + ' 小節');
}

let playing = false;
let startCtxTime = 0, startBarFloat = 0, rafId = null;
let audioCtx = null;
function ensureCtx() { if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)(); if (audioCtx.state === 'suspended') audioCtx.resume(); }
function barFloatNow() { return startBarFloat + (audioCtx.currentTime - startCtxTime) / (240 / bpm); }
function tick() {
  if (!playing) return;
  const bf = barFloatNow();
  if (bf >= totalBars) { stopPlay(true); return; }
  const idx = Math.floor(bf);
  if (idx !== cur) { cur = idx; paint(); }
  rafId = requestAnimationFrame(tick);
}
function startPlay(fromBar) {
  if (totalBars === 0) return;
  ensureCtx();
  startCtxTime = audioCtx.currentTime + 0.06;
  startBarFloat = fromBar;
  cur = Math.floor(fromBar);
  playing = true;
  $('playBtn').textContent = '⏸ 一時停止';
  paint();
  tick();
  scheduleHide(1500);
}
// 再生中は操作部（上部・下部）を隠す。画面タップで再表示し、数秒でまた隠れる
const shell = document.querySelector('.playShell');
let hideTimer = null;
function hideUI() { if (playing) shell.classList.add('uiHide'); }
function scheduleHide(ms) { clearTimeout(hideTimer); hideTimer = setTimeout(hideUI, ms || 3500); }
function showUI() { shell.classList.remove('uiHide'); if (playing) scheduleHide(3500); }
document.querySelector('.stage').addEventListener('click', () => {
  if (shell.classList.contains('uiHide')) showUI();
  else if (playing) hideUI();
});
document.querySelector('.playBar').addEventListener('click', () => { if (playing) scheduleHide(3500); });

let resumeBar = 0;
function stopPlay(ended) {
  playing = false;
  clearTimeout(hideTimer);
  shell.classList.remove('uiHide');
  if (rafId) cancelAnimationFrame(rafId);
  $('playBtn').textContent = ended ? '▶ もう一度' : '▶ 再生';
  if (ended) { cur = totalBars - 1; resumeBar = 0; paint(); }
}
$('playBtn').addEventListener('click', () => {
  if (playing) {
    resumeBar = barFloatNow();
    stopPlay(false);
  } else {
    startPlay(resumeBar >= totalBars ? 0 : resumeBar);
  }
});
function seekBars(d) {
  let target = (playing ? barFloatNow() : resumeBar) + d;
  target = Math.max(0, Math.min(totalBars - 0.001, target));
  resumeBar = target;
  if (playing) { startCtxTime = audioCtx.currentTime + 0.03; startBarFloat = target; }
  cur = Math.floor(target);
  paint();
}
$('backBar').addEventListener('click', () => seekBars(-1));
$('fwdBar').addEventListener('click', () => seekBars(1));
$('toTop').addEventListener('click', () => {
  resumeBar = 0;
  if (playing) { startCtxTime = audioCtx.currentTime + 0.03; startBarFloat = 0; cur = 0; paint(); }
  else { cur = -1; $('playBtn').textContent = '▶ 再生'; paint(); }
});

let bpmSaveTimer = null;
function setBpm(v) {
  const wasPlaying = playing;
  const bf = wasPlaying ? barFloatNow() : 0;
  bpm = Math.max(40, Math.min(200, Math.round(v)));
  $('bpmVal').textContent = bpm;
  if (wasPlaying) { startBarFloat = bf; startCtxTime = audioCtx.currentTime + 0.02; }
  if (IS_ADMIN) {
    clearTimeout(bpmSaveTimer);
    bpmSaveTimer = setTimeout(() => {
      fetch('prompter_save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'bpm', csrf: CSRF, id: song.id, bpm })
      }).catch(() => {});
    }, 600);
  }
}
$('bpmDown').addEventListener('click', () => setBpm(bpm - 1));
$('bpmUp').addEventListener('click', () => setBpm(bpm + 1));

// 文字の大きさ（70%〜140%、5%刻み。この端末に覚える）
let fscale = parseFloat(localStorage.getItem('prompter_fscale') || '1');
if (isNaN(fscale)) fscale = 1;
fscale = Math.min(1.4, Math.max(0.7, fscale));
function applyFs() {
  document.querySelector('.playShell').style.setProperty('--fscale', fscale);
  $('fsVal').textContent = Math.round(fscale * 100) + '%';
  paint();
}
function stepFs(d) {
  fscale = Math.min(1.4, Math.max(0.7, Math.round((fscale + d) * 100) / 100));
  localStorage.setItem('prompter_fscale', String(fscale));
  applyFs();
}
$('fsDown').addEventListener('click', () => stepFs(-0.05));
$('fsUp').addEventListener('click', () => stepFs(0.05));

renderStage();
$('bpmVal').textContent = bpm;
cur = -1;
paint();
applyFs();

window.__play = { get cur() { return cur; }, get playing() { return playing; }, get totalBars() { return totalBars; }, startPlay, seekBars };
</script>
</body>
</html>
