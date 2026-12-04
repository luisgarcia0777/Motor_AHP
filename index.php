<?php
declare(strict_types=1);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>PlanificaSoft | Análisis preliminar de proyectos</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><div class="brand-mark">PS</div><div><strong>PlanificaSoft</strong><small>Apoyo a la planificación metodológica de proyectos de software</small></div></div>
  <div class="top-actions"><span id="dbPill" class="pill">Comprobando sistema…</span><a class="btn btn-quiet" href="ayuda.php">Ayuda y términos</a><a class="btn btn-quiet" href="investigador.php">Panel del investigador</a></div>
</header>
<main class="wrap">
  <section class="hero">
    <div><div class="eyebrow">MOTOR MULTICRITERIO · ANÁLISIS AUTOMÁTICO PRELIMINAR</div><h1>Registre su proyecto y adjunte la documentación</h1><p>La inteligencia artificial leerá los documentos, resumirá el proyecto y propondrá una valoración preliminar de sus cuatro características. Después, el motor ejecutará AHP y las reglas metodológicas disponibles.</p></div>
    <aside class="hero-note"><b>No necesita conocer AHP</b><p>No tiene que llenar matrices ni asignar niveles técnicos. El sistema propone los niveles a partir de la documentación y conserva las evidencias para que el investigador pueda revisarlas por separado.</p></aside>
  </section>
  <section id="systemAlert" class="alert hidden"></section>
  <form id="projectForm" class="form-layout" enctype="multipart/form-data">
    <div class="main-column">
      <section class="card">
        <div class="section-heading"><span class="number">01</span><div><h2>Datos básicos</h2><p>Identifique la organización y el proyecto que desea planificar.</p></div></div>
        <div class="demo-load-row"><button type="button" class="btn btn-outline" id="loadConceDemo">Cargar ejemplo CONCE SUR (simulación)</button><small>Datos académicos ficticios para probar la lectura automática.</small></div>
        <div class="grid-two">
          <label>Empresa u organización <span class="required">*</span><input id="empresa" required maxlength="180" placeholder="Ej. CONCE SUR"></label>
          <label>Nombre del proyecto <span class="required">*</span><input id="proyecto" required maxlength="255" placeholder="Ej. Sistema de gestión comercial"></label>
          <label class="full">¿Qué desea conseguir con el proyecto? <small class="muted">Puede dejarlo vacío si la documentación lo explica.</small><textarea id="objetivo" rows="2" placeholder="Objetivo del sistema, si ya lo tiene definido."></textarea></label>
          <label class="full">Descripción breve <small class="muted">Opcional si va a adjuntar documentos.</small><textarea id="descripcion" rows="3" placeholder="Explique brevemente qué sistema necesita y qué problema desea resolver."></textarea></label>
          <label>Tipo de registro<select id="tipoDato"><option value="evaluacion">Proyecto para evaluación</option><option value="simulacion">Simulación académica</option><option value="demostracion">Demostración</option></select></label>
        </div>
      </section>
      <section class="card">
        <div class="section-heading"><span class="number">02</span><div><h2>Documentos del proyecto</h2><p>Adjunte los archivos que describen el sistema. La IA los leerá y extraerá la información relevante.</p></div></div>
        <div class="upload-box"><div class="upload-icon">↑</div><div><b>Seleccione uno o varios documentos</b><p>PDF, Word, Excel, PowerPoint, CSV, TXT e imágenes. Máximo 8 archivos, 12 MB cada uno y 25 MB en total.</p><input id="documents" type="file" multiple accept=".pdf,.docx,.doc,.rtf,.odt,.xlsx,.xls,.csv,.tsv,.txt,.pptx,.ppt,.png,.jpg,.jpeg"></div></div>
        <div id="fileList" class="file-list"><span class="muted">No se han seleccionado archivos.</span></div>
        <div class="download-row"><a class="btn btn-outline btn-small" href="public_docs/PLANTILLA_FICHA_PROYECTO_PARA_SUBIR.docx">Descargar ficha modelo</a><a class="btn btn-outline btn-small" href="public_docs/EJEMPLO_FICHA_PROYECTO_CONCE_SUR_SIMULADO.docx">Ver ejemplo CONCE SUR</a><a class="btn btn-quiet btn-small" href="ayuda.php">Qué documentos adjuntar</a></div>
        <div class="notice"><b>¿Qué analizará la IA?</b><p>Buscará información sobre cambios en requisitos, complejidad técnica, restricciones de costo y tiempo, y capacidad del equipo. También resumirá el proyecto, identificará datos faltantes y mostrará fragmentos y referencias de los documentos usados.</p></div>
      </section>
      <section class="card consent-card">
        <div class="section-heading"><span class="number">03</span><div><h2>Autorización de análisis automático</h2><p>El análisis usa un servicio de IA externo mediante una conexión segura desde el servidor WAMP.</p></div></div>
        <label class="consent-label"><input type="checkbox" id="privacyConsent" required><span>Autorizo que la descripción y los documentos adjuntos se envíen al servicio de IA configurado para generar una evaluación preliminar. Entiendo que no debo adjuntar contraseñas ni información personal o confidencial innecesaria.</span></label>
        <small class="muted">La clave de API permanece en el servidor y no se muestra en el navegador. El sistema solicita que la respuesta no se almacene como conversación de proveedor; aun así, revise las políticas de privacidad aplicables y no envíe material sensible.</small>
      </section>
      <div class="submit-row"><button class="btn btn-primary btn-xl" type="submit" id="submitBtn">Analizar proyecto automáticamente</button><span id="formStatus" role="status" class="form-status"></span></div>
    </div>
    <aside class="side-column">
      <section class="card side-card"><div class="side-heading">Proceso automático</div><ol class="process-list"><li><b>Lee documentos</b><small>La IA analiza archivos y datos generales.</small></li><li><b>Identifica los criterios</b><small>Propone niveles de 1 a 5 y evidencia por criterio.</small></li><li><b>Calcula AHP</b><small>Usa la matriz de especialistas configurada internamente.</small></li><li><b>Aplica R1–R4</b><small>Ejecuta las condiciones adaptativas del proyecto raíz.</small></li><li><b>Entrega un preliminar</b><small>El investigador recibe una copia para verificar, corregir o aprobar.</small></li></ol></section>
      <section class="card side-card"><div class="side-heading">Documentos útiles</div><ul class="help-list"><li>Ficha o descripción del proyecto.</li><li>Requisitos o historias de usuario.</li><li>Cronograma, presupuesto y fechas.</li><li>Arquitectura e integraciones.</li><li>Riesgos, cambios y normas.</li><li>Roles y experiencia del equipo.</li></ul></section>
      <section class="card side-card"><div class="side-heading">Una nota sobre la lectura</div><p class="small-copy">La IA extrae texto de documentos y puede interpretar PDFs con texto e imágenes de página. En Word, Excel y PowerPoint se extrae principalmente el contenido textual; los diagramas o imágenes incrustadas pueden no interpretarse. Para ellos, adjunte también una copia PDF o la imagen por separado.</p></section>
    </aside>
  </form>

  <section id="results" class="card results hidden" aria-live="polite">
    <div class="results-head"><div><div class="eyebrow">ANÁLISIS PRELIMINAR AUTOMÁTICO</div><h2 id="resultTitle">Análisis completado</h2><p id="resultSub" class="muted"></p></div><span id="resultState" class="state-pill">Pendiente de revisión</span></div>
    <div id="warnings"></div>
    <div class="preanalysis-summary"><h3>Lectura general de la documentación</h3><p id="aiSummary"></p><div id="aiObservations"></div></div>
    <div class="result-columns"><div><h3>Valoración preliminar de los criterios</h3><div id="profileLevels"></div></div><div><h3>Prescripción del motor</h3><div class="result-highlight"><h3 id="recommendationTitle">—</h3><p id="recommendationDetail"></p></div><div id="rules"></div></div></div>
    <section id="ahpSummary" class="result-subsection"><h3>Procesamiento AHP interno</h3><div id="ahpInfo"></div></section>
    <section class="result-subsection"><h3>Documentos analizados</h3><div id="savedDocs" class="file-list"></div></section>
    <div class="notice notice-review"><b>Revisión independiente</b><p>Esta es una propuesta generada automáticamente. El investigador dispone de una bandeja separada para revisar los fragmentos, cambiar los niveles si corresponde y aprobar o dejar observaciones. La empresa no necesita completar matrices AHP.</p></div>
    <div class="result-actions"><button class="btn btn-outline" id="downloadResult">Descargar resultado JSON</button><button class="btn btn-outline" id="printResult">Imprimir / Guardar PDF</button><button class="btn btn-primary" id="newEvaluation">Registrar otro proyecto</button></div>
    <p class="result-disclaimer">La recomendación es preliminar y no constituye una validación científica del modelo. Si falta evidencia, el motor evita forzar una clasificación o recomendación.</p>
  </section>
  <footer><span>PlanificaSoft · Prototipo académico basado en el documento raíz de investigación</span><a href="ayuda.php">Ayuda</a><a href="investigador.php">Panel del investigador</a></footer>
</main>
<script src="assets/app.js"></script>
</body></html>
