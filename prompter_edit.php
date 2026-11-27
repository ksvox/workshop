<?php
// プロンプター ― 曲の登録・編集（管理者のみ）
declare(strict_types=1);
require __DIR__ . '/lib.php';

$me = requireLogin();
if ($me['kind'] !== 'admin') {
    header('Location: prompter.php');
    exit;
}
$id = (int)($_GET['id'] ?? 0);
$song = null;
if ($id > 0) {
    $song = prompterSong($id);
    if ($song === null) { header('Location: prompter.php'); exit; }
}
$init = [
    'id' => $song ? (int)$song['id'] : 0,
    'title' => $song ? (string)$song['title'] : '',
    'bpm' => $song ? (int)$song['bpm'] : 84,
    'blocks' => $song ? $song['blocks'] : [],
];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>曲の編集｜プロンプター</title>
<link rel="stylesheet" href="style.css">
<style>
  .row { display:flex; align-items:center; gap:12px; margin-bottom:14px; flex-wrap:wrap; }
  .row label { color:#9aa3b8; font-size:14px; }
  #songTitle { flex:1; min-width:200px; background:#1d2334; border:1px solid #46506e; border-radius:10px; color:#f5f2ea; font-size:20px; font-weight:700; padding:10px 14px; font-family:inherit; }
  .block { background:#1d2334; border:1px solid #2c3550; border-radius:14px; padding:14px 16px; margin-bottom:14px; }
  .blockHead { display:flex; align-items:center; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
  .blockHead .btype { font-size:18px; font-weight:700; }
  .blockHead .spacer { flex:1; }
  .barsSel { display:flex; gap:6px; align-items:center; }
  .barsSel .blabel { font-size:13px; color:#9aa3b8; margin-right:2px; }
  .bbtn { border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer; border-radius:8px; padding:6px 0; font-size:15px; font-weight:700; width:38px; text-align:center; }
  .bbtn.on { background:#ffd166; color:#141824; border-color:#ffd166; }
  .pasteArea { width:100%; min-height:74px; background:#141824; border:1px solid #46506e; border-radius:10px; color:#f5f2ea; font-size:16px; padding:10px 12px; resize:vertical; line-height:1.5; font-family:inherit; }
  .lineRow { display:flex; align-items:center; gap:8px; margin-top:8px; flex-wrap:wrap; }
  .lineRow .lno { color:#77809a; font-size:13px; width:1.6em; text-align:right; }
  .lineRow input[type="text"] { flex:1; min-width:200px; background:#141824; border:1px solid #3a4562; border-radius:8px; color:#f5f2ea; font-size:17px; padding:8px 12px; font-family:inherit; }
  .btn { border:1px solid #46506e; background:#262e47; color:#f5f2ea; cursor:pointer; border-radius:10px; padding:10px 16px; font-size:16px; font-weight:700; font-family:inherit; }
  .btn.small { padding:6px 10px; font-size:14px; }
  .btn.danger { border-color:#7a4450; color:#ff9d9d; }
  .btn.primary { background:#ffd166; color:#141824; border:none; }
  #editMsg { color:#ffd166; font-size:14.5px; min-height:1.4em; margin:4px 0 10px; }
  .hint { color:#77809a; font-size:13px; line-height:1.7; margin-top:6px; }
</style>
</head>
<body class="plain">
  <div class="plainWrap">
    <p class="back"><a href="prompter.php">← 曲目選択へ</a></p>
    <h1><?= $id > 0 ? '曲の編集' : '新規登録' ?></h1>
    <div class="row">
      <label>曲名</label>
      <input id="songTitle" type="text" value="<?= h($init['title']) ?>">
    </div>
    <div id="editMsg"></div>
    <div id="blocks"></div>
    <div class="row">
      <button class="btn" data-add="intro">＋ 前奏</button>
      <button class="btn" data-add="interlude">＋ 間奏</button>
      <button class="btn" data-add="lyrics">＋ 歌詞</button>
    </div>
    <div class="row" style="margin-top:20px;">
      <button class="btn primary" id="saveBtn">保存する</button>
      <a class="btn" id="openPlay" href="#" style="display:none; text-decoration:none;">この曲をプロンプターで開く</a>
    </div>
    <p class="hint">
      歌詞ブロックには、楽段をひとまとめに貼り付けて「行に分ける」を押してください（貼り付けの改行がそのまま行になります）。<br>
      行は、入力欄にカーソルを置いて「カーソル位置で分ける」でフレーズを分けられます。各行に小節数（1〜4）を付けてください。
    </p>
  </div>

<script>
'use strict';
const $ = id => document.getElementById(id);
const CSRF = <?= json_encode(csrfToken()) ?>;
let song = <?= json_encode($init, JSON_UNESCAPED_UNICODE) ?>;
const TYPE_LABEL = { intro: '前奏', interlude: '間奏', lyrics: '歌詞' };

function barsSelHTML(current) {
  let h = '<span class="barsSel"><span class="blabel">小節数</span>';
  for (let n = 1; n <= 4; n++) h += '<button class="bbtn' + (n === current ? ' on' : '') + '" data-bars="' + n + '">' + n + '</button>';
  return h + '</span>';
}
function renderBlocks() {
  const wrap = $('blocks');
  wrap.innerHTML = '';
  song.blocks.forEach((b, bi) => {
    const card = document.createElement('div');
    card.className = 'block';
    let h = '<div class="blockHead"><span class="btype">' + TYPE_LABEL[b.type] + '</span>';
    if (b.type !== 'lyrics') h += barsSelHTML(b.bars);
    h += '<span class="spacer"></span><button class="btn small danger" data-del-block="' + bi + '">ブロック削除</button></div>';
    if (b.type === 'lyrics') {
      h += '<textarea class="pasteArea" data-paste="' + bi + '" placeholder="ここに楽段の歌詞をまとめて貼り付け"></textarea>';
      h += '<div class="row" style="margin-top:8px;"><button class="btn small" data-split-lines="' + bi + '">行に分ける</button></div>';
      b.lines.forEach((ln, li) => {
        h += '<div class="lineRow"><span class="lno">' + (li + 1) + '</span>'
          + '<input type="text" data-line-text="' + bi + ':' + li + '" value="' + ln.text.replace(/"/g, '&quot;') + '">'
          + barsSelHTML(ln.bars)
          + '<button class="btn small" data-split-at="' + bi + ':' + li + '">カーソル位置で分ける</button>'
          + '<button class="btn small danger" data-del-line="' + bi + ':' + li + '">×</button></div>';
      });
    }
    card.innerHTML = h;
    wrap.appendChild(card);
  });
  wrap.querySelectorAll('.bbtn').forEach(btn => {
    btn.addEventListener('click', () => {
      const row = btn.closest('.lineRow');
      const n = parseInt(btn.dataset.bars, 10);
      if (row) {
        const [bi, li] = row.querySelector('input[type="text"]').dataset.lineText.split(':').map(Number);
        song.blocks[bi].lines[li].bars = n;
      } else {
        const bi = [...wrap.children].indexOf(btn.closest('.block'));
        song.blocks[bi].bars = n;
      }
      renderBlocks();
    });
  });
  wrap.querySelectorAll('input[data-line-text]').forEach(inp => {
    inp.addEventListener('input', () => {
      const [bi, li] = inp.dataset.lineText.split(':').map(Number);
      song.blocks[bi].lines[li].text = inp.value;
    });
  });
  wrap.querySelectorAll('[data-split-lines]').forEach(btn => {
    btn.addEventListener('click', () => {
      const bi = Number(btn.dataset.splitLines);
      const ta = wrap.querySelector('textarea[data-paste="' + bi + '"]');
      const lines = ta.value.split(/\r?\n/).map(s => s.trim()).filter(s => s.length > 0);
      if (lines.length === 0) { editMsg('歌詞が貼り付けられていません'); return; }
      lines.forEach(t => song.blocks[bi].lines.push({ text: t, bars: 2 }));
      ta.value = '';
      renderBlocks();
      editMsg(lines.length + ' 行に分けました。各行の小節数を合わせてください');
    });
  });
  wrap.querySelectorAll('[data-split-at]').forEach(btn => {
    btn.addEventListener('click', () => {
      const [bi, li] = btn.dataset.splitAt.split(':').map(Number);
      const inp = wrap.querySelector('input[data-line-text="' + bi + ':' + li + '"]');
      const pos = inp.selectionStart;
      const text = inp.value;
      if (pos === null || pos <= 0 || pos >= text.length) {
        editMsg('分ける位置にカーソルを置いてから押してください');
        inp.focus();
        return;
      }
      const a = text.slice(0, pos).trim();
      const b = text.slice(pos).trim();
      if (!a || !b) { editMsg('分ける位置にカーソルを置いてから押してください'); return; }
      const bars = song.blocks[bi].lines[li].bars;
      song.blocks[bi].lines.splice(li, 1, { text: a, bars }, { text: b, bars });
      renderBlocks();
      editMsg('行を分けました。小節数の配分を直してください');
    });
  });
  wrap.querySelectorAll('[data-del-line]').forEach(btn => {
    btn.addEventListener('click', () => {
      const [bi, li] = btn.dataset.delLine.split(':').map(Number);
      song.blocks[bi].lines.splice(li, 1);
      renderBlocks();
    });
  });
  wrap.querySelectorAll('[data-del-block]').forEach(btn => {
    btn.addEventListener('click', () => {
      song.blocks.splice(Number(btn.dataset.delBlock), 1);
      renderBlocks();
    });
  });
}
function editMsg(t) { $('editMsg').textContent = t; }
$('songTitle').addEventListener('input', e => { song.title = e.target.value; });
document.querySelectorAll('[data-add]').forEach(btn => {
  btn.addEventListener('click', () => {
    const t = btn.dataset.add;
    if (t === 'lyrics') song.blocks.push({ type: 'lyrics', lines: [] });
    else song.blocks.push({ type: t, bars: 4 });
    renderBlocks();
  });
});
function refreshPlayLink() {
  if (song.id > 0) {
    const a = $('openPlay');
    a.href = 'prompter_play.php?id=' + song.id;
    a.style.display = '';
  }
}
$('saveBtn').addEventListener('click', async () => {
  editMsg('保存しています…');
  try {
    const res = await fetch('prompter_save.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'save', csrf: CSRF, id: song.id, title: song.title, bpm: song.bpm, blocks: song.blocks })
    });
    const j = await res.json();
    if (j.ok) {
      song.id = j.id;
      refreshPlayLink();
      editMsg('保存しました');
    } else {
      editMsg('保存できませんでした');
    }
  } catch (e) {
    editMsg('保存できませんでした（通信エラー）');
  }
});
renderBlocks();
refreshPlayLink();

window.__edit = { get song() { return song; } };
</script>
</body>
</html>
