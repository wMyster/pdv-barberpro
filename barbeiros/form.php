<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$erros    = [];
$barbeiro = ['id_barbeiro' => '', 'nome' => '', 'especialidade' => ''];
$editando = false;

$idEdit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if ($idEdit) {
    $stmt = $db->prepare("SELECT * FROM barbeiro WHERE id_barbeiro = :id LIMIT 1");
    $stmt->execute([':id'=>$idEdit]);
    $row = $stmt->fetch();
    if ($row) { $editando = true; $barbeiro = $row; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $erros[] = 'Requisição inválida.';
    } else {
        $nome  = trim($_POST['nome'] ?? '');
        $espec = trim($_POST['especialidade'] ?? '');
        $idPost = filter_input(INPUT_POST, 'id_barbeiro', FILTER_VALIDATE_INT);

        if (mb_strlen($nome) < 3)  $erros[] = 'Nome deve ter ao menos 3 caracteres.';
        if (mb_strlen($espec) < 3) $erros[] = 'Especialidade deve ter ao menos 3 caracteres.';

        if (empty($erros)) {
            try {
                if ($idPost > 0) {
                    $stmt = $db->prepare("UPDATE barbeiro SET nome=:n, especialidade=:e WHERE id_barbeiro=:id");
                    $stmt->execute([':n'=>$nome,':e'=>$espec,':id'=>$idPost]);
                } else {
                    $stmt = $db->prepare("INSERT INTO barbeiro (nome,especialidade) VALUES (:n,:e)");
                    $stmt->execute([':n'=>$nome,':e'=>$espec]);
                }
                $_SESSION['msg'] = ['tipo'=>'success','texto'=>'✅ Barbeiro salvo!'];
                header('Location: /barberpro/barbeiros/'); exit;
            } catch (PDOException $e) {
                error_log('[BarberPro] barbeiros/form.php: '.$e->getMessage());
                $erros[] = 'Erro ao salvar.';
            }
        }
    }
}

$pageTitle = $editando ? 'Editar Barbeiro' : 'Novo Barbeiro';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="topbar">
  <div><h2 class="page-title"><?= $editando ? '✏️ Editar' : '➕ Novo' ?> Barbeiro</h2></div>
  <div class="topbar-actions"><a href="/barberpro/barbeiros/" class="btn btn-ghost">← Voltar</a></div>
</div>

<?php foreach ($erros as $e): ?>
<div class="alert alert-danger" data-auto-dismiss>⚠️ <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
  <form method="POST" action="/barberpro/barbeiros/form.php<?= $editando ? '?id='.(int)$barbeiro['id_barbeiro'] : '' ?>">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="id_barbeiro" value="<?= (int)($barbeiro['id_barbeiro'] ?? 0) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label" for="nome">Nome *</label>
        <input type="text" name="nome" id="nome" class="form-control"
               value="<?= htmlspecialchars($barbeiro['nome']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="especialidade">Especialidade *</label>
        <input type="text" name="especialidade" id="especialidade" class="form-control"
               value="<?= htmlspecialchars($barbeiro['especialidade']) ?>"
               placeholder="Ex: Corte Degradê e Barba" required>
      </div>
    </div>
    <div style="margin-top:24px;display:flex;gap:12px">
      <button type="submit" class="btn btn-primary">💾 Salvar</button>
      <a href="/barberpro/barbeiros/" class="btn btn-ghost">Cancelar</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
