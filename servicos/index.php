<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

$servicos = $db->query("SELECT * FROM servico ORDER BY nome_servico")->fetchAll();

$pageTitle = 'Serviços';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="topbar">
  <div>
    <h2 class="page-title">💈 Serviços</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px"><?= count($servicos) ?> serviço(s) disponíveis</p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/servicos/form.php" class="btn btn-primary">➕ Novo Serviço</a>
  </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= htmlspecialchars($msg['tipo']) ?>" data-auto-dismiss><?= htmlspecialchars($msg['texto']) ?></div>
<?php endif; ?>

<div class="table-wrapper">
  <table>
    <thead>
      <tr><th>#</th><th>Serviço</th><th>Valor</th><th>Duração</th><th>Ações</th></tr>
    </thead>
    <tbody>
      <?php if (empty($servicos)): ?>
      <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">💈</div><p>Nenhum serviço cadastrado.</p></div></td></tr>
      <?php else: foreach ($servicos as $s): ?>
      <tr>
        <td style="color:var(--text-muted);font-size:.78rem"><?= (int)$s['id_servico'] ?></td>
        <td><strong><?= htmlspecialchars($s['nome_servico']) ?></strong></td>
        <td style="color:var(--green);font-weight:600">R$ <?= number_format((float)$s['valor'],2,',','.') ?></td>
        <td style="color:var(--text-muted)"><?= (int)$s['tempo_duracao'] ?> min</td>
        <td>
          <a href="/barberpro/servicos/form.php?id=<?= (int)$s['id_servico'] ?>" class="btn btn-ghost btn-sm">✏️ Editar</a>
          <form method="POST" action="/barberpro/servicos/action.php" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id_servico" value="<?= (int)$s['id_servico'] ?>">
            <input type="hidden" name="acao" value="deletar">
            <button type="submit" class="btn btn-danger btn-sm"
                    data-confirm="Excluir serviço <?= htmlspecialchars($s['nome_servico']) ?>?">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
