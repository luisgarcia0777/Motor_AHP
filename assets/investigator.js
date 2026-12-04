(() => {
  const $ = s => document.querySelector(s);
  const values = [1/9,1/8,1/7,1/6,1/5,1/4,1/3,1/2,1,2,3,4,5,6,7,8,9];
  const fmt = value => value < 1 ? `1/${Math.round(1/value)}` : String(value);
  document.querySelectorAll('[data-pair]').forEach(select => {
    select.innerHTML = values.map(v => `<option value="${v}" ${v===1?'selected':''}>${fmt(v)}</option>`).join('');
  });
  function comparisons() {
    const output = {};
    document.querySelectorAll('[data-pair]').forEach(select => output[select.dataset.pair] = Number(select.value));
    return output;
  }
  function showPreview(data) {
    const box = $('#ahpPreview'); box.classList.remove('hidden');
    const p = data.resultado || data.diagnostico || {};
    if (!data.ok) { box.textContent = data.error || 'No fue posible calcular la matriz.'; return; }
    const weights = p.pesos || {};
    box.innerHTML = `<h3>Diagnóstico AHP</h3><p>λ máximo: ${(p.lambda_max||0).toFixed(5)} · CI: ${(p.ci||0).toFixed(5)} · RI: ${(p.ri||0).toFixed(2)} · CR: ${(p.cr||0).toFixed(5)}</p><p class="${p.consistente?'valid-text':'invalid-text'}">${p.consistente?'CR < 0,10: matriz consistente.':'CR ≥ 0,10: revise las comparaciones.'}</p><div class="preview-weights">${Object.entries(weights).map(([k,v])=>`<span>${k}: ${(v*100).toFixed(2)} %</span>`).join('')}</div>`;
  }
  async function preview() {
    $('#ahpStatus').textContent = 'Calculando…';
    try {
      const r = await fetch('api/preview_ahp.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({comparaciones:comparisons()})});
      const j = await r.json();
      if (!r.ok || !j.ok) throw new Error(j.error || 'Error de cálculo');
      showPreview(j); $('#ahpStatus').textContent = 'Vista previa calculada.';
    } catch(e) { $('#ahpStatus').textContent = e.message; }
  }
  async function save() {
    const source = $('#sourceNote').value.trim();
    const evaluators = Number($('#evaluators').value);
    if (!source || !Number.isInteger(evaluators) || evaluators < 1) { $('#ahpStatus').textContent = 'Indique fuente de los juicios y cantidad de evaluadores.'; return; }
    $('#saveAHP').disabled = true; $('#ahpStatus').textContent = 'Validando y guardando…';
    try {
      const r = await fetch('api/save_ahp_config.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({comparaciones:comparisons(),fuente:source,evaluadores})});
      const j = await r.json();
      if (!r.ok || !j.ok) { if(j.diagnostico) showPreview({ok:true,resultado:j.diagnostico}); throw new Error(j.error || 'No se pudo guardar.'); }
      showPreview({ok:true,resultado:j.diagnostico});
      $('#ahpStatus').textContent = 'Matriz guardada como configuración activa. Actualice la página principal.';
    } catch(e) { $('#ahpStatus').textContent = e.message; }
    finally { $('#saveAHP').disabled = false; }
  }
  async function loadHistory() {
    $('#historyList').textContent = 'Consultando evaluaciones…';
    try {
      const r = await fetch('api/history.php'); const j = await r.json();
      if (!r.ok || !j.ok) throw new Error(j.error || 'No se pudo consultar.');
      if (!j.items.length) { $('#historyList').textContent = 'No hay evaluaciones registradas.'; return; }
      $('#historyList').innerHTML = j.items.map(item=>`<div class="history-item"><div><b>${escapeHtml(item.empresa)}</b><small>${escapeHtml(item.proyecto)} · ${escapeHtml(item.creado_en)}</small></div><span>${escapeHtml(item.estado)}</span><button class="btn btn-small" data-record="${item.id}">Ver</button></div>`).join('');
      document.querySelectorAll('[data-record]').forEach(button=>button.addEventListener('click',()=>openRecord(button.dataset.record)));
    } catch(e) { $('#historyList').textContent = e.message; }
  }
  function escapeHtml(value) { return String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
  async function openRecord(id) {
    const box = $('#evaluationDetail'); box.classList.remove('hidden'); box.textContent = 'Cargando…';
    try {
      const r = await fetch(`api/get_evaluation.php?id=${encodeURIComponent(id)}`); const j = await r.json();
      if (!r.ok || !j.ok) throw new Error(j.error || 'No se pudo abrir.');
      const e = j.evaluacion;
      box.innerHTML = `<h3>${escapeHtml(e.empresa)} — ${escapeHtml(e.proyecto)}</h3><p>Estado: ${escapeHtml(e.estado)}</p><h4>Documentos recibidos</h4>${e.documentos.length ? e.documentos.map(d=>`<div class="file-item"><span>${escapeHtml(d.nombre_original)}</span><small>${(Number(d.tamano_bytes)/1024).toFixed(1)} KB</small><a class="btn btn-small" href="api/download_document.php?id=${d.id}">Descargar</a></div>`).join('') : '<p>No hay adjuntos.</p>'}<h4>Prescripción</h4><p>${escapeHtml(e.resultado.reglas_adaptativas?.recomendacion?.titulo || 'Sin recomendación')}</p><details><summary>Ver JSON del resultado</summary><pre>${escapeHtml(JSON.stringify(e.resultado,null,2))}</pre></details>`;
    } catch(e) { box.textContent=e.message; }
  }

  async function loadCurrentConfig() {
    try {
      const r = await fetch('api/current_ahp_config.php'); const j = await r.json();
      if (!r.ok || !j.ok) throw new Error(j.error || 'No se pudo leer la configuración.');
      const config = j.config;
      Object.entries(config.comparaciones || {}).forEach(([key,value]) => {
        const select = document.querySelector(`[data-pair="${key}"]`);
        if (select) select.value = String(value);
      });
      $('#sourceNote').value = config.fuente || '';
      $('#evaluators').value = config.evaluadores || 1;
      $('#ahpStatus').textContent = `Configuración cargada: ${config.estado}. CR actual: ${Number(config.cr || 0).toFixed(4)}.`;
    } catch (e) { $('#ahpStatus').textContent = e.message; }
  }

  $('#previewAHP').addEventListener('click',preview);
  $('#saveAHP').addEventListener('click',save);
  $('#loadHistory').addEventListener('click',loadHistory);
  loadCurrentConfig();
})();
