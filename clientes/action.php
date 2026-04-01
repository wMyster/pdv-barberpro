<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /barberpro/clientes/'); exit; }
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'Requisição inválida.'];
    header('Location: /barberpro/clientes/'); exit;
}

$id   = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
$acao = trim($_POST['acao'] ?? '');

if (!$id) { $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'ID inválido.']; header('Location: /barberpro/clientes/'); exit; }

try {
    if ($acao === 'deletar') {
        $stmt = $db->prepare("DELETE FROM cliente WHERE id_cliente = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['msg'] = ['tipo'=>'success','texto'=>'🗑️ Cliente removido.'];
    }
} catch (PDOException $e) {
    // FK constraint: cliente possui agendamentos
    if ($e->getCode() === '23000') {
        $_SESSION['msg'] = ['tipo'=>'warning','texto'=>'⚠️ Não é possível excluir: cliente possui agendamentos vinculados.'];
    } else {
        error_log('[BarberPro] clientes/action.php: '.$e->getMessage());
        $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'Erro ao processar.'];
    }
}

header('Location: /barberpro/clientes/'); exit;
