<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

$barbeiros = $db->query("SELECT id_barbeiro, nome, especialidade FROM barbeiro ORDER BY nome")->fetchAll();

$pageTitle = 'Barbeiros';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="topbar">
  <div>
    <h2 class="page-title">✂️ Barbeiros</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px"><?= count($barbeiros) ?> barbeiro(s) na equipe</p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/barbeiros/form.php" class="btn btn-primary">➕ Novo Barbeiro</a>
  </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= htmlspecialchars($msg['tipo']) ?>" data-auto-dismiss><?= htmlspecialchars($msg['texto']) ?></div>
<?php endif; ?>

<div class="table-wrapper">
  <table>
    <thead>
      <tr><th>#</th><th>Nome</th><th>Especialidade</th><th>Ações</th></tr>
    </thead>
    <tbody>
      <?php if (empty($barbeiros)): ?>
      <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">✂️</div><p>Nenhum barbeiro cadastrado.</p></div></td></tr>
      <?php else: foreach ($barbeiros as $b): ?>
      <tr>
        <td style="color:var(--text-muted);font-size:.78rem"><?= (int)$b['id_barbeiro'] ?></td>
        <td><strong><?= htmlspecialchars($b['nome']) ?></strong></td>
        <td><?= htmlspecialchars($b['especialidade']) ?></td>

        <td>
          <a href="/barberpro/barbeiros/form.php?id=<?= (int)$b['id_barbeiro'] ?>" class="btn btn-ghost btn-sm">✏️ Editar</a>
          <form method="POST" action="/barberpro/barbeiros/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id_barbeiro" value="<?= (int)$b['id_barbeiro'] ?>">
            <input type="hidden" name="acao" value="deletar">
            <button type="submit" class="btn btn-danger btn-sm"
                    data-confirm="Excluir barbeiro <?= htmlspecialchars($b['nome']) ?>?">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
