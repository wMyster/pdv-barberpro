<?php
/**
 * agendamentos/index.php — Listagem de todos os agendamentos com JOIN triplo.
 *
 * LÓGICA:
 *  - Filtros por data e status via $_GET (sem interpolação: bind parameters).
 *  - CPF mascarado na listagem, conforme exigência LGPD.
 *  - ORDER BY data DESC, horario ASC: mais recentes primeiro, mais cedo no topo.
 */

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();

// Gera CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Filtros ---
$filtroData   = $_GET['data']   ?? '';
$filtroStatus = $_GET['status'] ?? '';

$where  = ['1=1'];
$params = [];

if ($filtroData && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtroData)) {
    $where[]            = 'a.data_agendamento = :data';
    $params[':data']    = $filtroData;
}
if (in_array($filtroStatus, ['Pendente','Confirmado','Cancelado'], true)) {
    $where[]            = 'a.status = :status';
    $params[':status']  = $filtroStatus;
}

$sql = "
    SELECT
        a.id_agendamento,
        a.data_agendamento,
        a.horario,
        a.status,
        c.nome        AS nome_cliente,
        c.cpf         AS cpf_cliente,
        b.nome        AS nome_barbeiro,
        b.especialidade,
        s.nome_servico,
        s.valor,
        s.tempo_duracao
    FROM agendamento a
    JOIN cliente  c ON c.id_cliente  = a.id_cliente
    JOIN barbeiro b ON b.id_barbeiro = a.id_barbeiro
    JOIN servico  s ON s.id_servico  = a.id_servico
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.data_agendamento DESC, a.horario ASC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$agendamentos = $stmt->fetchAll();

// Feedback de sessão (PRG)
$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

/**
 * Mascara CPF para exibição segura (LGPD).
 * Entrada: string de 11 dígitos  →  Saída: ***.***.XXX-**
 * Mantém os 3 dígitos do meio visíveis apenas para verificação mínima.
 */
function mascaraCpf(string $cpf): string {
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11) return '***.***.***-**';
    return '***.' . substr($cpf, 3, 3) . '.***-**';
}

function badgeStatus(string $status): string {
    $map  = ['Pendente' => 'badge-pendente', 'Confirmado' => 'badge-confirmado', 'Cancelado' => 'badge-cancelado'];
    $icon = ['Pendente' => '⏳', 'Confirmado' => '✅', 'Cancelado' => '❌'];
    return '<span class="badge ' . ($map[$status] ?? '') . '">' . ($icon[$status] ?? '') . ' ' . htmlspecialchars($status) . '</span>';
}

$pageTitle = 'Agendamentos';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Topbar -->
<div class="topbar">
  <div>
    <h2 class="page-title">📅 Agendamentos</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px">
      <?= count($agendamentos) ?> registro(s) encontrado(s)
    </p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/agendamentos/form.php" class="btn btn-primary">➕ Novo</a>
  </div>
</div>

<!-- Flash message -->
<?php if ($msg): ?>
  <div class="alert alert-<?= htmlspecialchars($msg['tipo']) ?>" data-auto-dismiss>
    <?= htmlspecialchars($msg['texto']) ?>
  </div>
<?php endif; ?>

<!-- Filtros -->
<div class="card" style="padding:16px">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <div class="form-group" style="flex:1;min-width:160px">
      <label class="form-label">📅 Data</label>
      <input type="date" name="data" class="form-control" value="<?= htmlspecialchars($filtroData) ?>">
    </div>
    <div class="form-group" style="flex:1;min-width:150px">
      <label class="form-label">🔖 Status</label>
      <select name="status" class="form-control">
        <option value="">Todos</option>
        <?php foreach (['Pendente','Confirmado','Cancelado'] as $s): ?>
          <option value="<?= $s ?>" <?= $filtroStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:flex;gap:8px">
      <button type="submit" class="btn btn-ghost">🔍 Filtrar</button>
      <a href="/barberpro/agendamentos/" class="btn btn-ghost">✖ Limpar</a>
    </div>
  </form>
</div>

<!-- Tabela -->
<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Data</th>
        <th>Horário</th>
        <th>Cliente</th>
        <th>CPF</th>
        <th>Barbeiro</th>
        <th>Serviço</th>
        <th>Valor</th>
        <th>Dur.</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($agendamentos)): ?>
      <tr>
        <td colspan="11">
          <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>Nenhum agendamento encontrado com os filtros selecionados.</p>
          </div>
        </td>
      </tr>
      <?php else: foreach ($agendamentos as $ag): ?>
      <tr>
        <td style="color:var(--text-muted);font-size:.78rem"><?= (int)$ag['id_agendamento'] ?></td>
        <td><?= htmlspecialchars(date('d/m/Y', strtotime($ag['data_agendamento']))) ?></td>
        <td><strong><?= htmlspecialchars(substr($ag['horario'], 0, 5)) ?></strong></td>
        <td><?= htmlspecialchars($ag['nome_cliente']) ?></td>
        <td>
          <!-- CPF mascarado — conformidade LGPD -->
          <span class="cpf-masked" title="Dado protegido (LGPD)">
            <?= mascaraCpf($ag['cpf_cliente']) ?>
          </span>
        </td>
        <td>
          <?= htmlspecialchars($ag['nome_barbeiro']) ?>
          <br><small style="color:var(--text-muted)"><?= htmlspecialchars($ag['especialidade']) ?></small>
        </td>
        <td><?= htmlspecialchars($ag['nome_servico']) ?></td>
        <td>R$ <?= number_format((float)$ag['valor'], 2, ',', '.') ?></td>
        <td style="color:var(--text-muted)"><?= (int)$ag['tempo_duracao'] ?>min</td>
        <td><?= badgeStatus($ag['status']) ?></td>
        <td style="white-space:nowrap">
          <!-- Confirmar -->
          <?php if ($ag['status'] === 'Pendente'): ?>
          <form method="POST" action="/barberpro/agendamentos/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id_agendamento" value="<?= (int)$ag['id_agendamento'] ?>">
            <input type="hidden" name="acao" value="confirmar">
            <input type="hidden" name="redirect" value="/barberpro/agendamentos/">
            <button type="submit" class="btn btn-success btn-sm" title="Confirmar">✅</button>
          </form>
          <!-- Cancelar -->
          <form method="POST" action="/barberpro/agendamentos/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id_agendamento" value="<?= (int)$ag['id_agendamento'] ?>">
            <input type="hidden" name="acao" value="cancelar">
            <input type="hidden" name="redirect" value="/barberpro/agendamentos/">
            <button type="submit" class="btn btn-warning btn-sm" title="Cancelar"
                    data-confirm="Cancelar este agendamento?">⏸</button>
          </form>
          <?php endif; ?>
          <!-- Editar -->
          <a href="/barberpro/agendamentos/form.php?id=<?= (int)$ag['id_agendamento'] ?>"
             class="btn btn-ghost btn-sm" title="Editar">✏️</a>
          <!-- Deletar -->
          <form method="POST" action="/barberpro/agendamentos/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id_agendamento" value="<?= (int)$ag['id_agendamento'] ?>">
            <input type="hidden" name="acao" value="deletar">
            <input type="hidden" name="redirect" value="/barberpro/agendamentos/">
            <button type="submit" class="btn btn-danger btn-sm" title="Excluir"
                    data-confirm="Excluir permanentemente este agendamento?">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
