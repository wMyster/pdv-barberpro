<?php
/**
 * agendamentos/form.php — Criar e editar agendamentos.
 *
 * LÓGICA:
 *  - Se $_GET['id'] existir: modo edição (pre-populate do formulário).
 *  - Cliente, Barbeiro e Serviço são carregados dinamicamente do banco.
 *  - Validação server-side antes de qualquer escrita.
 *  - CPF do cliente nunca é exibido nesta tela (apenas nome).
 */

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();

// Gera CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Listas dinâmicas do banco ---
$clientes  = $db->query("SELECT id_cliente, nome FROM cliente ORDER BY nome")->fetchAll();
$barbeiros = $db->query("SELECT id_barbeiro, nome, especialidade FROM barbeiro ORDER BY nome")->fetchAll();
$servicos  = $db->query("SELECT id_servico, nome_servico, valor, tempo_duracao FROM servico ORDER BY nome_servico")->fetchAll();

// --- Modo edição ---
$editando = false;
$ag = [
    'id_agendamento'   => '',
    'id_cliente'       => '',
    'id_barbeiro'      => '',
    'id_servico'       => '',
    'data_agendamento' => date('Y-m-d'),  // Default: hoje
    'horario'          => '09:00',
    'status'           => 'Pendente',
];

$idEdit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($idEdit) {
    $stmt = $db->prepare("SELECT * FROM agendamento WHERE id_agendamento = :id LIMIT 1");
    $stmt->execute([':id' => $idEdit]);
    $row = $stmt->fetch();
    if ($row) {
        $editando = true;
        $ag = $row;
        $ag['horario'] = substr($ag['horario'], 0, 5); // HH:MM
    }
}

// --- Processar POST ---
$erros = [];
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $erros[] = 'Requisição inválida. Recarregue a página.';
    } else {
        $dados = [
            'id_cliente'       => filter_input(INPUT_POST, 'id_cliente',  FILTER_VALIDATE_INT),
            'id_barbeiro'      => filter_input(INPUT_POST, 'id_barbeiro', FILTER_VALIDATE_INT),
            'id_servico'       => filter_input(INPUT_POST, 'id_servico',  FILTER_VALIDATE_INT),
            'data_agendamento' => trim($_POST['data_agendamento'] ?? ''),
            'horario'          => trim($_POST['horario'] ?? ''),
            'status'           => trim($_POST['status'] ?? 'Pendente'),
        ];

        // Validações
        if (!$dados['id_cliente'])  $erros[] = 'Selecione um cliente.';
        if (!$dados['id_barbeiro']) $erros[] = 'Selecione um barbeiro.';
        if (!$dados['id_servico'])  $erros[] = 'Selecione um serviço.';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dados['data_agendamento'])) {
            $erros[] = 'Data inválida.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $dados['horario'])) {
            $erros[] = 'Horário inválido.';
        }
        if (!in_array($dados['status'], ['Pendente', 'Confirmado', 'Cancelado'], true)) {
            $erros[] = 'Status inválido.';
        }

        if (empty($erros)) {
            try {
                $idPost = filter_input(INPUT_POST, 'id_agendamento', FILTER_VALIDATE_INT);

                if ($idPost > 0) {
                    // UPDATE
                    $stmt = $db->prepare("
                        UPDATE agendamento
                        SET id_cliente = :cli, id_barbeiro = :bar, id_servico = :srv,
                            data_agendamento = :data, horario = :hora, status = :status
                        WHERE id_agendamento = :id
                    ");
                    $stmt->execute([
                        ':cli'    => $dados['id_cliente'],
                        ':bar'    => $dados['id_barbeiro'],
                        ':srv'    => $dados['id_servico'],
                        ':data'   => $dados['data_agendamento'],
                        ':hora'   => $dados['horario'],
                        ':status' => $dados['status'],
                        ':id'     => $idPost,
                    ]);
                    $_SESSION['msg'] = ['tipo' => 'success', 'texto' => '✅ Agendamento atualizado!'];
                } else {
                    // INSERT
                    $stmt = $db->prepare("
                        INSERT INTO agendamento (id_cliente, id_barbeiro, id_servico, data_agendamento, horario, status)
                        VALUES (:cli, :bar, :srv, :data, :hora, :status)
                    ");
                    $stmt->execute([
                        ':cli'    => $dados['id_cliente'],
                        ':bar'    => $dados['id_barbeiro'],
                        ':srv'    => $dados['id_servico'],
                        ':data'   => $dados['data_agendamento'],
                        ':hora'   => $dados['horario'],
                        ':status' => $dados['status'],
                    ]);
                    $_SESSION['msg'] = ['tipo' => 'success', 'texto' => '✅ Agendamento criado com sucesso!'];
                }

                header('Location: /barberpro/agendamentos/');
                exit;

            } catch (PDOException $e) {
                error_log('[BarberPro] form.php erro: ' . $e->getMessage());
                $erros[] = 'Erro ao salvar. Verifique os dados e tente novamente.';
            }
        }
    }
}

