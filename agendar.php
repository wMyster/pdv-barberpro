<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$db = getDB();
$erros = [];
$sucesso = '';

// --- Listas dinâmicas do banco ---
try {
    $barbeiros = $db->query("SELECT id_barbeiro, nome, especialidade FROM barbeiro ORDER BY nome")->fetchAll();
    $servicos  = $db->query("SELECT id_servico, nome_servico, valor, tempo_duracao FROM servico ORDER BY nome_servico")->fetchAll();
} catch (PDOException $e) {
    error_log('[BarberPro] agendar.php erro de carga: ' . $e->getMessage());
    $erros[] = 'Falha ao carregar dados do servidor. Tente novamente mais tarde.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valida CSRF
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $erros[] = 'Requisição inválida (CSRF). Recarregue a página.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $cpf = preg_replace('/\D/', '', $_POST['cpf'] ?? ''); // Apenas dígitos
        $telefone = trim($_POST['telefone'] ?? '');
        $id_barbeiro = filter_input(INPUT_POST, 'id_barbeiro', FILTER_VALIDATE_INT);
        $id_servico = filter_input(INPUT_POST, 'id_servico', FILTER_VALIDATE_INT);
        $data_agendamento = trim($_POST['data_agendamento'] ?? '');
        $horario = trim($_POST['horario'] ?? '');

        // Validações básicas
        if (empty($nome)) $erros[] = 'Preencha seu nome.';
        if (strlen($cpf) !== 11) $erros[] = 'CPF inválido. Deve conter 11 dígitos.';
        if (empty($telefone)) $erros[] = 'Preencha seu telefone.';
        if (!$id_barbeiro) $erros[] = 'Selecione o profissional.';
        if (!$id_servico) $erros[] = 'Selecione o serviço.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_agendamento)) $erros[] = 'Data inválida.';
        if (!preg_match('/^\d{2}:\d{2}$/', $horario)) $erros[] = 'Horário inválido.';

        // Verificar expediente comercial
        if (empty($erros)) {
            try {
                $cfgStmt = $db->query("SELECT chave, valor FROM configuracao WHERE chave IN ('inicio_expediente', 'fim_expediente')");
                $cfgs = [];
                while ($row = $cfgStmt->fetch()) {
                    $cfgs[$row['chave']] = $row['valor'];
                }
                $inicioExp = $cfgs['inicio_expediente'] ?? '08:00';
                $fimExp = $cfgs['fim_expediente'] ?? '20:00';

                if ($horario < $inicioExp || $horario > $fimExp) {
                    $erros[] = "Horário indisponível. Nosso expediente é das {$inicioExp} às {$fimExp}.";
                }
            } catch (PDOException $e) {
                // Silencioso
            }
        }

        // Verificar conflitos de horário
        if (empty($erros)) {
            try {
                // Obter tempo de duração do serviço
                $srvStmt = $db->prepare("SELECT tempo_duracao FROM servico WHERE id_servico = :id");
                $srvStmt->execute([':id' => $id_servico]);
                $srvInfo = $srvStmt->fetch();
                $duracaoNova = $srvInfo ? (int)$srvInfo['tempo_duracao'] : 30;

                // Verificar conflitos
                $sqlConflito = "
                    SELECT COUNT(*) AS total FROM agendamento a
                    JOIN servico s ON a.id_servico = s.id_servico
                    WHERE a.id_barbeiro = :id_barbeiro
                      AND a.data_agendamento = :data_agendamento
                      AND a.status != 'Cancelado'
                      AND (:horario_novo < ADDTIME(a.horario, SEC_TO_TIME(s.tempo_duracao * 60))
                           AND ADDTIME(:horario_novo, SEC_TO_TIME(:duracao_nova * 60)) > a.horario)
                ";
                $stmtConflito = $db->prepare($sqlConflito);
                $stmtConflito->execute([
                    ':id_barbeiro' => $id_barbeiro,
                    ':data_agendamento' => $data_agendamento,
                    ':horario_novo' => $horario . ':00',
                    ':duracao_nova' => $duracaoNova
                ]);
                $conflito = $stmtConflito->fetch();

                if ($conflito && (int)$conflito['total'] > 0) {
                    $erros[] = 'Horário indisponível com este profissional. Por favor, escolha outro horário.';
                }
            } catch (PDOException $e) {
                $erros[] = 'Erro ao validar disponibilidade de horário.';
            }
        }

        // Criar/Buscar cliente e inserir agendamento
        if (empty($erros)) {
            try {
                $db->beginTransaction();

                // Buscar cliente pelo CPF
                $stmtCli = $db->prepare("SELECT id_cliente FROM cliente WHERE cpf = :cpf LIMIT 1");
                $stmtCli->execute([':cpf' => $cpf]);
                $cliente = $stmtCli->fetch();

                if ($cliente) {
                    $id_cliente = (int)$cliente['id_cliente'];
                } else {
                    // Cadastra cliente na hora
                    $insCli = $db->prepare("INSERT INTO cliente (nome, cpf, telefone) VALUES (:nome, :cpf, :telefone)");
                    $insCli->execute([
                        ':nome' => $nome,
                        ':cpf' => $cpf,
                        ':telefone' => $telefone
                    ]);
                    $id_cliente = (int)$db->lastInsertId();
                }

                // Insere agendamento como Pendente
                $insAg = $db->prepare("
                    INSERT INTO agendamento (id_cliente, id_barbeiro, id_servico, data_agendamento, horario, status)
                    VALUES (:cli, :bar, :srv, :data, :hora, 'Pendente')
                ");
                $insAg->execute([
                    ':cli' => $id_cliente,
                    ':bar' => $id_barbeiro,
                    ':srv' => $id_servico,
                    ':data' => $data_agendamento,
                    ':hora' => $horario
                ]);

                $db->commit();
                $sucesso = '✅ Seu agendamento foi solicitado com sucesso! Aguarde a confirmação de nossa equipe.';
                
                // Limpar campos após sucesso
                $nome = $cpf = $telefone = $data_agendamento = $horario = '';
                $id_barbeiro = $id_servico = null;
            } catch (PDOException $e) {
                $db->rollBack();
                error_log('[BarberPro] agendar.php erro ao salvar: ' . $e->getMessage());
                $erros[] = 'Erro ao processar sua solicitação. Tente novamente.';
            }
        }
    }
}

