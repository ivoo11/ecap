(() => {
  const input = document.getElementById('foto');
  const editor = document.getElementById('foto-encuadre');
  const canvas = document.getElementById('foto-preview');
  if (!input || !canvas) return;
  const form = input.form, zoom = document.getElementById('foto-zoom');
  const status = document.getElementById('foto-status');
  const remove = form.querySelector('[name="quitar_foto"]');
  const ctx = canvas.getContext('2d');
  let img = null, scale = 1, x = 0, y = 0, dirty = false, busy = false, ready = false, drag = null, version = 0;
  function bounds() {
    const w = img.naturalWidth * scale, h = img.naturalHeight * scale;
    x = Math.max(400 - w, Math.min(0, x)); y = Math.max(400 - h, Math.min(0, y));
  }
  function draw() {
    if (!img) return;
    bounds(); ctx.clearRect(0, 0, 400, 400); ctx.drawImage(img, x, y, img.naturalWidth * scale, img.naturalHeight * scale);
  }
  function center() {
    zoom.value = '1'; scale = Math.max(400 / img.naturalWidth, 400 / img.naturalHeight);
    x = (400 - img.naturalWidth * scale) / 2; y = (400 - img.naturalHeight * scale) / 2; draw();
  }
  async function load(src, changed) {
    const current = ++version; busy = true; ready = false;
    try {
      const next = new Image(); next.src = src; await next.decode();
      if (current !== version) return;
      img = next; dirty = changed; editor.hidden = false; center(); status.textContent = '';
    } catch (e) {
      if (current !== version) return;
      img = null; editor.hidden = true; input.value = ''; status.textContent = 'No pudimos abrir la foto. Seleccioná otro archivo.';
    } finally { if (src.startsWith('blob:')) URL.revokeObjectURL(src); if (current === version) busy = false; }
  }
  input.addEventListener('change', () => {
    const file = input.files[0]; if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
      input.value = ''; status.textContent = 'Elegí una foto JPG, PNG o WebP de hasta 2 MB.'; return;
    }
    if (remove) remove.checked = false;
    load(URL.createObjectURL(file), true);
  });
  zoom.addEventListener('input', () => {
    if (!img) return;
    const old = scale; scale = Math.max(400 / img.naturalWidth, 400 / img.naturalHeight) * Number(zoom.value);
    x = 200 - (200 - x) * scale / old; y = 200 - (200 - y) * scale / old; dirty = true; ready = false; draw();
  });
  document.getElementById('foto-centrar').onclick = () => { if (img) { center(); dirty = true; ready = false; } };
  canvas.addEventListener('pointerdown', e => { if (!img) return; canvas.setPointerCapture(e.pointerId); drag = {id:e.pointerId, x:e.clientX, y:e.clientY}; });
  canvas.addEventListener('pointermove', e => {
    if (!drag || drag.id !== e.pointerId) return;
    const ratio = 400 / canvas.getBoundingClientRect().width;
    x += (e.clientX - drag.x) * ratio; y += (e.clientY - drag.y) * ratio;
    drag.x = e.clientX; drag.y = e.clientY; dirty = true; ready = false; draw();
  });
  canvas.addEventListener('pointerup', () => drag = null);
  canvas.addEventListener('pointercancel', () => drag = null);
  canvas.addEventListener('keydown', e => {
    if (!img || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(e.key)) return;
    e.preventDefault(); const delta = e.shiftKey ? 20 : 5;
    x += e.key === 'ArrowLeft' ? -delta : e.key === 'ArrowRight' ? delta : 0;
    y += e.key === 'ArrowUp' ? -delta : e.key === 'ArrowDown' ? delta : 0;
    dirty = true; ready = false; draw();
  });
  form.addEventListener('submit', async e => {
    if (ready || remove?.checked) return;
    if (busy) { e.preventDefault(); status.textContent = 'Esperá un momento mientras se prepara la foto.'; return; }
    if (!dirty || !img) return;
    e.preventDefault(); busy = true; const submitter = e.submitter;
    try {
      const output = document.createElement('canvas'); output.width = output.height = 800;
      const out = output.getContext('2d'); out.fillStyle = '#ffffff'; out.fillRect(0,0,800,800);
      out.drawImage(img, x * 2, y * 2, img.naturalWidth * scale * 2, img.naturalHeight * scale * 2);
      const blob = await new Promise(resolve => output.toBlob(resolve, 'image/jpeg', 0.92));
      if (!blob) throw new Error();
      const files = new DataTransfer(); files.items.add(new File([blob], 'docente-encuadrado.jpg', {type:'image/jpeg'}));
      input.files = files.files; ready = true; busy = false;
      form.requestSubmit(submitter);
    } catch (error) { status.textContent = 'No pudimos preparar el recorte. Intentá nuevamente.'; }
    finally { busy = false; }
  });
  if (editor.dataset.current) load(editor.dataset.current, false);
})();
