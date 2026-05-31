<?php
/**
 * index.php — Página de inicio
 */
$pageTitle = 'Inicio';
$activeNav = 'home';
include 'includes/header.php';
?>

<div class="hero">
  <h1>PHP Microservicios<br><span>Guía de referencia</span></h1>
  <p>Ejemplos de código PHP listos para usar al consumir APIs externas y servicios web.
     Copia, adapta y lanza sin perder tiempo buscando en StackOverflow.</p>
</div>

<div class="cards">

  <a href="rest.php" class="card">
    <div class="card-icon">&#127760;</div>
    <h2>REST APIs <span>&#8594;</span></h2>
    <p>Patrones modernos para APIs JSON. Ejemplos con cURL, Guzzle HTTP Client
       y contextos de stream nativos con estrategias de manejo de errores.</p>
    <div class="tags">
      <span class="tag">cURL</span>
      <span class="tag">Guzzle</span>
      <span class="tag">JSON</span>
    </div>
  </a>

  <a href="soap.php" class="card">
    <div class="card-icon">&#128196;</div>
    <h2>Servicios SOAP <span>&#8594;</span></h2>
    <p>Ejemplos robustos para sistemas legados. Integración nativa con SoapClient,
       autenticación WS-Security y construcción de sobres XML sin WSDL.</p>
    <div class="tags">
      <span class="tag">SoapClient</span>
      <span class="tag">WS-Security</span>
      <span class="tag">XML</span>
    </div>
  </a>

</div>

<?php include 'includes/footer.php'; ?>
