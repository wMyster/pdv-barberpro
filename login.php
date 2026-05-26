<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// Se já estiver logado, redireciona para o dashboard
if (!empty($_SESSION['usuario'])) {
    header('Location: /barberpro/');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Valida CSRF
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $erro = 'Requisição inválida (CSRF). Recarregue a página.';
    } else {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $senha = $_POST['senha'] ?? '';

        if (!$email || empty($senha)) {
            $erro = 'Por favor, preencha todos os campos.';
        } else {
            $db = getDB();
            try {
                $stmt = $db->prepare("SELECT * FROM usuario WHERE email = :email LIMIT 1");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();

                if ($user && password_verify($senha, $user['senha'])) {
                    // Regenera ID da sessão para segurança contra fixação de sessão
                    session_regenerate_id(true);
                    
                    $_SESSION['usuario'] = [
                        'id_usuario'  => (int)$user['id_usuario'],
                        'nome'        => $user['nome'],
                        'email'       => $user['email'],
                        'nivel'       => $user['nivel'],
                        'id_barbeiro' => $user['id_barbeiro'] ? (int)$user['id_barbeiro'] : null,
                    ];
                    
                    header('Location: /barberpro/');
                    exit;
                } else {
                    $erro = 'E-mail ou senha incorretos.';
                }
            } catch (PDOException $e) {
                error_log('[BarberPro] login.php erro: ' . $e->getMessage());
                $erro = 'Erro interno do servidor. Tente novamente mais tarde.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | BarberPro</title>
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
    .login-container {
      width: 100%;
      max-width: 400px;
      animation: zoomIn 0.3s ease;
    }
    @keyframes zoomIn {
      from { opacity: 0; transform: scale(0.95); }
      to   { opacity: 1; transform: scale(1); }
    }
    .login-header {
      text-align: center;
      margin-bottom: 24px;
    }
    .login-header h1 {
      font-family: 'Bebas Neue', sans-serif;
      font-size: 3rem;
      color: var(--red);
      letter-spacing: 3px;
      line-height: 1;
      margin-bottom: 4px;
    }
    .login-header p {
      color: var(--text-muted);
      font-size: 0.85rem;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
  </style>
</head>
<body>

<div class="login-container">
  <div class="login-header">
    <h1>BARBER<span>PRO</span></h1>
    <p>Painel de Gestão Comercial</p>
  </div>

  <?php if (!empty($erro)): ?>
    <div class="alert alert-danger" style="margin-bottom:16px">
      ⚠️ <?= htmlspecialchars($erro) ?>
    </div>
  <?php endif; ?>

  <div class="card">
    <form method="POST" action="login.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

      <div style="display:flex; flex-direction:column; gap:16px">
        
        <div class="form-group">
          <label class="form-label" for="email">E-mail</label>
          <input type="email" name="email" id="email" class="form-control" 
                 placeholder="exemplo@barberpro.com" 
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                 required autofocus>
        </div>

        <div class="form-group">
          <label class="form-label" for="senha">Senha</label>
          <input type="password" name="senha" id="senha" class="form-control" 
                 placeholder="Sua senha" 
                 required>
        </div>

        <button type="submit" class="btn btn-primary" style="justify-content:center; margin-top:8px; width:100%">
          🔑 Acessar Painel
        </button>

      </div>
    </form>
  </div>

  <div style="text-align:center; margin-top:24px">
    <p style="color:var(--text-muted); font-size:0.8rem">
      Acesso demonstrativo: <br>
      <strong style="color:var(--text-main)">admin@barberpro.com.br</strong> / <strong style="color:var(--text-main)">admin123</strong>
    </p>
    <div style="margin-top:16px">
      <a href="/barberpro/agendar.php" class="btn btn-ghost btn-sm" style="font-weight:normal">
        📱 Portal de Agendamento Público
      </a>
    </div>
  </div>
</div>

</body>
</html>
