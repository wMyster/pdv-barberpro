<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$erros   = [];
$servico = ['id_servico' => '', 'nome_servico' => '', 'valor' => '', 'tempo_duracao' => ''];
$editando = false;

$idEdit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if ($idEdit) {
    $stmt = $db->prepare("SELECT * FROM servico WHERE id_servico = :id LIMIT 1");
    $stmt->execute([':id'=>$idEdit]);
    $row = $stmt->fetch();
    if ($row) { $editando = true; $servico = $row; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $erros[] = 'Requisição inválida.';
    } else {
        $nome  = trim($_POST['nome_servico']  ?? '');
        // Valor: aceita vírgula (formato BR) → converte para ponto antes de salvar
        $valor = (float) str_replace(',', '.', $_POST['valor'] ?? '0');
        $tempo = filter_input(INPUT_POST, 'tempo_duracao', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $idPost = filter_input(INPUT_POST, 'id_servico', FILTER_VALIDATE_INT);

        if (mb_strlen($nome) < 3)  $erros[] = 'Nome do serviço muito curto.';
        if ($valor <= 0)           $erros[] = 'Valor deve ser maior que zero.';
        if (!$tempo)               $erros[] = 'Duração deve ser maior que zero (em minutos).';

        if (empty($erros)) {
            try {
                if ($idPost > 0) {
                    $stmt = $db->prepare("UPDATE servico SET nome_servico=:n, valor=:v, tempo_duracao=:t WHERE id_servico=:id");
                    $stmt->execute([':n'=>$nome,':v'=>$valor,':t'=>$tempo,':id'=>$idPost]);
                } else {
                    $stmt = $db->prepare("INSERT INTO servico (nome_servico,valor,tempo_duracao) VALUES (:n,:v,:t)");
                    $stmt->execute([':n'=>$nome,':v'=>$valor,':t'=>$tempo]);
                }
                $_SESSION['msg'] = ['tipo'=>'success','texto'=>'✅ Serviço salvo!'];
                header('Location: /barberpro/servicos/'); exit;
            } catch (PDOException $e) {
                error_log('[BarberPro] servicos/form.php: '.$e->getMessage());
                $erros[] = 'Erro ao salvar.';
            }
        }
    }
}

$pageTitle = $editando ? 'Editar Serviço' : 'Novo Serviço';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="topbar">
  <div><h2 class="page-title"><?= $editando ? '✏️ Editar' : '➕ Novo' ?> Serviço</h2></div>
  <div class="topbar-actions"><a href="/barberpro/servicos/" class="btn btn-ghost">← Voltar</a></div>
</div>

<?php foreach ($erros as $e): ?>
<div class="alert alert-danger" data-auto-dismiss>⚠️ <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card">
  <form method="POST" action="/barberpro/servicos/form.php<?= $editando ? '?id='.(int)$servico['id_servico'] : '' ?>">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="id_servico" value="<?= (int)($servico['id_servico'] ?? 0) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label" for="nome_servico">Nome do Serviço *</label>
        <input type="text" name="nome_servico" id="nome_servico" class="form-control"
               value="<?= htmlspecialchars($servico['nome_servico']) ?>"
               placeholder="Ex: Corte + Barba" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="valor">Valor (R$) *</label>
        <input type="number" name="valor" id="valor" class="form-control"
               value="<?= htmlspecialchars((string)$servico['valor']) ?>"
               step="0.01" min="0.01" placeholder="0,00" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="tempo_duracao">Duração (minutos) *</label>
        <input type="number" name="tempo_duracao" id="tempo_duracao" class="form-control"
               value="<?= htmlspecialchars((string)$servico['tempo_duracao']) ?>"
               step="5" min="5" max="180" placeholder="30" required>
        <span class="form-hint">Informe em minutos (ex: 30, 45, 60).</span>
      </div>
    </div>
    <div style="margin-top:24px;display:flex;gap:12px">
      <button type="submit" class="btn btn-primary">💾 Salvar</button>
      <a href="/barberpro/servicos/" class="btn btn-ghost">Cancelar</a>
    </div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
