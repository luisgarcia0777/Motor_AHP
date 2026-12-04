<?php
declare(strict_types=1);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Evaluación metodológica de proyectos de software</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><div class="brand-mark">PS</div><div><strong>PlanificaSoft</strong><small>Apoyo a la planificación metodológica de proyectos de software</small></div></div>
  <div class="top-actions"><span id="dbPill" class="pill">Comprobando sistema…</span><a class="btn btn-quiet" href="ayuda.php">Ayuda y términos</a><a class="btn btn-quiet" href="investigador.php">Panel interno</a></div>
</header>
<main class="wrap">
  <section class="hero">
    <div><div class="eyebrow">SISTEMA DE APOYO A LA DECISIÓN · PROTOTIPO ACADÉMICO</div><h1>Cuéntenos sobre su proyecto de software</h1><p>Complete la información básica, valore cuatro aspectos del proyecto y adjunte los documentos que ayuden a comprenderlo. El sistema analizará la información con el modelo de decisión de la investigación y sus reglas de planificación.</p></div>
    <aside class="hero-note"><b>Importante</b><p>No necesita conocer métodos matemáticos ni realizar cálculos. El análisis interno es responsabilidad del equipo investigador.</p></aside>
  </section>

  <section id="systemAlert" class="alert hidden"></section>

  <form id="projectForm" class="form-layout" enctype="multipart/form-data">
    <div class="main-column">
      <section class="card">
        <div class="section-heading"><span class="number">01</span><div><h2>Información del proyecto</h2><p>Datos generales para identificar qué necesita desarrollar la organización.</p></div></div>
        <div class="demo-load-row"><button type="button" class="btn btn-outline" id="loadConceDemo">Cargar ejemplo CONCE SUR (simulación)</button><small>Rellena el formulario con datos ficticios para probar la aplicación.</small></div>
        <div class="grid-two">
          <label>Empresa u organización <span class="required">*</span><input id="empresa" required maxlength="180" placeholder="Ej. CONCE SUR"></label>
          <label>Nombre del proyecto <span class="required">*</span><input id="proyecto" required maxlength="255" placeholder="Ej. Sistema de gestión comercial"></label>
          <label class="full">¿Qué desea conseguir con el proyecto? <span class="required">*</span><textarea id="objetivo" required rows="2" placeholder="Explique el objetivo principal del sistema."></textarea></label>
          <label class="full">Describa brevemente el sistema <span class="required">*</span><textarea id="descripcion" required rows="4" placeholder="¿Qué procesos realizará? ¿Quiénes lo utilizarán? ¿Qué problema busca resolver?"></textarea></label>
          <label>Tipo de información<select id="tipoDato"><option value="evaluacion">Información de proyecto</option><option value="simulacion">Simulación académica</option><option value="demostracion">Demostración</option></select></label>
        </div>
      </section>

      <section class="card">
        <div class="section-heading"><span class="number">02</span><div><h2>Características del proyecto</h2><p>Seleccione el nivel que mejor describa cada aspecto. Use documentos o información del responsable como respaldo.</p></div></div>
        <div class="scale-guide"><b>Escala de valoración del proyecto</b><div class="scale-five"><span><b>1</b>Muy bajo</span><span><b>2</b>Bajo</span><span><b>3</b>Moderado</span><span><b>4</b>Alto</span><span><b>5</b>Crítico / Muy alto</span></div><small>La escala 1–5 procede de la Tabla 3 del documento de investigación. La clasificación del nivel debe justificarse con información del proyecto.</small></div>

        <div class="criterion">
          <div class="criterion-title"><div><h3>Cambios en los requisitos</h3><p>¿Con qué frecuencia podrían cambiar las necesidades o funciones solicitadas durante el desarrollo?</p></div></div>
          <div class="criterion-help">Considere: frecuencia de modificaciones, claridad de las especificaciones y participación del usuario final.</div>
          <div class="rating-row"><label for="C1">Nivel</label><select id="C1" required><option value="">Seleccione 1 a 5</option><option value="1">1 · Muy bajo</option><option value="2">2 · Bajo</option><option value="3">3 · Moderado</option><option value="4">4 · Alto</option><option value="5">5 · Crítico / Muy alto</option></select></div>
          <label class="evidence-label">Información que respalda su respuesta (opcional)<textarea id="evidence_C1" rows="2" placeholder="Ej. Las funciones todavía están en definición y el cliente prevé cambios frecuentes."></textarea></label>
        </div>

        <div class="criterion">
          <div class="criterion-title"><div><h3>Complejidad y arquitectura técnica</h3><p>¿Qué tan complejo o crítico será el diseño técnico del sistema?</p></div></div>
          <div class="criterion-help">Considere: criticidad del sistema, integración con sistemas existentes y riesgo de deuda técnica.</div>
          <div class="rating-row"><label for="C2">Nivel</label><select id="C2" required><option value="">Seleccione 1 a 5</option><option value="1">1 · Muy bajo</option><option value="2">2 · Bajo</option><option value="3">3 · Moderado</option><option value="4">4 · Alto</option><option value="5">5 · Crítico / Muy alto</option></select></div>
          <label class="evidence-label">Información que respalda su respuesta (opcional)<textarea id="evidence_C2" rows="2" placeholder="Ej. Se conectará con inventario, ventas, pagos y sistemas anteriores."></textarea></label>
        </div>

        <div class="criterion">
          <div class="criterion-title"><div><h3>Restricciones de costo y tiempo</h3><p>¿Qué tan rígidos son el presupuesto y la fecha de entrega?</p></div></div>
          <div class="criterion-help">Considere: rigidez del presupuesto, holgura de la fecha de entrega y costos de contingencia. Un nivel alto significa restricciones más estrictas.</div>
          <div class="rating-row"><label for="C3">Nivel</label><select id="C3" required><option value="">Seleccione 1 a 5</option><option value="1">1 · Muy bajo (presupuesto y plazo flexibles)</option><option value="2">2 · Bajo</option><option value="3">3 · Moderado</option><option value="4">4 · Alto</option><option value="5">5 · Crítico / Muy alto (presupuesto/plazo cerrados)</option></select></div>
          <label class="evidence-label">Información que respalda su respuesta (opcional)<textarea id="evidence_C3" rows="2" placeholder="Ej. Existe una fecha de entrega fija y poco margen para ampliar el presupuesto."></textarea></label>
        </div>

        <div class="criterion">
          <div class="criterion-title"><div><h3>Capacidad y experiencia del equipo</h3><p>¿Qué nivel de experiencia y capacidad tiene el equipo que participará en el proyecto?</p></div></div>
          <div class="criterion-help">Considere: habilidades técnicas, experiencia en el dominio del negocio y autonomía de comunicación. En este criterio, 1 significa poca experiencia y 5 significa alta capacidad.</div>
          <div class="rating-row"><label for="C4">Nivel</label><select id="C4" required><option value="">Seleccione 1 a 5</option><option value="1">1 · Muy bajo (poca experiencia)</option><option value="2">2 · Bajo</option><option value="3">3 · Moderado</option><option value="4">4 · Alto</option><option value="5">5 · Crítico / Muy alto (alta capacidad)</option></select></div>
          <label class="evidence-label">Información que respalda su respuesta (opcional)<textarea id="evidence_C4" rows="2" placeholder="Ej. El equipo conoce el negocio, pero tiene poca experiencia desarrollando sistemas similares."></textarea></label>
        </div>
      </section>

      <section class="card">
        <div class="section-heading"><span class="number">03</span><div><h2>Documentos de respaldo</h2><p>Adjunte archivos que permitan revisar la información registrada.</p></div></div>
        <div class="upload-box"><div class="upload-icon">↑</div><div><b>Seleccione los documentos del proyecto</b><p>PDF, Word, Excel, CSV, TXT, PowerPoint o imágenes. Máximo 8 archivos, 12 MB por archivo.</p><input id="documents" type="file" multiple accept=".pdf,.docx,.doc,.xlsx,.xls,.csv,.txt,.pptx,.png,.jpg,.jpeg"></div></div>
        <div id="fileList" class="file-list"><span class="muted">No se han seleccionado archivos.</span></div>
        <div class="download-row"><a class="btn btn-outline btn-small" href="public_docs/PLANTILLA_FICHA_PROYECTO_PARA_SUBIR.docx">Descargar ficha para completar</a><a class="btn btn-outline btn-small" href="public_docs/EJEMPLO_FICHA_PROYECTO_CONCE_SUR_SIMULADO.docx">Ver ejemplo de CONCE SUR</a><a class="btn btn-quiet btn-small" href="ayuda.php">Ayuda y términos</a></div>
        <div class="notice"><b>¿El sistema lee automáticamente los documentos?</b><p>No. En esta versión los archivos se almacenan como respaldo para revisión. Debe completar también el formulario; el motor no extrae automáticamente texto de PDF, Word o Excel.</p></div>
        <details class="upload-examples"><summary>¿Qué documentos puede adjuntar?</summary><ul><li>Documento de inicio o descripción del proyecto.</li><li>Listado de requisitos o historias de usuario.</li><li>Cronograma y presupuesto estimado.</li><li>Diagrama de arquitectura o integraciones.</li><li>Registro de riesgos o cambios solicitados.</li><li>Descripción del equipo y sus responsabilidades.</li></ul></details>
      </section>
      <div class="submit-row"><button class="btn btn-primary btn-xl" type="submit" id="submitBtn">Evaluar proyecto</button><span id="formStatus" role="status" class="form-status"></span></div>
    </div>

    <aside class="side-column">
      <section class="card side-card"><div class="side-heading"><span>¿Qué hace el sistema?</span></div>
        <ol class="process-list"><li><b>Recibe los datos</b><small>Información del proyecto y documentos de respaldo.</small></li><li><b>Valora los criterios</b><small>Cuatro factores en una escala de cinco niveles.</small></li><li><b>Prepara la evaluación</b><small>Utiliza una configuración interna definida por el equipo investigador.</small></li><li><b>Aplica R1–R4</b><small>Evalúa las condiciones definidas en la Tabla 5.</small></li><li><b>Genera la respuesta</b><small>Prescripción metodológica y justificación.</small></li></ol>
      </section>
      <section class="card side-card"><div class="side-heading"><span>¿Qué significa cada criterio?</span></div>
        <dl class="mini-glossary"><dt>Cambios en los requisitos</dt><dd>Qué tanto cambian las necesidades del sistema.</dd><dt>Complejidad técnica</dt><dd>Qué tan crítico es el diseño y sus integraciones.</dd><dt>Presupuesto y plazo</dt><dd>Qué tan estrictos son el presupuesto y la fecha de entrega.</dd><dt>Experiencia del equipo</dt><dd>Capacidades y experiencia de las personas que desarrollarán el sistema.</dd></dl>
      </section>
      <section class="card side-card"><div class="side-heading"><span>Privacidad y uso</span></div><p class="small-copy">Los documentos se guardan en el servidor local WAMP para consulta del investigador. No adjunte claves, datos personales innecesarios ni información confidencial que no sea necesaria para la evaluación.</p></section>
    </aside>
  </form>

  <section id="results" class="card results hidden" aria-live="polite">
    <div class="results-head"><div><div class="eyebrow">RESULTADO DEL MODELO</div><h2 id="resultTitle">Evaluación completada</h2><p id="resultSub" class="muted"></p></div><span id="resultState" class="state-pill"></span></div>
    <div id="warnings"></div>
    <div class="result-top-grid"><div class="result-highlight"><small>Prescripción del sistema</small><h3 id="recommendationTitle">—</h3><p id="recommendationDetail"></p></div><div class="result-highlight light"><small>Condiciones coincidentes</small><strong id="activatedCount">—</strong><p>Reglas del modelo que coinciden con las características registradas.</p></div></div>
    <div class="result-columns"><div><h3>Perfil registrado del proyecto</h3><div id="profileLevels"></div></div><div><h3>Recomendaciones de planificación</h3><div id="rules"></div></div></div>
    <div class="result-docs"><h3>Documentos recibidos</h3><div id="savedDocs" class="file-list"></div></div>
    <div class="result-actions"><button class="btn btn-outline" id="downloadResult">Descargar resultado JSON</button><button class="btn btn-outline" id="printResult">Imprimir / Guardar PDF</button><button class="btn btn-primary" id="newEvaluation">Nueva evaluación</button></div>
    <p class="result-disclaimer">El resultado es una orientación de apoyo y debe revisarse por el responsable del proyecto. Mientras la configuración interna siga en demostración, la respuesta es provisional.</p>
  </section>

  <footer><span>PlanificaSoft · Prototipo académico basado en el documento de investigación</span><a href="ayuda.php">Ayuda</a><a href="investigador.php">Acceso interno del investigador</a></footer>
</main>
<script src="assets/app.js"></script>
</body></html>
