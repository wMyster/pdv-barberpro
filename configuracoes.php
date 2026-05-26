<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$pageTitle = 'Configurações';
require_once __DIR__ . '/includes/header.php';

// Apenas administradores podem acessar
if (!($_SESSION['usuario']['nivel'] === 'Admin')) {
    $_SESSION['msg'] = ['tipo' => 'danger', 'texto' => '⚠️ Acesso negado. Esta área é restrita a administradores.'];
    header('Location: /barberpro/');
    exit;
}

$db = getDB();
$erros = [];
$sucesso = '';

// --- Processar Atualização ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valida CSRF
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $erros[] = 'Requisição inválida (CSRF). Recarregue a página.';
    } else {
        $dados = [
            'nome_barbearia'    => trim($_POST['nome_barbearia'] ?? ''),
            'telefone'          => trim($_POST['telefone'] ?? ''),
            'endereco'          => trim($_POST['endereco'] ?? ''),
            'inicio_expediente' => trim($_POST['inicio_expediente'] ?? '08:00'),
            'fim_expediente'    => trim($_POST['fim_expediente'] ?? '20:00'),
        ];

        // Validações básicas
        if (empty($dados['nome_barbearia'])) $erros[] = 'Preencha o nome da barbearia.';
        if (empty($dados['telefone']))       $erros[] = 'Preencha o telefone de contato.';
        if (empty($dados['endereco']))       $erros[] = 'Preencha o endereço.';
        
        if (!preg_match('/^\d{2}:\d{2}$/', $dados['inicio_expediente'])) $erros[] = 'Horário de início de expediente inválido.';
        if (!preg_match('/^\d{2}:\d{2}$/', $dados['fim_expediente']))    $erros[] = 'Horário de término de expediente inválido.';

        if (empty($erros)) {
            try {
                $stmt = $db->prepare("UPDATE configuracao SET valor = :valor WHERE chave = :chave");
                
                foreach ($dados as $chave => $valor) {
                    $stmt->execute([
                        ':valor' => $valor,
                        ':chave' => $chave
                    ]);
                }
                
                $sucesso = '✅ Configurações salvas com sucesso!';
            } catch (PDOException $e) {
                error_log('[BarberPro] configuracoes.php erro ao salvar: ' . $e->getMessage());
                $erros[] = 'Erro ao salvar as configurações. Tente novamente.';
            }
        }
    }
}

// --- Carregar Configurações Atuais ---
$cfgs = [];
try {
    $stmt = $db->query("SELECT chave, valor FROM configuracao");
    while ($row = $stmt->fetch()) {
        $cfgs[$row['chave']] = $row['valor'];
    }
} catch (PDOException $e) {
    error_log('[BarberPro] configuracoes.php erro ao carregar: ' . $e->getMessage());
    $erros[] = 'Falha ao carregar as configurações do banco de dados.';
}
?>

<div class="topbar">
  <div>
    <h2 class="page-title">⚙️ Configurações do Estabelecimento</h2>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:2px">Altere o branding e as regras gerais de funcionamento do sistema</p>
  </div>
</div>

<!-- Erros e Sucessos -->
<?php foreach ($erros as $erro): ?>
  <div class="alert alert-danger" data-auto-dismiss>⚠️ <?= htmlspecialchars($erro) ?></div>
<?php endforeach; ?>

<?php if (!empty($sucesso)): ?>
  <div class="alert alert-success" data-auto-dismiss><?= htmlspecialchars($sucesso) ?></div>
<?php endif; ?>

<div class="card">
  <form method="POST" action="configuracoes.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

    <h3 style="margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 8px; color: var(--red)">🏢 Branding & Contato</h3>
    
    <div class="form-grid" style="margin-bottom: 28px">
      <div class="form-group">
        <label class="form-label" for="nome_barbearia">Nome da Barbearia *</label>
        <input type="text" name="nome_barbearia" id="nome_barbearia" class="form-control" 
               value="<?= htmlspecialchars($cfgs['nome_barbearia'] ?? 'BarberPro') ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="telefone">Telefone / WhatsApp *</label>
        <input type="text" name="telefone" id="telefone" class="form-control" data-mask="phone"
               value="<?= htmlspecialchars($cfgs['telefone'] ?? '') ?>" required>
      </div>

      <div class="form-group" style="grid-column: span 2">
        <label class="form-label" for="endereco">Endereço Completo *</label>
        <input type="text" name="endereco" id="endereco" class="form-control" 
               value="<?= htmlspecialchars($cfgs['endereco'] ?? '') ?>" required>
      </div>
    </div>

    <h3 style="margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 8px; color: var(--red)">🕒 Regras de Expediente</h3>
    
    <div class="form-grid" style="margin-bottom: 28px">
      <div class="form-group">
        <label class="form-label" for="inicio_expediente">Início do Expediente *</label>
        <input type="time" name="inicio_expediente" id="inicio_expediente" class="form-control"
               value="<?= htmlspecialchars($cfgs['inicio_expediente'] ?? '08:00') ?>" required>
        <span class="form-hint">Nenhum agendamento poderá ser feito antes deste horário.</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="fim_expediente">Fim do Expediente *</label>
        <input type="time" name="fim_expediente" id="fim_expediente" class="form-control"
               value="<?= htmlspecialchars($cfgs['fim_expediente'] ?? '20:00') ?>" required>
        <span class="form-hint">Nenhum agendamento poderá ser feito após este horário.</span>
      </div>
    </div>

    <div style="display:flex; gap:12px; flex-wrap:wrap">
      <button type="submit" class="btn btn-primary">
        💾 Salvar Configurações
      </button>
      <a href="/barberpro/" class="btn btn-ghost">Cancelar</a>
    </div>

  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