$pageTitle = $editando ? 'Editar Agendamento' : 'Novo Agendamento';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="topbar">
  <div>
    <h2 class="page-title"><?= $editando ? '✏️ Editar Agendamento' : '➕ Novo Agendamento' ?></h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px">Preencha os dados abaixo</p>
  </div>
  <div class="topbar-actions">
    <a href="/barberpro/agendamentos/" class="btn btn-ghost">← Voltar</a>
  </div>
</div>

<!-- Erros -->
<?php foreach ($erros as $erro): ?>
  <div class="alert alert-danger" data-auto-dismiss>⚠️ <?= htmlspecialchars($erro) ?></div>
<?php endforeach; ?>

<!-- Formulário -->
<div class="card">
  <form method="POST" action="/barberpro/agendamentos/form.php<?= $editando ? '?id=' . (int)$ag['id_agendamento'] : '' ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="id_agendamento" value="<?= (int)($ag['id_agendamento'] ?? 0) ?>">

    <div class="form-grid">

      <!-- CLIENTE -->
      <div class="form-group">
        <label class="form-label" for="id_cliente">👤 Cliente *</label>
        <select name="id_cliente" id="id_cliente" class="form-control" required>
          <option value="">— Selecione o cliente —</option>
          <?php foreach ($clientes as $c): ?>
            <option value="<?= (int)$c['id_cliente'] ?>"
              <?= (int)$ag['id_cliente'] === (int)$c['id_cliente'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['nome']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <span class="form-hint">
          Cliente não cadastrado? <a href="/barberpro/clientes/form.php">Cadastrar</a>
        </span>
      </div>

      <!-- BARBEIRO -->
      <div class="form-group">
        <label class="form-label" for="id_barbeiro">✂️ Barbeiro *</label>
        <select name="id_barbeiro" id="id_barbeiro" class="form-control" required>
          <option value="">— Selecione o barbeiro —</option>
          <?php foreach ($barbeiros as $b): ?>
            <option value="<?= (int)$b['id_barbeiro'] ?>"
              <?= (int)$ag['id_barbeiro'] === (int)$b['id_barbeiro'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($b['nome']) ?> — <?= htmlspecialchars($b['especialidade']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- SERVIÇO -->
      <div class="form-group">
        <label class="form-label" for="id_servico">💈 Serviço *</label>
        <select name="id_servico" id="id_servico" class="form-control" required>
          <option value="">— Selecione o serviço —</option>
          <?php foreach ($servicos as $s): ?>
            <option value="<?= (int)$s['id_servico'] ?>"
              <?= (int)$ag['id_servico'] === (int)$s['id_servico'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['nome_servico']) ?>
              — R$ <?= number_format((float)$s['valor'], 2, ',', '.') ?>
              (<?= (int)$s['tempo_duracao'] ?>min)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- DATA -->
      <div class="form-group">
        <label class="form-label" for="data_agendamento">📅 Data *</label>
        <input type="date" name="data_agendamento" id="data_agendamento"
               class="form-control"
               value="<?= htmlspecialchars($ag['data_agendamento']) ?>"
               min="<?= date('Y-m-d') ?>"
               required>
      </div>

      <!-- HORÁRIO -->
      <div class="form-group">
        <label class="form-label" for="horario">🕐 Horário *</label>
        <input type="time" name="horario" id="horario"
               class="form-control"
               value="<?= htmlspecialchars($ag['horario']) ?>"
               min="08:00" max="20:00"
               required>
      </div>

      <!-- STATUS (só mostra em edição) -->
      <?php if ($editando): ?>
      <div class="form-group">
        <label class="form-label" for="status">🔖 Status</label>
        <select name="status" id="status" class="form-control">
          <?php foreach (['Pendente','Confirmado','Cancelado'] as $s): ?>
            <option value="<?= $s ?>" <?= $ag['status'] === $s ? 'selected' : '' ?>>
              <?= $s ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
        <input type="hidden" name="status" value="Pendente">
      <?php endif; ?>

    </div><!-- /.form-grid -->

    <div style="margin-top:24px;display:flex;gap:12px;flex-wrap:wrap">
      <button type="submit" class="btn btn-primary">
        <?= $editando ? '💾 Salvar Alterações' : '✅ Criar Agendamento' ?>
      </button>
      <a href="/barberpro/agendamentos/" class="btn btn-ghost">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
