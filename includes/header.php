<?php
/**
 * header.php — Cabecera HTML compartida por todas las páginas
 *
 * Recibe las siguientes variables del archivo que lo incluye:
 * $pageTitle   — Título de la pestaña del navegador
 * $activeNav   — Identificador de la sección activa ('home', 'rest', 'soap')
 */
$pageTitle = $pageTitle ?? 'PHP Microservicios';
$activeNav = $activeNav ?? 'home';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — PHP Microservicios</title>

  <!-- Hoja de estilos principal del proyecto -->
  <link rel="stylesheet" href="css/style.css">

  <!-- Highlight.js: librería de resaltado de sintaxis (sin instalación) -->
  <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/php.min.js"></script>
  <script>
    // Inicializa el resaltado de sintaxis en todos los bloques <code>
    document.addEventListener('DOMContentLoaded', function () { hljs.highlightAll(); });
  </script>
</head>
<body>
<div class="layout">

  <!-- ===== Sidebar de navegación ===== -->
  <aside class="sidebar">

    <!-- Logo / título de la aplicación -->
    <div class="sidebar-logo">
      <div class="sidebar-logo-icon">&#128196;</div>
      <span class="sidebar-logo-text">PHP Microservicios</span>
    </div>

    <!-- Menú de navegación -->
    <nav>
      <a href="index.php"
         class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">
        &#127968; Inicio
      </a>

      <div class="nav-label">Guías de integración</div>

      <a href="rest.php"
         class="nav-link <?= $activeNav === 'rest' ? 'active' : '' ?>">
        &#127760; REST APIs
      </a>

      <a href="soap.php"
         class="nav-link <?= $activeNav === 'soap' ? 'active' : '' ?>">
        &#128196; Servicios SOAP
      </a>
    </nav>

    <!-- Pie del sidebar con nombre de la docente -->
    <div class="sidebar-footer">
      <p class="label">Docente</p>
      <p class="name">Ing. Magaly Vidaurre Velasquez</p>
    </div>

  </aside>

  <!-- ===== Contenido principal (cada página aporta su propio contenido) ===== -->
  <main class="main">
