<?php
/**
 * includes/header.php — Cabeçalho e sidebar reutilizável.
 * Recebe $pageTitle (string) para o <title> e destaque no menu.
 */
if (!isset($pageTitle)) $pageTitle = 'BarberPro';
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
function navActive(string $segment, string $path): string {
    return str_contains($path, $segment) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BarberPro — Sistema de gestão de barbearia">
  <title><?= htmlspecialchars($pageTitle) ?> | BarberPro</title>
  <link rel="stylesheet" href="/barberpro/assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/barberpro/assets/css/style.css') ?>">
</head>
<body>
<div class="wrapper">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <h1>BARBER<span style="color:var(--text-muted)">PRO</span></h1>
      <span>Gestão de Barbearia</span>
    </div>

    <nav>
      <div class="nav-group">
        <span class="nav-label">Principal</span>
        <a href="/barberpro/" class="nav-link <?= ($currentPath === '/barberpro/' || $currentPath === '/barberpro/index.php') ? 'active' : '' ?>">
          <span class="icon">🏠</span> Dashboard
        </a>
      </div>

      <div class="nav-group">
        <span class="nav-label">Agenda</span>
        <a href="/barberpro/agendamentos/" class="nav-link <?= navActive('agendamentos', $currentPath) ?>">
          <span class="icon">📅</span> Agendamentos
        </a>
        <a href="/barberpro/agendamentos/form.php" class="nav-link">
          <span class="icon">➕</span> Novo Agendamento
        </a>
      </div>

      <div class="nav-group">
        <span class="nav-label">Cadastros</span>
        <a href="/barberpro/clientes/" class="nav-link <?= navActive('clientes', $currentPath) ?>">
          <span class="icon">👤</span> Clientes
        </a>
        <a href="/barberpro/barbeiros/" class="nav-link <?= navActive('barbeiros', $currentPath) ?>">
          <span class="icon">✂️</span> Barbeiros
        </a>
        <a href="/barberpro/servicos/" class="nav-link <?= navActive('servicos', $currentPath) ?>">
          <span class="icon">💈</span> Serviços
        </a>
      </div>
    </nav>
  </aside>

  <!-- CONTEÚDO PRINCIPAL -->
  <main class="main">
