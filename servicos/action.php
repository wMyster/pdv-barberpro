<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /barberpro/servicos/'); exit; }
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'Requisição inválida.'];
    header('Location: /barberpro/servicos/'); exit;
}

$id = filter_input(INPUT_POST, 'id_servico', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) { $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'ID inválido.']; header('Location: /barberpro/servicos/'); exit; }

try {
    $db->prepare("DELETE FROM servico WHERE id_servico = :id")->execute([':id'=>$id]);
    $_SESSION['msg'] = ['tipo'=>'success','texto'=>'🗑️ Serviço removido.'];
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['msg'] = ['tipo'=>'warning','texto'=>'⚠️ Serviço está em agendamentos e não pode ser excluído.'];
    } else {
        error_log('[BarberPro] servicos/action.php: '.$e->getMessage());
        $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'Erro ao processar.'];
    }
}
header('Location: /barberpro/servicos/'); exit;
