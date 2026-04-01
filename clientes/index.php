<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

$clientes = $db->query("SELECT id_cliente, nome, cpf, telefone FROM cliente ORDER BY nome")->fetchAll();

/**
 * CPF mascarado (LGPD). Apenas 3 dígitos centrais visíveis.
 */
function mascaraCpf(string $cpf): string {
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11) return '***.***.***-**';
    return '***.' . substr($cpf, 3, 3) . '.***-**';
}

$pageTitle = 'Clientes';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="topbar">
  <div>
    <h2 class="page-title">👤 Clientes</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px"><?= count($clientes) ?> cliente(s) cadastrado(s)</p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/clientes/form.php" class="btn btn-primary">➕ Novo Cliente</a>
  </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= htmlspecialchars($msg['tipo']) ?>" data-auto-dismiss>
  <?= htmlspecialchars($msg['texto']) ?>
</div>
<?php endif; ?>

<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Nome</th>
        <th>CPF</th>
        <th>Telefone</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($clientes)): ?>
      <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">👤</div><p>Nenhum cliente cadastrado.</p></div></td></tr>
      <?php else: foreach ($clientes as $c): ?>
      <tr>
        <td style="color:var(--text-muted);font-size:.78rem"><?= (int)$c['id_cliente'] ?></td>
        <td><?= htmlspecialchars($c['nome']) ?></td>
        <td><span class="cpf-masked" title="Dado protegido (LGPD)"><?= mascaraCpf($c['cpf']) ?></span></td>
        <td><?= htmlspecialchars($c['telefone']) ?></td>

        <td>
          <a href="/barberpro/clientes/form.php?id=<?= (int)$c['id_cliente'] ?>" class="btn btn-ghost btn-sm">✏️ Editar</a>
          <form method="POST" action="/barberpro/clientes/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id_cliente" value="<?= (int)$c['id_cliente'] ?>">
            <input type="hidden" name="acao" value="deletar">
            <button type="submit" class="btn btn-danger btn-sm"
                    data-confirm="Excluir cliente <?= htmlspecialchars($c['nome']) ?>? Isso falhará se houver agendamentos vinculados.">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
