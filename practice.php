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
  #stage { flex:1; display:flex; flex-direction:column; justify-content:center; align-items:center; padding:10px 4vw; text-align:center; min-height:0; }
  .pstage { display:none; width:100%; }
  .pstage.show { display:block; }
  .lt { display:inline-block; transition:transform .08s ease, color .08s ease; }
  .lt.vowel { color:#ff6b6b; }
  .lt.filler { color:#77809a; }
  .lt.on { color:#ffd166; transform:scale(1.22); }
  .lt.vowel.on { color:#ff6b6b; transform:scale(1.22); }
  .grp { white-space:nowrap; }
  .p1wrap { display:flex; flex-wrap:wrap; justify-content:center; }
  .p1line {
    flex:0 0 50%; display:flex; justify-content:center; gap:.9em; line-height:1.25;
    font-size:clamp(40px, 12.5vh, 130px); font-weight:700; letter-spacing:.04em; margin-top:2vh;
  }
  .p2line {
    display:flex; justify-content:center; align-items:baseline; gap:.7em; line-height:1.3;
    font-size:clamp(28px, 8.8vh, 92px); font-weight:700;
  }
  .p2line + .p2line { margin-top:2.6vh; }
  .p2line .sep { color:#77809a; font-size:.62em; }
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
  @media (orientation: portrait) {
    #playBtn { width:76px; height:76px; font-size:30px; }
    .p1line { flex:0 0 100%; font-size:clamp(30px, 9vw, 60px); }
    .p2line { flex-direction:column; align-items:center; gap:1.4vh; font-size:clamp(24px, 5.4vh, 42px); }
    .p2line + .p2line { margin-top:1.4vh; }
    .p2line .sep { display:none; }
  }
</style>
</head>
<body class="plain prac">
  <div class="pracHead">
    <a class="pracBack" href="index.php">← メニュー</a>
    <div class="pracTabs">
      <button class="pracTab" data-page="p1">Practice 1</button>
      <button class="pracTab" data-page="p2">Practice 2</button>
    </div>
  </div>

  <div id="stage">
    <div id="stageP1" class="pstage"><div class="p1wrap" id="p1wrap"></div></div>
    <div id="stageP2" class="pstage"></div>
  </div>

  <div id="status">▶ ボタンでスタート</div>

  <div id="controls">
    <button id="playBtn" aria-label="再生・停止">▶</button>
    <div class="ctl">
      <label>テンポ</label>
      <input type="range" id="tempo" min="50" max="160" step="1" value="80">
      <div class="val"><span id="tempoVal">80</span></div>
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
// メトロノームの「カチッ」という音（小節の頭は強く・高く）
function metroClick(accent, t) {
  const src = ctx.createBufferSource(); src.buffer = noiseBuf;
  src.playbackRate.value = 0.9 + Math.random() * 0.2;
  const bp = ctx.createBiquadFilter(); bp.type = 'bandpass';
  bp.frequency.value = accent ? 3400 : 2600; bp.Q.value = 1.4;
  const g = ctx.createGain();
  g.gain.setValueAtTime(accent ? 0.85 : 0.6, t);
  g.gain.exponentialRampToValueAtTime(0.0008, t + 0.045);
  src.connect(bp); bp.connect(g); g.connect(sessionGain);
  src.start(t); src.stop(t + 0.06);
  const o = ctx.createOscillator(); o.type = 'sine';
  o.frequency.setValueAtTime(accent ? 1900 : 1500, t);
  const g2 = ctx.createGain();
  g2.gain.setValueAtTime(accent ? 0.22 : 0.15, t);
  g2.gain.exponentialRampToValueAtTime(0.0008, t + 0.03);
  o.connect(g2); g2.connect(sessionGain);
  o.start(t); o.stop(t + 0.04);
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
P2_GROUPS.forEach((g, gi) => {
  if (gi % 3 === 0) {
    const line = document.createElement('div');
    line.className = 'p2line';
    line.id = 'p2line' + (gi / 3);
    stageP2.appendChild(line);
  }
  const line = $('p2line' + Math.floor(gi / 3));
  if (gi % 3 !== 0) {
    const sep = document.createElement('span');
    sep.className = 'sep'; sep.textContent = '|';
    line.appendChild(sep);
  }
  const grp = document.createElement('span');
  grp.className = 'grp';
  const singles = document.createElement('span');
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
    if (c !== prac.lastCount) { prac.lastCount = c; statusEl.textContent = 'カウント ' + c; }
  } else if (pos >= prac.totalEighths) {
    stopPractice(true);
    return;
  } else {
    if (prac.lastCount !== 0) {
      prac.lastCount = 0;
      statusEl.textContent = state.page === 'p1' ? 'Practice 1' : 'Practice 2';
    }
    const ev = prac.events.find(e => pos >= e.startE && pos < e.endE);
    const el = ev && !ev.filler ? ev.el : null;
    if (el !== prac.currentEl) {
      if (prac.currentEl) prac.currentEl.classList.remove('on');
      if (el) el.classList.add('on');
      prac.currentEl = el;
    }
  }
  requestAnimationFrame(pracLoop);
}
function stopPractice(finished) {
  if (pracTimer) { clearInterval(pracTimer); pracTimer = null; }
  if (prac && prac.currentEl) prac.currentEl.classList.remove('on');
  prac = null;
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
}
document.querySelectorAll('.pracTab').forEach(b => b.addEventListener('click', () => setPage(b.dataset.page)));
setPage(INITIAL_PAGE);

window.__prac = {
  get active() { return !!prac; },
  get page() { return state.page; },
  onText: () => { const el = document.querySelector('.lt.on'); return el ? el.textContent : ''; },
  totalEighths: () => state.page === 'p1' ? 64 : 144
};
</script>
</body>
</html>
