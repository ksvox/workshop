<?php
// 音素練習 ― Practice 1 / Practice 2（アルファベット練習）
// Practice 1 は「1文字＝4分音符、休符も4分音符、1グループ＝2小節・全8小節」に修正済み（2026-11-26）。
// メトロノームは一般的な「カチッ」という音に変更済み。
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
$initial = ((int)($_GET['p'] ?? 1) === 2) ? 'p2' : 'p1';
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
<title>音素練習｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
<style>
  body.prac { display:flex; flex-direction:column; height:100dvh; overflow:hidden; }
  .pracHead {
    flex:none; display:flex; align-items:center; gap:10px; padding:10px 16px 4px; flex-wrap:wrap;
  }
  .pracBack { color:#8fb4ff; text-decoration:none; font-size:14.5px; font-weight:700; border:1px solid #46506e; border-radius:999px; padding:6px 14px; }
  .pracTabs { display:flex; gap:8px; margin-left:auto; }
  .pracTab {
    border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer;
    border-radius:999px; padding:8px 18px; font-size:16px; font-weight:700; font-family:inherit;
  }
  .pracTab.on { background:#ffd166; color:#141824; border-color:#ffd166; }
  .pracVideoBtn { border-color:#e0665f; background:rgba(196,48,43,.18); color:#ffd9d6; }
  /* 復習動画の埋め込みプレーヤー（アプリの中で動画だけを大きく見せる） */
  #ytOverlay { display:none; position:fixed; inset:0; z-index:60; background:#000; flex-direction:column; }
  #ytOverlay.show { display:flex; }
  #ytFrame { flex:1; width:100%; border:0; }
  .ytBar { flex:none; display:flex; align-items:center; gap:12px; padding:10px 12px calc(10px + env(safe-area-inset-bottom)); background:rgba(16,20,32,.97); }
  .ytBar a { color:#8fb4ff; font-size:14.5px; flex:1; }
  .ytCloseBtn { border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer; border-radius:10px; padding:10px 16px; font-size:15px; font-weight:700; font-family:inherit; }
  #stage { flex:1; overflow-y:auto; padding:0; text-align:center; min-height:0; scroll-behavior:smooth; }
  .pstage { display:none; width:100%; padding:1vh 2vw 8vh; }
  .pstage.show { display:block; }
  .lt { display:inline-block; transition:transform .08s ease, color .08s ease; }
  .lt.vowel { color:#ff6b6b; }
  .lt.filler { color:#77809a; }
  .lt.on { color:#ffd166; transform:scale(1.22); }
  .lt.vowel.on { color:#ff6b6b; transform:scale(1.22); }
  .grp { white-space:nowrap; }
  .p1wrap { display:block; }
  .p1line {
    display:flex; justify-content:center; line-height:1.3; padding:3vh 0;
    font-size:calc(clamp(60px, min(24vh, 17vw), 300px) * var(--pScale, 1)); font-weight:700; letter-spacing:.04em;
  }
  .p2line {
    display:flex; justify-content:center; align-items:baseline; gap:.7em; line-height:1.3;
    font-size:calc(clamp(60px, min(25vh, 17vw), 320px) * var(--pScale, 1)); font-weight:700; padding:2.6vh 0;
  }
  .pracHead, #controls { transition:opacity .35s ease; }
  /* 再生中は操作部分を画面の枠から外し、表示エリアを全画面にする（タップで浮かび上がる） */
  body.playing .pracHead { position:fixed; top:0; left:0; right:0; z-index:30; background:rgba(20,24,40,.88); }
  body.playing #controls { position:fixed; bottom:0; left:0; right:0; z-index:30; }
  body.playing #status { display:none; }
  body.playing .pracHead, body.playing #controls { opacity:0; pointer-events:none; }
  body.playing.uiShow .pracHead, body.playing.uiShow #controls { opacity:1; pointer-events:auto; }
  .p2line .chunk { margin-left:.55em; }
  #status { flex:none; text-align:center; font-size:clamp(14px, 2vw, 19px); color:#9aa3b8; padding:2px 10px 8px; min-height:1.5em; letter-spacing:.12em; }
  #controls {
    flex:none; background:#1d2334; border-top:1px solid #2c3550;
    padding:14px 18px calc(14px + env(safe-area-inset-bottom));
    display:flex; flex-wrap:wrap; gap:14px 26px; align-items:center; justify-content:center;
  }
  #playBtn {
    width:64px; height:64px; border-radius:50%; border:none; cursor:pointer;
    background:#ffd166; color:#141824; font-size:26px; line-height:1;
    display:flex; align-items:center; justify-content:center;
    box-shadow:0 4px 14px rgba(0,0,0,.45);
  }
  #playBtn:active { transform:scale(.96); }
  .ctl { display:flex; align-items:center; gap:10px; }
  .ctl label { font-size:14px; color:#9aa3b8; white-space:nowrap; }
  .ctl .val { font-size:20px; font-weight:700; min-width:3.2em; text-align:center; }
  input[type=range] { width:min(38vw, 260px); accent-color:#ffd166; height:34px; }
  .miniBtn {
    border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer;
    border-radius:10px; width:44px; height:44px; font-size:22px; font-weight:700; font-family:inherit;
  }
  /* カウントダウン（予備拍に合わせて大きな数字を中央に出す） */
  #countOverlay { position:fixed; inset:0; display:none; align-items:center; justify-content:center; z-index:40; pointer-events:none; }
  #countOverlay.show { display:flex; }
  #countNum { font-size:clamp(150px, 38vmin, 340px); font-weight:800; color:#ffd166; line-height:1; text-shadow:0 0 34px rgba(255,209,102,.45); }
  @media (orientation: portrait) {
    #playBtn { width:76px; height:76px; font-size:30px; }
    .p1line { font-size:calc(clamp(50px, 18vw, 135px) * var(--pScale, 1)); }
    .p2line { font-size:calc(clamp(52px, 18vw, 140px) * var(--pScale, 1)); }
  }
</style>
</head>
<body class="plain prac">
  <div class="pracHead">
    <a class="pracBack" href="index.php">← メニュー</a>
    <div class="pracTabs">
      <button class="pracTab" data-page="p1">Practice 1</button>
      <button class="pracTab" data-page="p2">Practice 2</button>
      <button class="pracTab pracVideoBtn" id="videoBtn" type="button">▶ 復習動画</button>
    </div>
  </div>

  <div id="stage">
    <div id="stageP1" class="pstage"><div class="p1wrap" id="p1wrap"></div></div>
    <div id="stageP2" class="pstage"></div>
  </div>

  <div id="countOverlay"><span id="countNum"></span></div>

  <div id="status">▶ ボタンでスタート</div>

  <div id="controls">
    <button id="playBtn" aria-label="再生・停止">▶</button>
    <div class="ctl">
      <label>テンポ</label>
      <input type="range" id="tempo" min="50" max="160" step="1" value="80">
      <div class="val"><span id="tempoVal">80</span></div>
    </div>
    <div class="ctl">
      <label>文字</label>
      <button type="button" id="fontMinus" class="miniBtn">−</button>
      <div class="val"><span id="fontVal">100%</span></div>
      <button type="button" id="fontPlus" class="miniBtn">＋</button>
    </div>
  </div>

  <div id="ytOverlay">
    <iframe id="ytFrame" title="復習動画" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
    <div class="ytBar">
      <a href="https://youtu.be/Ns-iZUgY86g?t=267" target="_blank" rel="noopener">うまく再生できない時は、こちら（YouTubeで開く）</a>
      <button type="button" class="ytCloseBtn" id="ytClose">✕ 閉じる</button>
    </div>
  </div>

<script>
'use strict';
const $ = id => document.getElementById(id);
const INITIAL_PAGE = <?= json_encode($initial) ?>;

/* ================= 音の道具 ================= */
let ctx = null, master = null, sessionGain = null, noiseBuf = null;
function initAudio() {
  if (ctx) return;
  ctx = new (window.AudioContext || window.webkitAudioContext)();
  master = ctx.createGain(); master.gain.value = 0.9;
  const comp = ctx.createDynamicsCompressor();
  comp.threshold.value = -18; comp.ratio.value = 6;
  master.connect(comp); comp.connect(ctx.destination);
  noiseBuf = ctx.createBuffer(1, ctx.sampleRate * 0.5, ctx.sampleRate);
  const nd = noiseBuf.getChannelData(0);
  for (let i = 0; i < nd.length; i++) nd[i] = Math.random() * 2 - 1;
}
// メトロノームの音（電子音：小節の頭は高く。単体メトロノームと同音・2026-11-28変更）
function metroClick(accent, t) {
  const o = ctx.createOscillator(); o.type = 'square';
  o.frequency.value = accent ? 1568 : 1046;
  const g = ctx.createGain();
  g.gain.setValueAtTime(accent ? 0.3 : 0.22, t);
  g.gain.exponentialRampToValueAtTime(0.0008, t + 0.06);
  o.connect(g); g.connect(sessionGain);
  o.start(t); o.stop(t + 0.07);
}

/* ================= アルファベット練習 ================= */
const P1_GROUPS = ['ABCDEFG', 'HIJKLMN', 'OPQRSTU', 'VWXYZAB'];
const P2_GROUPS = [['A','B','C'],['D','E','F'],['G','H','I'],['J','K','L'],['M','N','O'],['P','Q','R'],['S','T','U'],['V','W','X'],['Y','Z','A']];
const VOWELS = 'AEIOU';
const stageP1 = $('stageP1'), stageP2 = $('stageP2'), statusEl = $('status');

function letterSpan(ch, cls) {
  const s = document.createElement('span');
  s.className = 'lt' + (cls || '');
  s.textContent = ch;
  return s;
}
// Practice 1：1グループ＝1行で作り、横長では2グループずつ2行、縦長では1グループ1行（＝2小節ごと）に並ぶ
P1_GROUPS.forEach((g, gi) => {
  const line = document.createElement('div');
  line.className = 'p1line';
  const grp = document.createElement('span');
  grp.className = 'grp';
  [...g].forEach((ch, k) => {
    const isFiller = gi === 3 && k >= 5; // 最後の AB は数合わせ（灰色・光らない）
    grp.appendChild(letterSpan(ch, isFiller ? ' filler' : (VOWELS.includes(ch) ? ' vowel' : '')));
  });
  line.appendChild(grp);
  $('p1wrap').appendChild(line);
});
// Practice 2：3文字を1つずつ（4分）＋休符（4分）＋一呼吸でまとめて（8分・8分・4分）＋休符×2。1グループ＝2小節 ×9
// 表示は1グループ＝1行で9行に並べ、再生に合わせて1行ずつ上へ送る（2026-11-27、先生の指定）
P2_GROUPS.forEach((g, gi) => {
  const line = document.createElement('div');
  line.className = 'p2line';
  line.id = 'p2line' + gi;
  stageP2.appendChild(line);
  const grp = document.createElement('span');
  grp.className = 'grp';
  const singles = document.createElement('span');
  singles.className = 'singles';
  g.forEach((ch, k) => {
    if (k) singles.appendChild(document.createTextNode(' '));
    singles.appendChild(letterSpan(ch, VOWELS.includes(ch) ? ' vowel' : ''));
  });
  const chunk = document.createElement('span');
  chunk.className = 'chunk';
  g.forEach(ch => chunk.appendChild(letterSpan(ch, VOWELS.includes(ch) ? ' vowel' : '')));
  grp.appendChild(singles);
  grp.appendChild(chunk);
  line.appendChild(grp);
});

// Practice 1（修正版）：1文字＝4分音符（2拍分）、休符も4分音符。
// 1グループ＝7文字＋休符＝8拍＝2小節、全4グループ＝32拍＝8小節。単位は8分音符。
function buildP1Events() {
  const evs = [];
  stageP1.querySelectorAll('.lt').forEach((el, i) => {
    const g = Math.floor(i / 7), k = i % 7;
    const startE = (g * 8 + k) * 2;
    evs.push({ startE, endE: startE + 2, el, filler: el.classList.contains('filler') });
  });
  return evs;
}
function buildP2Events() {
  const evs = [];
  const spans = [[8, 9], [9, 10], [10, 12]]; // まとめて読む部分：8分・8分・4分
  stageP2.querySelectorAll('.grp').forEach((grp, g) => {
    const base = g * 16;
    grp.querySelectorAll('.singles .lt').forEach((el, k) => {
      evs.push({ startE: base + k * 2, endE: base + k * 2 + 2, el, filler: false });
    });
    grp.querySelectorAll('.chunk .lt').forEach((el, k) => {
      evs.push({ startE: base + spans[k][0], endE: base + spans[k][1], el, filler: false });
    });
  });
  return evs;
}

let prac = null, pracTimer = null;
const pageTempo = { p1: 80, p2: 80 };
const state = { page: INITIAL_PAGE, bpm: pageTempo[INITIAL_PAGE] };

/* ================= 再生中は操作部分を消す（タップで浮かび上がり、4秒でまた消える） ================= */
let uiHideTimer = null;
function showUI() {
  if (!prac) return;
  document.body.classList.add('uiShow');
  if (uiHideTimer) clearTimeout(uiHideTimer);
  uiHideTimer = setTimeout(() => document.body.classList.remove('uiShow'), 4000);
}
document.addEventListener('pointerdown', () => { if (prac) showUI(); });
document.addEventListener('input', () => { if (prac) showUI(); });

// 再生中、今の行が常に見えるようステージを滑らかに送る
function scrollToLine(el) {
  const line = el.closest('.p1line, .p2line');
  if (!line) return;
  const stage = $('stage');
  const y = stage.scrollTop + (line.getBoundingClientRect().top - stage.getBoundingClientRect().top) - stage.clientHeight * 0.28;
  stage.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
}

function startPractice() {
  initAudio();
  if (ctx.state === 'suspended') ctx.resume();
  sessionGain = ctx.createGain(); sessionGain.gain.value = 1; sessionGain.connect(master);
  const beat = 60 / state.bpm;
  const events = state.page === 'p1' ? buildP1Events() : buildP2Events();
  const totalEighths = state.page === 'p1' ? 64 : 144;
  const startTime = ctx.currentTime + 0.1 + beat * 4; // 4カウントの予備拍の後に始まる
  for (let k = 0; k < 4; k++) metroClick(false, startTime - beat * (4 - k));
  prac = {
    startTime, eighthDur: beat / 2, events, totalEighths,
    totalBeats: totalEighths / 2, nextClickBeat: 0, nextClickTime: startTime,
    currentEl: null, lastCount: -1
  };
  $('playBtn').textContent = '■';
  statusEl.textContent = 'カウント 4';
  document.body.classList.add('playing');
  document.body.classList.remove('uiShow');
  $('stage').scrollTo({ top: 0 });
  pracTimer = setInterval(pracTick, 25);
  requestAnimationFrame(pracLoop);
}
function pracTick() {
  if (!prac) return;
  const beat = 60 / state.bpm;
  while (prac.nextClickBeat < prac.totalBeats && prac.nextClickTime < ctx.currentTime + 0.18) {
    metroClick(prac.nextClickBeat % 4 === 0, prac.nextClickTime);
    prac.nextClickBeat++;
    prac.nextClickTime += beat;
  }
}
function pracLoop() {
  if (!prac) return;
  const pos = (ctx.currentTime - prac.startTime) / prac.eighthDur;
  if (pos < 0) {
    const c = Math.ceil(-pos / 2);
    if (c !== prac.lastCount) {
      prac.lastCount = c;
      statusEl.textContent = 'カウント ' + c;
      $('countNum').textContent = ({ 1: '①', 2: '②', 3: '③', 4: '④' })[c] || '';
      $('countOverlay').classList.add('show');
    }
  } else if (pos >= prac.totalEighths) {
    stopPractice(true);
    return;
  } else {
    if (prac.lastCount !== 0) {
      prac.lastCount = 0;
      statusEl.textContent = state.page === 'p1' ? 'Practice 1' : 'Practice 2';
      $('countOverlay').classList.remove('show');
    }
    const ev = prac.events.find(e => pos >= e.startE && pos < e.endE);
    const el = ev && !ev.filler ? ev.el : null;
    if (el !== prac.currentEl) {
      if (prac.currentEl) prac.currentEl.classList.remove('on');
      if (el) { el.classList.add('on'); scrollToLine(el); }
      prac.currentEl = el;
    }
  }
  requestAnimationFrame(pracLoop);
}
function stopPractice(finished) {
  if (uiHideTimer) { clearTimeout(uiHideTimer); uiHideTimer = null; }
  document.body.classList.remove('playing', 'uiShow');
  if (pracTimer) { clearInterval(pracTimer); pracTimer = null; }
  if (prac && prac.currentEl) prac.currentEl.classList.remove('on');
  prac = null;
  $('countOverlay').classList.remove('show');
  if (sessionGain) {
    const g = sessionGain, t = ctx.currentTime;
    g.gain.cancelScheduledValues(t);
    g.gain.setValueAtTime(g.gain.value, t);
    g.gain.linearRampToValueAtTime(0, t + 0.09);
    setTimeout(() => { try { g.disconnect(); } catch (e) {} }, 200);
    sessionGain = null;
  }
  $('playBtn').textContent = '▶';
  statusEl.textContent = finished ? 'おつかれさまでした' : '▶ ボタンでスタート';
}
/* 文字の大きさ（プロンプターと同じ操作。70〜140%、端末に覚える） */
let fontScale = parseFloat(localStorage.getItem('practiceFontScale') || '1');
if (!(fontScale >= 0.7 && fontScale <= 1.4)) fontScale = 1;
function applyFont() {
  document.documentElement.style.setProperty('--pScale', fontScale);
  $('fontVal').textContent = Math.round(fontScale * 100) + '%';
  localStorage.setItem('practiceFontScale', String(fontScale));
}
$('fontMinus').addEventListener('click', () => { fontScale = Math.max(0.7, Math.round((fontScale - 0.05) * 100) / 100); applyFont(); });
$('fontPlus').addEventListener('click', () => { fontScale = Math.min(1.4, Math.round((fontScale + 0.05) * 100) / 100); applyFont(); });
applyFont();

$('playBtn').addEventListener('click', () => { if (prac) stopPractice(false); else startPractice(); });
$('tempo').addEventListener('input', e => {
  state.bpm = parseInt(e.target.value, 10);
  pageTempo[state.page] = state.bpm;
  $('tempoVal').textContent = state.bpm;
});
function setPage(p) {
  if (prac) stopPractice(false);
  state.page = p;
  document.querySelectorAll('.pracTab').forEach(b => b.classList.toggle('on', b.dataset.page === p));
  stageP1.classList.toggle('show', p === 'p1');
  stageP2.classList.toggle('show', p === 'p2');
  state.bpm = pageTempo[p];
  $('tempo').value = state.bpm;
  $('tempoVal').textContent = state.bpm;
  statusEl.textContent = '▶ ボタンでスタート';
  $('stage').scrollTop = 0;
}
document.querySelectorAll('.pracTab[data-page]').forEach(b => b.addEventListener('click', () => setPage(b.dataset.page)));
setPage(INITIAL_PAGE);

/* 復習動画（先生指定のYouTube動画を、4分27秒のところからアプリ内で開く） */
$('videoBtn').addEventListener('click', () => {
  if (prac) stopPractice(false);
  $('ytFrame').src = 'https://www.youtube.com/embed/Ns-iZUgY86g?si=P7uSWns1BP5Q0IUe&start=267';
  $('ytOverlay').classList.add('show');
});
$('ytClose').addEventListener('click', () => {
  $('ytOverlay').classList.remove('show');
  $('ytFrame').src = '';
});

window.__prac = {
  get active() { return !!prac; },
  get page() { return state.page; },
  onText: () => { const el = document.querySelector('.lt.on'); return el ? el.textContent : ''; },
  totalEighths: () => state.page === 'p1' ? 64 : 144
};
</script>
<script>document.addEventListener('click',function(e){var a=e.target.closest('a');if(!a||!a.href||a.target)return;var u=new URL(a.href,location.href);if(u.origin!==location.origin)return;if(u.pathname===location.pathname&&u.hash)return;if(u.href===location.href)return;e.preventDefault();location.href=a.href;},true);</script>
</body>
</html>
