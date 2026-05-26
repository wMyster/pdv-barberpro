<?php
/**
 * includes/header.php — Cabeçalho e sidebar reutilizável.
 * Recebe $pageTitle (string) para o <title> e destaque no menu.
 */
require_once __DIR__ . '/auth.php';

if (!isset($pageTitle)) $pageTitle = 'BarberPro';
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
function navActive(string $segment, string $path): string {
    return str_contains($path, $segment) ? 'active' : '';
}

$isAdmin = ($_SESSION['usuario']['nivel'] ?? '') === 'Admin';
$userName = $_SESSION['usuario']['nome'] ?? 'Usuário';

// Carrega configurações gerais
$nomeBarbearia = 'BarberPro';
try {
    $db = getDB();
    $stmtCfg = $db->query("SELECT valor FROM configuracao WHERE chave = 'nome_barbearia' LIMIT 1");
    $cfgRow = $stmtCfg->fetch();
    if ($cfgRow) {
        $nomeBarbearia = $cfgRow['valor'];
    }
} catch (PDOException $e) {
    // Silencioso se o banco falhar
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="BarberPro — Sistema de gestão de barbearia">
  <title><?= htmlspecialchars($pageTitle) ?> | <?= htmlspecialchars($nomeBarbearia) ?></title>
  <link rel="stylesheet" href="/barberpro/assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/barberpro/assets/css/style.css') ?>">
</head>
<body>
<div class="wrapper">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <h1 style="text-transform:uppercase; letter-spacing:1px"><?= htmlspecialchars($nomeBarbearia) ?></h1>
      <span>Gestão de Barbearia</span>
      <div style="margin-top:12px; padding:6px 10px; background:rgba(255,255,255,.03); border-radius:var(--radius-sm); border:1px solid var(--border); font-size:0.75rem; display:flex; flex-direction:column; gap:2px">
        <span style="color:var(--text-main); font-weight:600; text-overflow:ellipsis; overflow:hidden; white-space:nowrap">👤 <?= htmlspecialchars($userName) ?></span>
        <span style="color:var(--text-muted); font-size:0.65rem; text-transform:uppercase; letter-spacing:0.5px"><?= $isAdmin ? '⚙️ Administrador' : '✂️ Barbeiro' ?></span>
      </div>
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
        <a href="/barberpro/calendario.php" class="nav-link <?= navActive('calendario', $currentPath) ?>">
          <span class="icon">📅</span> Agenda Visual
        </a>
        <a href="/barberpro/agendamentos/" class="nav-link <?= ($currentPath === '/barberpro/agendamentos/' || $currentPath === '/barberpro/agendamentos/index.php') ? 'active' : '' ?>">
          <span class="icon">📋</span> Lista de Agendamentos
        </a>
        <a href="/barberpro/agendamentos/form.php" class="nav-link <?= ($currentPath === '/barberpro/agendamentos/form.php') ? 'active' : '' ?>">
          <span class="icon">➕</span> Novo Agendamento
        </a>
      </div>

      <div class="nav-group">
        <span class="nav-label">Cadastros</span>
        <a href="/barberpro/clientes/" class="nav-link <?= navActive('clientes', $currentPath) ?>">
          <span class="icon">👤</span> Clientes
        </a>
        <?php if ($isAdmin): ?>
        <a href="/barberpro/barbeiros/" class="nav-link <?= navActive('barbeiros', $currentPath) ?>">
          <span class="icon">✂️</span> Barbeiros
        </a>
        <a href="/barberpro/servicos/" class="nav-link <?= navActive('servicos', $currentPath) ?>">
          <span class="icon">💈</span> Serviços
        </a>
        <?php endif; ?>
      </div>

      <div class="nav-group" style="margin-top:auto; padding-top:16px; border-top:1px solid var(--border)">
        <span class="nav-label">Sistema</span>
        <?php if ($isAdmin): ?>
        <a href="/barberpro/configuracoes.php" class="nav-link <?= navActive('configuracoes', $currentPath) ?>">
          <span class="icon">⚙️</span> Configurações
        </a>
        <?php endif; ?>
        <a href="/barberpro/logout.php" class="nav-link" style="color:var(--red)" data-confirm="Tem certeza que deseja sair?">
          <span class="icon">🚪</span> Sair
        </a>
      </div>
    </nav>
  </aside>

  <!-- CONTEÚDO PRINCIPAL -->
  <main class="main">

