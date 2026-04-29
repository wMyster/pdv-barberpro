<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$pageTitle = 'Dashboard';
$db = getDB();

// Filtro de período via query string
$filtroValido = ['hoje', 'semana', 'mes', 'todos'];
$filtro = in_array($_GET['periodo'] ?? '', $filtroValido, true)
    ? $_GET['periodo']
    : 'hoje';

// Montar a cláusula WHERE de acordo com o filtro selecionado
switch ($filtro) {
    case 'semana':
        $whereData = "WHERE a.data_agendamento BETWEEN
            DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND
            DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)";
        $subtitulo = 'Agenda da semana';
        break;
    case 'mes':
        $whereData = "WHERE YEAR(a.data_agendamento) = YEAR(CURDATE())
                        AND MONTH(a.data_agendamento) = MONTH(CURDATE())";
        $subtitulo = 'Agenda do mês';
        break;
    case 'todos':
        $whereData = "";
        $subtitulo = 'Todos os agendamentos';
        break;
    default: // hoje
        $whereData = "WHERE a.data_agendamento = CURDATE()";
        $subtitulo = 'Agenda de hoje';
        break;
}

// Agenda com todos os nomes das entidades relacionadas
$sql = "
    SELECT
        a.id_agendamento,
        a.data_agendamento,
        a.horario,
        a.status,
        c.nome        AS nome_cliente,
        b.nome        AS nome_barbeiro,
        s.nome_servico,
        s.valor
    FROM agendamento a
    JOIN cliente  c ON c.id_cliente  = a.id_cliente
    JOIN barbeiro b ON b.id_barbeiro = a.id_barbeiro
    JOIN servico  s ON s.id_servico  = a.id_servico
    {$whereData}
    ORDER BY a.data_agendamento DESC, a.horario ASC
";
$stmt = $db->prepare($sql);
$stmt->execute();
$agendamentos = $stmt->fetchAll();

// Estatísticas — uma query com CASE WHEN evita múltiplas consultas
$sqlStats = "
    SELECT
        COUNT(*)                                                AS total,
        SUM(CASE WHEN a.status = 'Confirmado' THEN 1 ELSE 0 END) AS confirmados,
        SUM(CASE WHEN a.status = 'Pendente'   THEN 1 ELSE 0 END) AS pendentes,
        SUM(CASE WHEN a.status = 'Cancelado'  THEN 1 ELSE 0 END) AS cancelados,
        SUM(CASE WHEN a.status = 'Confirmado' THEN s.valor ELSE 0 END) AS receita
    FROM agendamento a
    JOIN servico s ON s.id_servico = a.id_servico
    {$whereData}
";
$stats = $db->query($sqlStats)->fetch();

$hoje = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('d/m/Y');

require_once __DIR__ . '/includes/header.php';

function badgeStatus(string $status): string {
    $map = [
        'Pendente'   => 'badge-pendente',
        'Confirmado' => 'badge-confirmado',
        'Cancelado'  => 'badge-cancelado',
    ];
    $icon = ['Pendente' => '⏳', 'Confirmado' => '✅', 'Cancelado' => '❌'];
    $cls  = $map[$status] ?? 'badge-pendente';
    return '<span class="badge ' . $cls . '">' . ($icon[$status] ?? '') . ' ' . htmlspecialchars($status) . '</span>';
}

function formatarData(string $data): string {
    $dt = DateTime::createFromFormat('Y-m-d', $data);
    return $dt ? $dt->format('d/m/Y') : htmlspecialchars($data);
}
?>

<!-- Topbar -->
<div class="topbar">
  <div>
    <h2 class="page-title">Dashboard</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px"><?= htmlspecialchars($subtitulo) ?> — <?= $hoje ?></p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/agendamentos/form.php" class="btn btn-primary">
      <span>➕</span> Novo Agendamento
    </a>
  </div>
</div>

<!-- Filtros de período -->
<div class="filter-bar">
  <?php
  $filtros = [
      'hoje'   => '📅 Hoje',
      'semana' => '📆 Semana',
      'mes'    => '🗓️ Mês',
      'todos'  => '📋 Todos',
  ];
  foreach ($filtros as $key => $label): ?>
    <a href="?periodo=<?= $key ?>"
       class="filter-chip <?= $filtro === $key ? 'filter-active' : '' ?>"
       id="filter-<?= $key ?>">
      <?= $label ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Cards de resumo -->
<div class="stats-grid">
  <div class="card">
    <p class="card-title">📅 Total</p>
    <p class="card-value"><?= (int)$stats['total'] ?></p>
  </div>
  <div class="card">
    <p class="card-title">✅ Confirmados</p>
    <p class="card-value green"><?= (int)$stats['confirmados'] ?></p>
  </div>
  <div class="card">
    <p class="card-title">⏳ Pendentes</p>
    <p class="card-value gold"><?= (int)$stats['pendentes'] ?></p>
  </div>
  <div class="card">
    <p class="card-title">❌ Cancelados</p>
    <p class="card-value red"><?= (int)$stats['cancelados'] ?></p>
  </div>
  <div class="card">
    <p class="card-title">💰 Receita Confirmada</p>
    <p class="card-value green" style="font-size:1.6rem">
      R$ <?= number_format((float)$stats['receita'], 2, ',', '.') ?>
    </p>
  </div>
</div>

<!-- Tabela da agenda -->
<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>#</th>
        <?php if ($filtro !== 'hoje'): ?><th>Data</th><?php endif; ?>
        <th>Horário</th>
        <th>Cliente</th>
        <th>Barbeiro</th>
        <th>Serviço</th>
        <th>Valor</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($agendamentos)): ?>
      <tr>
        <td colspan="<?= $filtro !== 'hoje' ? 9 : 8 ?>">
          <div class="empty-state">
            <div class="empty-icon">📅</div>
            <p>Nenhum agendamento encontrado para este período.</p>
          </div>
        </td>
      </tr>
      <?php else: foreach ($agendamentos as $i => $ag): ?>
      <tr>
        <td style="color:var(--text-muted);font-size:.8rem"><?= $i + 1 ?></td>
        <?php if ($filtro !== 'hoje'): ?>
        <td style="white-space:nowrap"><?= formatarData($ag['data_agendamento']) ?></td>
        <?php endif; ?>
        <td><strong><?= htmlspecialchars(substr($ag['horario'], 0, 5)) ?></strong></td>
        <td><?= htmlspecialchars($ag['nome_cliente']) ?></td>
        <td><?= htmlspecialchars($ag['nome_barbeiro']) ?></td>
        <td><?= htmlspecialchars($ag['nome_servico']) ?></td>
        <td>R$ <?= number_format((float)$ag['valor'], 2, ',', '.') ?></td>
        <td><?= badgeStatus($ag['status']) ?></td>
        <td>
          <?php if ($ag['status'] === 'Pendente'): ?>
          <form method="POST" action="/barberpro/agendamentos/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="id_agendamento" value="<?= (int)$ag['id_agendamento'] ?>">
            <input type="hidden" name="acao" value="confirmar">
            <button type="submit" class="btn btn-success btn-sm">✅ Confirmar</button>
          </form>
          <form method="POST" action="/barberpro/agendamentos/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="id_agendamento" value="<?= (int)$ag['id_agendamento'] ?>">
            <input type="hidden" name="acao" value="cancelar">
            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Cancelar este agendamento?">❌ Cancelar</button>
          </form>
          <?php endif; ?>
          <a href="/barberpro/agendamentos/form.php?id=<?= (int)$ag['id_agendamento'] ?>" class="btn btn-ghost btn-sm">✏️</a>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
