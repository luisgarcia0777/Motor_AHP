(() => {
  const $ = id => document.getElementById(id);
  const criteria = {
    C1: 'Volatilidad de los requisitos',
    C2: 'Complejidad y criticidad de la arquitectura técnica',
    C3: 'Restricciones de costo y tiempo',
    C4: 'Capacidad y experiencia del equipo de trabajo'
  };
  let lastPayload = null;
  let lastOutput = null;
  const safe = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const percent = value => `${(Number(value || 0) * 100).toFixed(2)} %`;
  const formatBytes = bytes => bytes < 1024 * 1024 ? `${(bytes / 1024).toFixed(1)} KB` : `${(bytes / (1024 * 1024)).toFixed(2)} MB`;

  async function checkStatus() {
    try {
      const response = await fetch('api/status.php');
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error('Estado no disponible');
      $('dbPill').textContent = data.database ? 'Base de datos conectada' : 'Base de datos pendiente';
      $('dbPill').classList.toggle('pill-good', !!data.database);
      if (!data.database) showAlert('La base MySQL no está conectada. Importe database/motor_ahp.sql y revise config/database.php para poder guardar evaluaciones.', 'warning');
      if (data.ahp.estado !== 'validada') showAlert('La configuración interna de evaluación sigue en modo demostración. Las respuestas son provisionales hasta que el equipo investigador registre y revise las valoraciones especializadas.', 'warning');
    } catch (error) {
      $('dbPill').textContent = 'No se pudo comprobar MySQL';
      showAlert('No se pudo comprobar la configuración interna. Revise WAMP y la base de datos.', 'warning');
    }
  }
  function showAlert(message, kind='warning') {
    const box = $('systemAlert');
    box.classList.remove('hidden');
    box.className = `alert alert-${kind}`;
    box.textContent = message;
  }
  function listFiles() {
    const files = [...$('documents').files];
    const target = $('fileList');
    if (!files.length) { target.innerHTML = '<span class="muted">No se han seleccionado archivos.</span>'; return; }
    const maxTotal = files.reduce((sum, f) => sum + f.size, 0);
    target.innerHTML = files.map(f => `<div class="file-item"><span class="file-type">${safe(f.name.split('.').pop().toUpperCase())}</span><span>${safe(f.name)}</span><small>${formatBytes(f.size)}</small></div>`).join('') + `<small class="muted">Total seleccionado: ${formatBytes(maxTotal)}</small>`;
  }
  function gatherProject() {
    const value = id => $(id).value.trim();
    const context = {};
    const evidence = {};
    Object.keys(criteria).forEach(code => {
      context[code] = Number($(code).value);
      evidence[code] = value(`evidence_${code}`);
    });
    return {
      empresa: value('empresa'),
      proyecto: value('proyecto'),
      objetivo: value('objetivo'),
      descripcion: value('descripcion'),
      tipo_dato: value('tipoDato'),
      contexto_proyecto: context,
      evidencias: evidence,
    };
  }
  function validateProject(project) {
    if (!project.empresa || !project.proyecto || !project.objetivo || !project.descripcion) return 'Complete los datos básicos del proyecto.';
    for (const code of Object.keys(criteria)) if (!Number.isInteger(project.contexto_proyecto[code]) || project.contexto_proyecto[code] < 1 || project.contexto_proyecto[code] > 5) return `Seleccione un nivel de 1 a 5 para ${criteria[code]}.`;
    const files = [...$('documents').files];
    if (files.length > 8) return 'Puede adjuntar como máximo 8 archivos.';
    const allowed = ['pdf','docx','doc','xlsx','xls','csv','txt','pptx','png','jpg','jpeg'];
    for (const file of files) {
      const ext = file.name.split('.').pop().toLowerCase();
      if (!allowed.includes(ext)) return `Formato no permitido: ${file.name}.`;
      if (file.size <= 0 || file.size > 12 * 1024 * 1024) return `El archivo ${file.name} debe pesar menos de 12 MB.`;
    }
    return '';
  }
  async function evaluate(event) {
    event.preventDefault();
    $('formStatus').textContent = '';
    const project = gatherProject();
    const error = validateProject(project);
    if (error) { $('formStatus').textContent = error; return; }
    const form = new FormData();
    form.append('project', JSON.stringify(project));
    [...$('documents').files].forEach(file => form.append('documents[]', file));
    $('submitBtn').disabled = true;
    $('submitBtn').textContent = 'Procesando…';
    try {
      const response = await fetch('api/evaluate.php', {method:'POST', body:form});
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.error || 'No se pudo procesar el proyecto.');
      lastPayload = project;
      lastOutput = data.resultado;
      renderResult(data.id, data.resultado);
      $('formStatus').textContent = `Evaluación registrada con el número ${data.id}.`;
      $('results').scrollIntoView({behavior:'smooth', block:'start'});
    } catch (error) {
      $('formStatus').textContent = error.message;
    } finally {
      $('submitBtn').disabled = false;
      $('submitBtn').textContent = 'Evaluar proyecto';
    }
  }
  function renderResult(id, result) {
    $('results').classList.remove('hidden');
    $('resultTitle').textContent = result.metadatos.proyecto;
    $('resultSub').textContent = `${result.metadatos.empresa} · Registro #${id}`;
    const stateLabels = {
      demostracion_pendiente_de_juicios: 'Demostración pendiente de validación',
      requiere_revision_ahp: 'Revisión interna necesaria',
      revision_por_conflicto: 'Revisión especializada',
      revision_requerida: 'Revisión especializada',
      evaluacion_calculada: 'Evaluación completada'
    };
    $('resultState').textContent = stateLabels[result.estado] || 'Resultado provisional';
    $('activatedCount').textContent = String(result.reglas_adaptativas?.numero_reglas_activadas ?? 0);
    const recommendation = result.reglas_adaptativas?.recomendacion;
    $('recommendationTitle').textContent = recommendation?.titulo || 'No se generó una recomendación';
    $('recommendationDetail').textContent = recommendation?.detalle || 'Revise la información registrada y consulte al responsable del sistema.';
    const warnings = result.advertencias || [];
    $('warnings').innerHTML = warnings.length ? `<div class="warning-list">${warnings.map(w => `<p>${safe(w)}</p>`).join('')}</div>` : '';
    $('profileLevels').innerHTML = Object.entries(result.criterios).map(([code, row]) => `<div class="profile-level"><b>${safe(row.nombre)}</b><span>${safe(row.nivel)} · ${safe(row.clasificacion)}</span>${row.evidencia ? `<small>${safe(row.evidencia)}</small>` : ''}</div>`).join('');
    const rules = result.reglas_adaptativas?.reglas_activadas || [];
    $('rules').innerHTML = rules.length ? rules.map(rule => `<article class="rule-card"><div class="rule-head"><b>${safe(rule.nombre)}</b><small>${safe(rule.condicion_usuario || '')}</small></div><p>${safe(rule.prescripcion)}</p><p class="rule-support"><b>Práctica de soporte:</b> ${safe(rule.soporte)}</p></article>`).join('') : '<p class="muted">No se activó una condición específica. Se requiere revisión del responsable del proyecto.</p>';
    const docs = result.documentos_adjuntos || [];
    $('savedDocs').innerHTML = docs.length ? docs.map(doc => `<div class="file-item"><span class="file-type">OK</span><span>${safe(doc.nombre)}</span><small>${formatBytes(doc.tamano_bytes)}</small></div>`).join('') : '<span class="muted">No se adjuntaron documentos.</span>';
  }
  function exportResult() {
    if (!lastPayload || !lastOutput) return;
    // Exportación para la empresa: no incluye matrices, pesos ni códigos AHP internos.
    const rules = lastOutput.reglas_adaptativas?.reglas_activadas || [];
    const recommendation = lastOutput.reglas_adaptativas?.recomendacion || {};
    const businessReport = {
      empresa: lastOutput.metadatos.empresa,
      proyecto: lastOutput.metadatos.proyecto,
      objetivo: lastOutput.metadatos.objetivo,
      descripcion: lastOutput.metadatos.descripcion,
      perfil_del_proyecto: Object.values(lastOutput.criterios).map(row => ({
        aspecto: row.nombre, nivel: row.nivel, clasificacion: row.clasificacion,
        informacion_de_respaldo: row.evidencia
      })),
      respuesta_del_sistema: {
        estado: lastOutput.estado,
        prescripcion: recommendation.titulo || 'Revisión requerida',
        explicacion: recommendation.detalle || '',
        condiciones_activadas: rules.map(rule => ({
          condicion: rule.condicion_usuario, prescripcion: rule.prescripcion,
          practica_de_soporte: rule.soporte
        }))
      },
      documentos_recibidos: (lastOutput.documentos_adjuntos || []).map(doc => ({nombre:doc.nombre, tamano_bytes:doc.tamano_bytes})),
      advertencias: lastOutput.advertencias || [],
      nota: 'Este reporte es una orientación de apoyo y requiere revisión del responsable del proyecto.'
    };
    const blob = new Blob([JSON.stringify(businessReport, null, 2)], {type:'application/json'});
    const link = document.createElement('a'); link.href = URL.createObjectURL(blob); link.download = `reporte_${lastPayload.empresa.replace(/[^a-z0-9_-]/gi,'_')}.json`; link.click(); URL.revokeObjectURL(link.href);
  }
  $('loadConceDemo').addEventListener('click', () => {
    $('empresa').value = 'CONCE SUR';
    $('proyecto').value = 'Sistema de gestión comercial, inventario y servicio técnico';
    $('objetivo').value = 'Centralizar la gestión de clientes, ventas, pedidos, inventario y servicios técnicos para facilitar el seguimiento de los equipos y las operaciones comerciales.';
    $('descripcion').value = 'Caso académico simulado basado en el giro descrito para CONCE SUR: comercialización de fotocopiadoras reacondicionadas, tóner, plotters y materiales de oficina; instalación, capacitación, reparación, mantenimiento, soporte técnico, entregas e historial de equipos. Los módulos y niveles de valoración son supuestos de demostración.';
    $('tipoDato').value = 'simulacion';
    $('C1').value = '4'; $('C2').value = '4'; $('C3').value = '4'; $('C4').value = '2';
    $('evidence_C1').value = 'SUPUESTO DE DEMOSTRACIÓN: se estima que algunos requisitos podrían cambiar al precisar los módulos y los procesos de atención.';
    $('evidence_C2').value = 'SUPUESTO DE DEMOSTRACIÓN: se consideran integraciones entre ventas, inventario, pedidos e historial de equipos.';
    $('evidence_C3').value = 'SUPUESTO DE DEMOSTRACIÓN: se supone un presupuesto y un plazo con poca flexibilidad; confirmar con la organización.';
    $('evidence_C4').value = 'SUPUESTO DE DEMOSTRACIÓN: se supone que el equipo tiene experiencia limitada en el desarrollo de este sistema.';
    $('formStatus').textContent = 'Ejemplo CONCE SUR cargado. Todos los niveles son ficticios y deben confirmarse antes de cualquier uso real.';
    window.scrollTo({top:0,behavior:'smooth'});
  });
  $('documents').addEventListener('change', listFiles);
  $('projectForm').addEventListener('submit', evaluate);
  $('downloadResult').addEventListener('click', exportResult);
  $('printResult').addEventListener('click', () => window.print());
  $('newEvaluation').addEventListener('click', () => { $('projectForm').reset(); $('results').classList.add('hidden'); $('fileList').innerHTML='<span class="muted">No se han seleccionado archivos.</span>'; $('formStatus').textContent=''; lastPayload=null; lastOutput=null; window.scrollTo({top:0,behavior:'smooth'}); });
  checkStatus();
})();
