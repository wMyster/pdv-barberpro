<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$erros = [];
$cliente = ['id_cliente' => '', 'nome' => '', 'cpf' => '', 'telefone' => ''];
$editando = false;

$idEdit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idEdit) {
    $stmt = $db->prepare("SELECT * FROM cliente WHERE id_cliente = :id LIMIT 1");
    $stmt->execute([':id' => $idEdit]);
    $row = $stmt->fetch();
    if ($row) {
        $editando = true;
        $cliente  = $row;
        // Formata CPF para exibição no campo (somente na edição)
        $cpfStr = $cliente['cpf'];
        $cliente['cpf'] = strlen($cpfStr) === 11
            ? substr($cpfStr,0,3).'.'.substr($cpfStr,3,3).'.'.substr($cpfStr,6,3).'-'.substr($cpfStr,9,2)
            : $cpfStr;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $erros[] = 'Requisição inválida.';
    } else {
        $nome     = trim($_POST['nome']     ?? '');
        $cpfRaw   = preg_replace('/\D/', '', $_POST['cpf'] ?? '');   // Remove máscara — armazena só dígitos
        $telefone = trim($_POST['telefone'] ?? '');
        $idPost   = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);

        if (mb_strlen($nome) < 3)       $erros[] = 'Nome deve ter ao menos 3 caracteres.';
        if (strlen($cpfRaw) !== 11)     $erros[] = 'CPF inválido (11 dígitos numéricos).';
        if (strlen($telefone) < 8)      $erros[] = 'Telefone inválido.';

        if (empty($erros)) {
            try {
                if ($idPost > 0) {
                    $stmt = $db->prepare("UPDATE cliente SET nome=:n, cpf=:c, telefone=:t WHERE id_cliente=:id");
                    $stmt->execute([':n'=>$nome,':c'=>$cpfRaw,':t'=>$telefone,':id'=>$idPost]);
                } else {
                    $stmt = $db->prepare("INSERT INTO cliente (nome,cpf,telefone) VALUES (:n,:c,:t)");
                    $stmt->execute([':n'=>$nome,':c'=>$cpfRaw,':t'=>$telefone]);
                }
                $_SESSION['msg'] = ['tipo'=>'success','texto'=>'✅ Cliente salvo com sucesso!'];
                header('Location: /barberpro/clientes/');
                exit;
            } catch (PDOException $e) {
                // CPF duplicado (UNIQUE constraint)
                if ($e->getCode() === '23000') {
                    $erros[] = 'CPF já cadastrado no sistema.';
                } else {
                    error_log('[BarberPro] clientes/form.php: ' . $e->getMessage());
                    $erros[] = 'Erro ao salvar. Tente novamente.';
                }
            }
        }
    }
}

$pageTitle = $editando ? 'Editar Cliente' : 'Novo Cliente';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="topbar">
  <div>
    <h2 class="page-title"><?= $editando ? '✏️ Editar' : '➕ Novo' ?> Cliente</h2>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/clientes/" class="btn btn-ghost">← Voltar</a>
  </div>
</div>

<?php foreach ($erros as $e): ?>
<div class="alert alert-danger" data-auto-dismiss>⚠️ <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
  <form method="POST" action="/barberpro/clientes/form.php<?= $editando ? '?id='.(int)$cliente['id_cliente'] : '' ?>">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="id_cliente" value="<?= (int)($cliente['id_cliente'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label class="form-label" for="nome">Nome completo *</label>
        <input type="text" name="nome" id="nome" class="form-control"
               value="<?= htmlspecialchars($cliente['nome']) ?>"
               placeholder="Ex: João da Silva" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="cpf">CPF * <span style="color:var(--text-muted);font-weight:400">(dado sensível — LGPD)</span></label>
        <input type="text" name="cpf" id="cpf" class="form-control" data-mask="cpf"
               value="<?= htmlspecialchars($cliente['cpf']) ?>"
               placeholder="000.000.000-00" maxlength="14" required
               autocomplete="off">
        <span class="form-hint">🔒 Armazenado de forma protegida.</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="telefone">Telefone / WhatsApp *</label>
        <input type="text" name="telefone" id="telefone" class="form-control" data-mask="phone"
               value="<?= htmlspecialchars($cliente['telefone']) ?>"
               placeholder="(11) 99999-0000" required>
      </div>
    </div>

    <div style="margin-top:24px;display:flex;gap:12px">
      <button type="submit" class="btn btn-primary">💾 Salvar</button>
      <a href="/barberpro/clientes/" class="btn btn-ghost">Cancelar</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