// Configurações básicas de layout
$nomeBarbearia = 'BarberPro';
try {
    $cfgName = $db->query("SELECT valor FROM configuracao WHERE chave = 'nome_barbearia' LIMIT 1")->fetch();
    if ($cfgName) {
        $nomeBarbearia = $cfgName['valor'];
    }
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agendamento Online | <?= htmlspecialchars($nomeBarbearia) ?></title>
  <link rel="stylesheet" href="/barberpro/assets/css/style.css">
  <style>
    body {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      background: radial-gradient(circle at center, #1b1b1f 0%, #0d0d0d 100%);
      padding: 20px;
    }
    .booking-container {
      width: 100%;
      max-width: 600px;
      animation: fadeInUp 0.4s ease;
    }
    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .header {
      text-align: center;
      margin-bottom: 28px;
    }
    .header h1 {
      font-family: 'Bebas Neue', sans-serif;
      font-size: 3.2rem;
      color: var(--red);
      letter-spacing: 2px;
      line-height: 1;
      margin-bottom: 4px;
    }
    .header p {
      color: var(--text-muted);
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
  </style>
</head>
<body>

<div class="booking-container">
  <div class="header">
    <h1><?= htmlspecialchars($nomeBarbearia) ?></h1>
    <p>Agende seu horário online em poucos minutos</p>
  </div>

  <?php if (!empty($erros)): ?>
    <div class="alert alert-danger" style="margin-bottom:20px">
      <?php foreach ($erros as $e): ?>
        <div>⚠️ <?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($sucesso)): ?>
    <div class="alert alert-success" style="margin-bottom:20px">
      <?= htmlspecialchars($sucesso) ?>
    </div>
  <?php endif; ?>

  <div class="card">
    <form method="POST" action="agendar.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

      <h3 style="margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 8px; color: var(--red)">📋 Seus Dados</h3>
      
      <div class="form-grid" style="margin-bottom: 24px">
        <div class="form-group">
          <label class="form-label" for="nome">Nome Completo *</label>
          <input type="text" name="nome" id="nome" class="form-control" placeholder="Digite seu nome" value="<?= htmlspecialchars($nome ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="cpf">CPF *</label>
          <input type="text" name="cpf" id="cpf" class="form-control" placeholder="000.000.000-00" data-mask="cpf" value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>" required>
          <span class="form-hint">Apenas para identificação segura (LGPD).</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="telefone">WhatsApp / Telefone *</label>
          <input type="text" name="telefone" id="telefone" class="form-control" placeholder="(00) 00000-0000" data-mask="phone" value="<?= htmlspecialchars($telefone ?? '') ?>" required>
        </div>
      </div>

      <h3 style="margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 8px; color: var(--red)">✂️ Detalhes da Reserva</h3>

      <div class="form-grid" style="margin-bottom: 24px">
        <div class="form-group">
          <label class="form-label" for="id_servico">Serviço *</label>
          <select name="id_servico" id="id_servico" class="form-control" required>
            <option value="">— Selecione o Serviço —</option>
            <?php foreach ($servicos as $s): ?>
              <option value="<?= (int)$s['id_servico'] ?>" <?= isset($id_servico) && $id_servico === (int)$s['id_servico'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nome_servico']) ?> — R$ <?= number_format((float)$s['valor'], 2, ',', '.') ?> (<?= (int)$s['tempo_duracao'] ?>min)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="id_barbeiro">Profissional *</label>
          <select name="id_barbeiro" id="id_barbeiro" class="form-control" required>
            <option value="">— Selecione o Barbeiro —</option>
            <?php foreach ($barbeiros as $b): ?>
              <option value="<?= (int)$b['id_barbeiro'] ?>" <?= isset($id_barbeiro) && $id_barbeiro === (int)$b['id_barbeiro'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($b['nome']) ?> — <?= htmlspecialchars($b['especialidade']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="data_agendamento">Data desejada *</label>
          <input type="date" name="data_agendamento" id="data_agendamento" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($data_agendamento ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="horario">Horário *</label>
          <input type="time" name="horario" id="horario" class="form-control" min="08:00" max="20:00" value="<?= htmlspecialchars($horario ?? '') ?>" required>
        </div>
      </div>

      <div style="display:flex; gap:12px; flex-wrap:wrap">
        <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center">
          📅 Confirmar Agendamento
        </button>
      </div>

    </form>
  </div>
</div>

<script src="/barberpro/assets/js/main.js"></script>
</body>
</html>
