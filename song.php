<?php
// 基礎練習 ― 聖者の行進（試作13号の歌ページを土台へ組み込み、2026-11-26）
// 仕様の正本は試作の確定事項：1行＝2小節・コーラス8小節、イントロ4小節（後半2フレーズのメロディ）、
// ドンカマは最終小節の拍頭に3回、追っかけはメロディそのもの、伴奏はスイングなしのブラスバンド風。
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<title>基礎練習（聖者の行進）｜英語で歌おう！練習アプリ</title>
<link rel="stylesheet" href="style.css">
<style>
  body.song { display:flex; flex-direction:column; height:100dvh; overflow:hidden; }
  .songHead { flex:none; display:flex; align-items:center; gap:10px; padding:10px 16px 4px; }
  .songBack { color:#8fb4ff; text-decoration:none; font-size:14.5px; font-weight:700; border:1px solid #46506e; border-radius:999px; padding:6px 14px; }
  .songHeadTitle { color:#9aa3b8; font-size:14.5px; letter-spacing:.08em; }
  #stage { flex:1; display:flex; flex-direction:column; justify-content:center; align-items:center; padding:10px 4vw; text-align:center; min-height:0; }
  #titleBox .songName { font-size:clamp(48px, 16vh, 140px); font-weight:700; letter-spacing:.06em; }
  #titleBox .songEn { font-size:clamp(18px, 3.4vw, 40px); color:#c8cede; margin-top:10px; font-style:italic; }
  #titleBox .introMark { margin-top:26px; font-size:clamp(15px, 2.4vw, 26px); color:#ffd166; letter-spacing:.3em; }
  #lyricBox { width:100%; display:none; }
  .lineNow { font-size:clamp(36px, 11vh, 110px); font-weight:600; line-height:1.35; min-height:1.35em; }
  .lineNext { font-size:clamp(26px, 8.5vh, 84px); font-weight:600; line-height:1.35; min-height:1.35em; opacity:.45; margin-top:3vh; }
  .rise { animation:rise .45s ease; }
  @keyframes rise { from { transform:translateY(26px); opacity:.25; } to { transform:translateY(0); opacity:1; } }
  .lineNext.rise { animation-name:riseNext; }
  @keyframes riseNext { from { transform:translateY(26px); opacity:.1; } to { transform:translateY(0); opacity:.45; } }
  .cw { color:#ff6b6b; }
  .cw b, .lineNow b, .lineNext b, .lrow b { font-weight:900; }
  .lk { text-decoration-line:underline; text-decoration-style:wavy; text-decoration-color:#ffd166; text-decoration-thickness:3px; text-underline-offset:10px; }
  #lyricAll { display:none; width:100%; max-width:1250px; flex-direction:column; gap:2.4vh; margin:0 auto; }
  body.lyricsOnly #lyricAll { display:flex; }
  body.lyricsOnly #titleBox, body.lyricsOnly #lyricBox { display:none !important; }
  .lrow { font-size:clamp(30px, 5.8vh, 60px); font-weight:600; line-height:1.4; text-align:left; opacity:.38; padding:.08em .3em .08em .5em; border-left:6px solid transparent; transition:opacity .3s; }
  .lrow .no { color:#77809a; font-size:.6em; margin-right:.7em; }
  .lrow.cur { opacity:1; border-left-color:#ffd166; }
  #lyricAll.idle .lrow { opacity:1; }
  #status { flex:none; text-align:center; font-size:clamp(13px, 2vw, 19px); color:#9aa3b8; padding:2px 10px 8px; min-height:1.5em; letter-spacing:.12em; }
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
  .ctl.wide { flex:1 1 100%; }
  .ctl.wide input[type="range"] { flex:1; }
  .ctl label { font-size:14px; color:#9aa3b8; white-space:nowrap; }
  .ctl .val { font-size:20px; font-weight:700; min-width:3.2em; text-align:center; }
  input[type=range] { width:min(38vw, 260px); accent-color:#ffd166; height:34px; }
  .keyBtns { display:flex; gap:8px; align-items:center; }
  .kbtn {
    border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer;
    border-radius:10px; padding:10px 14px; font-size:17px; font-weight:700; min-width:52px; font-family:inherit;
  }
  .kbtn.on { background:#ffd166; color:#141824; border-color:#ffd166; }
  .kbtn:active { transform:scale(.95); }
  #note { width:100%; text-align:center; font-size:12.5px; color:#77809a; margin-top:2px; }
  @media (orientation: portrait) {
    .lineNow { font-size:clamp(28px, 8.6vw, 54px); }
    .lineNext { font-size:clamp(22px, 6.8vw, 42px); margin-top:3vh; }
    #titleBox .songName { font-size:clamp(40px, 11vw, 80px); }
    #playBtn { width:76px; height:76px; font-size:30px; }
    .lrow { font-size:clamp(20px, 6.2vw, 38px); }
  }
</style>
</head>
<body class="plain song">
  <div class="songHead">
    <a class="songBack" href="index.php">← メニュー</a>
    <span class="songHeadTitle">基礎練習</span>
  </div>

  <div id="stage">
    <div id="titleBox">
      <div class="songName">聖者の行進</div>
      <div class="songEn">When the Saints Go Marching In</div>
      <div class="introMark" id="introMark"></div>
    </div>
    <div id="lyricBox">
      <div class="lineNow" id="lineNow"></div>
      <div class="lineNext" id="lineNext"></div>
    </div>
    <div id="lyricAll"></div>
  </div>

  <div id="status">▶ ボタンでスタート</div>

  <div id="controls">
    <div class="ctl wide">
      <label>戻す・送る</label>
      <input type="range" id="seek" min="0" max="12" step="1" value="0">
      <div class="val" id="seekVal">はじめから</div>
    </div>

    <button id="playBtn" aria-label="再生・停止">▶</button>

    <div class="ctl">
      <label>テンポ</label>
      <input type="range" id="tempo" min="70" max="120" step="1" value="84">
      <div class="val"><span id="tempoVal">84</span></div>
    </div>

    <div class="ctl">
      <label>キー</label>
      <div class="keyBtns">
        <button class="kbtn" id="keyMinus">−</button>
        <button class="kbtn" id="keyG">G</button>
        <button class="kbtn" id="keyC">C</button>
        <button class="kbtn" id="keyPlus">＋</button>
      </div>
      <div class="val" id="keyVal">G</div>
    </div>

    <div class="ctl">
      <button class="kbtn" id="lyricBtn">歌詞のみ</button>
    </div>

    <div id="note">テンポとキーは、次の小節から変わります　／　歌詞の色分け： <span style="color:#ff6b6b">赤＝内容語</span>、太字＝アクセント、<span style="text-decoration:underline wavy #ffd166 2px; text-underline-offset:4px;">波線＝リンキング</span>（下書き）</div>
  </div>

<script>
'use strict';
/* ================= 基本データ ================= */
// 歌詞（先生指定の原文どおり）。マークアップは下書き。
const LINES = [
  'Oh, <span class="lk">when the</span> <span class="cw"><b>saints</b></span> go <span class="lk"><span class="cw"><b>march</b>ing</span> in</span>',
  'Oh, <span class="lk">when the</span> <span class="cw"><b>saints</b></span> go <span class="lk"><span class="cw"><b>march</b>ing</span> in</span>',
  'Oh, <span class="lk"><span class="cw"><b>Lord</b></span>, I</span> <span class="cw"><b>wan</b>na</span> <span class="lk">be in that</span> <span class="cw"><b>num</b>ber</span>',
  '<span class="lk">When the</span> <span class="cw"><b>saints</b></span> go <span class="lk"><span class="cw"><b>march</b>ing</span> in</span>'
];
// コード進行（度数）。1行＝2小節。イントロ4小節＋コーラス8小節＝全12小節。
const INTRO_CHORDS  = ['I','IV','I','I'];
const CHORUS_CHORDS = ['I','I', 'I','V', 'I','IV', 'V','I'];
const ALL_CHORDS = INTRO_CHORDS.concat(CHORUS_CHORDS);
const DEGREE_OFF = { I:0, IV:5, V:7 };
const KEY_NAMES = ['C','D♭','D','E♭','E','F','G♭','G','A♭','A','B♭','B'];
const EIGHTH = 0.5;

// イントロのメロディ：先生が階名で指定した正本
// 先生の階名は「キーGの音高を、キーCの階名（音名）で伝えた」もの（例：シシラ＝音名 B B A）。
// キーGの階名に直すと標準のメロディになる：
// 「-ミミレ | ド--ドミ-ソ- | ソファ-ーミファ | ソ-ミ-ド-レ- | ドー（-ミミレ）」
// 最終小節の（ミミレ）は歌い出しの合図で、音は出さない。
const DEG_SEMI = { 1:0, 2:2, 3:4, 4:5, 5:7, 6:9, 7:11 };
const MELODY_PICKUP = [
  { at: -1.5, deg: 3, dur: 0.45 },
  { at: -1.0, deg: 3, dur: 0.45 },
  { at: -0.5, deg: 2, dur: 0.45 }
];
const MELODY_BARS = [
  [ { at: 0, deg: 1, dur: 1.5 }, { at: 1.5, deg: 1, dur: 0.5 }, { at: 2, deg: 3, dur: 1.0 }, { at: 3, deg: 5, dur: 1.0 } ],
  [ { at: 0, deg: 5, dur: 0.5 }, { at: 0.5, deg: 4, dur: 1.5 }, { at: 2, deg: 3, dur: 0.5 }, { at: 2.5, deg: 4, dur: 1.5 } ],
  [ { at: 0, deg: 5, dur: 1.0 }, { at: 1, deg: 3, dur: 1.0 }, { at: 2, deg: 1, dur: 1.0 }, { at: 3, deg: 2, dur: 1.0 } ],
  [ { at: 0, deg: 1, dur: 2.5 } ]
];
// 追っかけメロディ：メロディそのもの（ド・ミ・ファ・ソ）を単音楽器が人の代わりに追う
const CHASE_FIG = [
  { at: 0.5, deg: 1, dur: 0.45 },
  { at: 1.0, deg: 3, dur: 0.45 },
  { at: 1.5, deg: 4, dur: 0.45 },
  { at: 2.0, deg: 5, dur: 1.9 }
];
const CHASE_BARS = { 4: CHASE_FIG, 5: CHASE_FIG };
const LINE_PICKUP_BARS = [5, 7, 9];
const LINE_PICKUP_BEAT = 2 + EIGHTH;

const state = {
  bpm: 84,
  keyPc: 7, // G
  playing: false,
  seekBar: 0,
  bar: -1,
  line: -1,
  melodyCount: 0,
  countHits: 0,
  chaseCount: 0
};
function keyShift() { return ((state.keyPc - 7 + 18) % 12) - 6; }

/* ================= 音の道具（ブラスバンド風） ================= */
let ctx = null, master = null, analyser = null, verb = null, sessionGain = null;
let noiseBuf = null;

function initAudio() {
  if (ctx) return;
  ctx = new (window.AudioContext || window.webkitAudioContext)();
  master = ctx.createGain(); master.gain.value = 0.9;
  const comp = ctx.createDynamicsCompressor();
  comp.threshold.value = -18; comp.ratio.value = 6;
  analyser = ctx.createAnalyser(); analyser.fftSize = 2048;
  master.connect(comp); comp.connect(analyser); analyser.connect(ctx.destination);
  const len = Math.floor(ctx.sampleRate * 1.4);
  const imp = ctx.createBuffer(2, len, ctx.sampleRate);
  for (let ch = 0; ch < 2; ch++) {
    const d = imp.getChannelData(ch);
    for (let i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 2.6);
  }
  verb = ctx.createConvolver(); verb.buffer = imp;
  const verbGain = ctx.createGain(); verbGain.gain.value = 0.14;
  verb.connect(verbGain); verbGain.connect(master);
  noiseBuf = ctx.createBuffer(1, ctx.sampleRate * 0.5, ctx.sampleRate);
  const nd = noiseBuf.getChannelData(0);
  for (let i = 0; i < nd.length; i++) nd[i] = Math.random() * 2 - 1;
}
function midiHz(m) { return 440 * Math.pow(2, (m - 69) / 12); }

function brassNote(midi, t, dur, vel) {
  const f = midiHz(midi);
  const g = ctx.createGain();
  g.gain.setValueAtTime(0, t);
  g.gain.linearRampToValueAtTime(vel, t + 0.035);
  g.gain.setValueAtTime(vel * 0.78, t + Math.max(0.04, dur - 0.06));
  g.gain.linearRampToValueAtTime(0.0008, t + dur);
  const flt = ctx.createBiquadFilter(); flt.type = 'lowpass'; flt.Q.value = 1.2;
  flt.frequency.setValueAtTime(750, t);
  flt.frequency.linearRampToValueAtTime(2700, t + 0.05);
  flt.frequency.exponentialRampToValueAtTime(1300, t + dur);
  [-5, 4].forEach(cents => {
    const o = ctx.createOscillator(); o.type = 'sawtooth';
    o.frequency.value = f; o.detune.value = cents;
    o.connect(flt); o.start(t); o.stop(t + dur + 0.05);
  });
  flt.connect(g); g.connect(sessionGain); g.connect(verb);
}
// 単音楽器（サックス）の1音：オシレーター1つだけ。倍音は足さない。
function saxNote(midi, t, dur, vel) {
  const f = midiHz(midi);
  const g = ctx.createGain();
  g.gain.setValueAtTime(0, t);
  g.gain.linearRampToValueAtTime(vel, t + 0.06);
  g.gain.setValueAtTime(vel * 0.85, t + Math.max(0.07, dur - 0.07));
  g.gain.linearRampToValueAtTime(0.0008, t + dur);
  const flt = ctx.createBiquadFilter(); flt.type = 'lowpass'; flt.frequency.value = 1500; flt.Q.value = 0.4;
  const o = ctx.createOscillator(); o.type = 'sawtooth'; o.frequency.value = f;
  o.connect(flt); flt.connect(g); g.connect(sessionGain); g.connect(verb);
  o.start(t); o.stop(t + dur + 0.05);
}
function brassChord(deg, rootMidi, t, dur, vel) {
  const offs = deg === 'V' ? [0, 4, 10, 12] : [0, 4, 7, 12];
  offs.forEach(o => brassNote(rootMidi + o, t, dur, vel));
}
function tubaNote(midi, t, dur, vel) {
  const f = midiHz(midi);
  const g = ctx.createGain();
  g.gain.setValueAtTime(0, t);
  g.gain.linearRampToValueAtTime(vel, t + 0.014);
  g.gain.exponentialRampToValueAtTime(vel * 0.5, t + dur * 0.55);
  g.gain.exponentialRampToValueAtTime(0.0008, t + dur);
  const o1 = ctx.createOscillator(); o1.type = 'sine'; o1.frequency.value = f;
  const o2 = ctx.createOscillator(); o2.type = 'triangle'; o2.frequency.value = f;
  const g2 = ctx.createGain(); g2.gain.value = 0.45;
  const flt = ctx.createBiquadFilter(); flt.type = 'lowpass'; flt.frequency.value = 620;
  o1.connect(flt); o2.connect(g2); g2.connect(flt); flt.connect(g); g.connect(sessionGain);
  o1.start(t); o2.start(t); o1.stop(t + dur + 0.05); o2.stop(t + dur + 0.05);
}
function kick(t) {
  const o = ctx.createOscillator(); o.type = 'sine';
  o.frequency.setValueAtTime(120, t);
  o.frequency.exponentialRampToValueAtTime(50, t + 0.09);
  const g = ctx.createGain();
  g.gain.setValueAtTime(0.30, t);
  g.gain.exponentialRampToValueAtTime(0.0008, t + 0.12);
  o.connect(g); g.connect(sessionGain);
  o.start(t); o.stop(t + 0.14);
}
function snareHit(t, vel) {
  const src = ctx.createBufferSource(); src.buffer = noiseBuf;
  const bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.frequency.value = 1900; bp.Q.value = 0.8;
  const g = ctx.createGain();
  g.gain.setValueAtTime(vel, t);
  g.gain.exponentialRampToValueAtTime(0.0008, t + 0.09);
  src.connect(bp); bp.connect(g); g.connect(sessionGain);
  src.start(t); src.stop(t + 0.1);
  const o = ctx.createOscillator(); o.type = 'triangle'; o.frequency.value = 195;
  const g2 = ctx.createGain();
  g2.gain.setValueAtTime(vel * 0.5, t);
  g2.gain.exponentialRampToValueAtTime(0.0008, t + 0.05);
  o.connect(g2); g2.connect(sessionGain);
  o.start(t); o.stop(t + 0.06);
}
// カウント（ドンカマ）用の音
function countHit(t, accent) {
  const o = ctx.createOscillator(); o.type = 'square';
  o.frequency.setValueAtTime(accent ? 2100 : 1750, t);
  o.frequency.exponentialRampToValueAtTime(1200, t + 0.03);
  const flt = ctx.createBiquadFilter(); flt.type = 'bandpass'; flt.frequency.value = 1900; flt.Q.value = 1.1;
  const g = ctx.createGain();
  g.gain.setValueAtTime(accent ? 0.34 : 0.27, t);
  g.gain.exponentialRampToValueAtTime(0.0008, t + 0.07);
  o.connect(flt); flt.connect(g); g.connect(sessionGain);
  o.start(t); o.stop(t + 0.09);
  const src = ctx.createBufferSource(); src.buffer = noiseBuf;
  const hp = ctx.createBiquadFilter(); hp.type = 'highpass'; hp.frequency.value = 4000;
  const g2 = ctx.createGain();
  g2.gain.setValueAtTime(0.12, t);
  g2.gain.exponentialRampToValueAtTime(0.0008, t + 0.03);
  src.connect(hp); hp.connect(g2); g2.connect(sessionGain);
  src.start(t); src.stop(t + 0.04);
  state.countHits++;
}

/* ================= 1小節分の演奏 ================= */
function scheduleBar(barIdx, t0) {
  const beat = 60 / state.bpm;
  const shift = keyShift();
  const deg = ALL_CHORDS[barIdx];
  const off = DEGREE_OFF[deg];
  const tubaRoot = 43 + shift + off;
  const brassRoot = 55 + shift + off;
  const isIntro = barIdx < 4;
  const isLast = barIdx === ALL_CHORDS.length - 1;
  const isCountBar = barIdx === 3;

  tubaNote(tubaRoot, t0, beat * 1.7, 0.55);
  tubaNote(tubaRoot + (isLast ? 0 : 7), t0 + beat * 2, beat * 1.7, 0.48);

  if (isCountBar) {
    countHit(t0, false);
    countHit(t0 + beat * 1, false);
    countHit(t0 + beat * 2, true);
  } else {
    const v = isIntro ? 0.115 : 0.14;
    brassChord(deg, brassRoot, t0, beat * 0.9, v);
    brassChord(deg, brassRoot, t0 + beat * 2, beat * 0.9, v);
    kick(t0); kick(t0 + beat * 2);
    snareHit(t0 + beat * 1, 0.20);
    snareHit(t0 + beat * 3, 0.23);
  }

  if (isIntro && MELODY_BARS[barIdx]) {
    MELODY_BARS[barIdx].forEach(n => {
      saxNote(67 + shift + DEG_SEMI[n.deg], t0 + beat * n.at, beat * n.dur, 0.30);
      state.melodyCount++;
    });
  }
  if (CHASE_BARS[barIdx]) {
    CHASE_BARS[barIdx].forEach(n => {
      saxNote(67 + shift + DEG_SEMI[n.deg], t0 + beat * n.at, beat * n.dur, 0.24);
      state.chaseCount++;
    });
  }
}

/* ================= スケジューラ ================= */
let timerID = null, nextBar = 0, nextBarTime = 0;
const uiQueue = [];

function schedulerTick() {
  while (nextBar < ALL_CHORDS.length && nextBarTime < ctx.currentTime + 0.18) {
    scheduleBar(nextBar, nextBarTime);
    uiQueue.push({ time: nextBarTime, kind: 'bar', bar: nextBar });
    if (nextBar === 3) {
      uiQueue.push({ time: nextBarTime, kind: 'line', line: 0 });
    }
    if (LINE_PICKUP_BARS.includes(nextBar)) {
      uiQueue.push({
        time: nextBarTime + (60 / state.bpm) * LINE_PICKUP_BEAT,
        kind: 'line',
        line: (nextBar - 3) / 2
      });
    }
    nextBarTime += 4 * (60 / state.bpm);
    nextBar++;
  }
  if (nextBar >= ALL_CHORDS.length && ctx.currentTime > nextBarTime + 0.3) {
    stopPlayback(true);
  }
}

const $ = id => document.getElementById(id);
const titleBox = $('titleBox'), lyricBox = $('lyricBox');
const lineNow = $('lineNow'), lineNext = $('lineNext'), statusEl = $('status'), introMark = $('introMark');

const lyricAll = $('lyricAll');
LINES.forEach((h, i) => {
  const d = document.createElement('div');
  d.className = 'lrow';
  d.innerHTML = '<span class="no">' + (i + 1) + '</span>' + h;
  lyricAll.appendChild(d);
});
let lyricsOnly = false;
function syncLyricAll() {
  lyricAll.classList.toggle('idle', !state.playing);
  [...lyricAll.children].forEach((row, i) => {
    row.classList.toggle('cur', state.playing && state.line === i);
  });
}

function setLine(lineIdx) {
  if (lineIdx < 0) {
    titleBox.style.display = 'block'; lyricBox.style.display = 'none';
    introMark.textContent = '♪ イ ン ト ロ ♪';
    statusEl.textContent = 'イントロ';
    syncLyricAll();
    return;
  }
  titleBox.style.display = 'none'; lyricBox.style.display = 'block';
  lineNow.innerHTML = LINES[lineIdx];
  lineNext.innerHTML = LINES[(lineIdx + 1) % LINES.length];
  [lineNow, lineNext].forEach(el => { el.classList.remove('rise'); void el.offsetWidth; el.classList.add('rise'); });
  statusEl.textContent = 'コーラス ' + (lineIdx + 1) + ' 行目';
  syncLyricAll();
}
function uiLoop() {
  if (!state.playing) return;
  while (uiQueue.length && uiQueue[0].time <= ctx.currentTime + 0.02) {
    const ev = uiQueue.shift();
    if (ev.kind === 'bar') {
      state.bar = ev.bar;
      if (!seekHold) { state.seekBar = ev.bar; refreshSeekUI(); }
    } else if (ev.kind === 'line' && ev.line !== state.line) {
      state.line = ev.line;
      setLine(ev.line);
    }
  }
  requestAnimationFrame(uiLoop);
}

function lineAtBar(b) {
  if (b < 3) return -1;
  if (b === 3) return 0;
  return Math.min(3, Math.floor((b - 4) / 2));
}
function startPlayback() {
  initAudio();
  if (ctx.state === 'suspended') ctx.resume();
  sessionGain = ctx.createGain(); sessionGain.gain.value = 1; sessionGain.connect(master);
  if (state.seekBar >= ALL_CHORDS.length) state.seekBar = 0;
  const startBar = state.seekBar;
  state.playing = true; state.bar = startBar - 1; state.melodyCount = 0; state.countHits = 0; state.chaseCount = 0;
  const beat0 = 60 / state.bpm;
  nextBar = startBar;
  if (startBar === 0) {
    nextBarTime = ctx.currentTime + 0.1 + beat0 * 1.5;
    MELODY_PICKUP.forEach(n => {
      saxNote(67 + keyShift() + DEG_SEMI[n.deg], nextBarTime + beat0 * n.at, beat0 * n.dur, 0.30);
      state.melodyCount++;
    });
  } else {
    nextBarTime = ctx.currentTime + 0.25;
  }
  uiQueue.length = 0;
  $('playBtn').textContent = '■';
  const ln = lineAtBar(startBar);
  state.line = ln;
  setLine(ln);
  timerID = setInterval(schedulerTick, 25);
  requestAnimationFrame(uiLoop);
}
function stopPlayback(finished) {
  if (timerID) { clearInterval(timerID); timerID = null; }
  state.playing = false;
  if (sessionGain) {
    const g = sessionGain, t = ctx.currentTime;
    g.gain.cancelScheduledValues(t);
    g.gain.setValueAtTime(g.gain.value, t);
    g.gain.linearRampToValueAtTime(0, t + 0.09);
    setTimeout(() => { try { g.disconnect(); } catch (e) {} }, 200);
    sessionGain = null;
  }
  $('playBtn').textContent = '▶';
  if (finished) {
    titleBox.style.display = 'block'; lyricBox.style.display = 'none';
    introMark.textContent = 'おつかれさまでした';
    statusEl.textContent = '▶ ボタンでもう一度';
    state.line = -1;
    state.seekBar = 0;
    refreshSeekUI();
  } else {
    statusEl.textContent = '▶ ボタンでスタート';
  }
  syncLyricAll();
}

$('playBtn').addEventListener('click', () => {
  if (state.playing) stopPlayback(false); else startPlayback();
});
$('lyricBtn').addEventListener('click', () => {
  lyricsOnly = !lyricsOnly;
  document.body.classList.toggle('lyricsOnly', lyricsOnly);
  $('lyricBtn').classList.toggle('on', lyricsOnly);
  $('lyricBtn').textContent = lyricsOnly ? 'もどる' : '歌詞のみ';
  syncLyricAll();
});

/* ================= 戻す・送る（シーク） ================= */
function seekLabel(b) {
  if (b <= 0) return 'はじめから';
  if (b <= 3) return 'イントロ';
  if (b <= 5) return '1行目から';
  if (b <= 7) return '2行目から';
  if (b <= 9) return '3行目から';
  if (b <= 11) return '4行目から';
  return 'おわり';
}
function refreshSeekUI() {
  $('seek').value = state.seekBar;
  $('seekVal').textContent = seekLabel(state.seekBar);
}
function jumpTo(bar) {
  state.seekBar = bar;
  refreshSeekUI();
  if (!state.playing) return;
  if (sessionGain) {
    const g = sessionGain, t = ctx.currentTime;
    g.gain.cancelScheduledValues(t);
    g.gain.setValueAtTime(g.gain.value, t);
    g.gain.linearRampToValueAtTime(0, t + 0.06);
    setTimeout(() => { try { g.disconnect(); } catch (e) {} }, 150);
  }
  sessionGain = ctx.createGain(); sessionGain.gain.value = 1; sessionGain.connect(master);
  uiQueue.length = 0;
  const beat = 60 / state.bpm;
  nextBar = bar;
  state.bar = bar - 1;
  if (bar === 0) {
    nextBarTime = ctx.currentTime + 0.1 + beat * 1.5;
    MELODY_PICKUP.forEach(n => {
      saxNote(67 + keyShift() + DEG_SEMI[n.deg], nextBarTime + beat * n.at, beat * n.dur, 0.30);
      state.melodyCount++;
    });
  } else {
    nextBarTime = ctx.currentTime + 0.2;
  }
  const ln = lineAtBar(bar);
  state.line = ln;
  setLine(ln);
}
let seekHold = false;
$('seek').addEventListener('pointerdown', () => { seekHold = true; });
window.addEventListener('pointerup', () => { seekHold = false; });
$('seek').addEventListener('input', e => { jumpTo(parseInt(e.target.value, 10)); });
$('tempo').addEventListener('input', e => {
  state.bpm = parseInt(e.target.value, 10);
  $('tempoVal').textContent = state.bpm;
});
function refreshKeyUI() {
  $('keyVal').textContent = KEY_NAMES[state.keyPc];
  $('keyG').classList.toggle('on', state.keyPc === 7);
  $('keyC').classList.toggle('on', state.keyPc === 0);
}
$('keyG').addEventListener('click', () => { state.keyPc = 7; refreshKeyUI(); });
$('keyC').addEventListener('click', () => { state.keyPc = 0; refreshKeyUI(); });
$('keyPlus').addEventListener('click', () => { state.keyPc = (state.keyPc + 1) % 12; refreshKeyUI(); });
$('keyMinus').addEventListener('click', () => { state.keyPc = (state.keyPc + 11) % 12; refreshKeyUI(); });
refreshKeyUI();

window.__saints = {
  state,
  totalBars: ALL_CHORDS.length,
  get melodyCount() { return state.melodyCount; },
  get countHits() { return state.countHits; },
  get chaseCount() { return state.chaseCount; },
  lineText: () => lineNow.textContent
};
</script>
</body>
</html>
