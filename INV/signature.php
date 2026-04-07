<?php
// index.php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Signature Pad</title>
<style>
  body { font-family: system-ui, Arial, sans-serif; margin: 24px; }
  .wrap { max-width: 560px; margin: 0 auto; }
  .title { font-size: 20px; margin-bottom: 8px; }
  .pad { border: 2px dashed #888; border-radius: 8px; touch-action: none; }
  .row { margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap; }
  button { padding: 8px 14px; cursor: pointer; }
  .note { color:#666; font-size: 12px; margin-top:8px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="title">Please sign below</div>
  <canvas id="sig" class="pad" width="520" height="240"></canvas>

  <div class="row">
    <button id="clearBtn" type="button">Clear</button>
    <button id="saveBtn"  type="button">Save Signature</button>
  </div>

  <div id="result" class="note"></div>
</div>

<script>
(() => {
  const canvas = document.getElementById('sig');
  const ctx = canvas.getContext('2d');
  ctx.lineWidth = 2;
  ctx.lineCap = 'round';
  ctx.strokeStyle = '#111';

  let drawing = false, lastX = 0, lastY = 0;
  const getPos = (e) => {
    const r = canvas.getBoundingClientRect();
    return e.touches && e.touches.length
      ? { x: e.touches[0].clientX - r.left, y: e.touches[0].clientY - r.top }
      : { x: e.clientX - r.left, y: e.clientY - r.top };
  };

  const start = (e) => { e.preventDefault(); drawing = true; ({x:lastX,y:lastY}=getPos(e)); };
  const move  = (e) => {
    if (!drawing) return; e.preventDefault();
    const {x,y} = getPos(e);
    ctx.beginPath(); ctx.moveTo(lastX,lastY); ctx.lineTo(x,y); ctx.stroke();
    lastX = x; lastY = y;
  };
  const end = () => { drawing = false; };

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', end);
  canvas.addEventListener('touchstart', start, {passive:false});
  canvas.addEventListener('touchmove',  move,  {passive:false});
  canvas.addEventListener('touchend',   end);

  document.getElementById('clearBtn').onclick = () => ctx.clearRect(0,0,canvas.width,canvas.height);

  document.getElementById('saveBtn').onclick = async () => {
    // PNG only
    const dataUrl = canvas.toDataURL('image/png');

    // quick empty check
    const pixels = ctx.getImageData(0,0,canvas.width,canvas.height).data;
    let hasInk = false;
    for (let i=3;i<pixels.length;i+=4){ if (pixels[i] !== 0){ hasInk = true; break; } }
    if (!hasInk) { document.getElementById('result').textContent = 'Please draw a signature first.'; return; }

    try {
      const res = await fetch('save_signature.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({
          user_id: 123, // TODO: replace with your session user id
          image_data_url: dataUrl
        })
      });
      const data = await res.json();
      if (data.success) {
        document.getElementById('result').innerHTML =
          `Saved! ID: <b>${data.id}</b> — <a href="view_signature.php?id=${data.id}" target="_blank">Preview</a>`;
      } else {
        document.getElementById('result').textContent = 'Error: ' + (data.message || 'Failed to save');
      }
    } catch (e) {
      document.getElementById('result').textContent = 'Network error.';
    }
  };
})();
</script>
</body>
</html>
