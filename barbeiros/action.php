<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

$db = getDB();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /barberpro/barbeiros/'); exit; }
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'Requisição inválida.'];
    header('Location: /barberpro/barbeiros/'); exit;
}

$id = filter_input(INPUT_POST, 'id_barbeiro', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) { $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'ID inválido.']; header('Location: /barberpro/barbeiros/'); exit; }

try {
    $db->prepare("DELETE FROM barbeiro WHERE id_barbeiro = :id")->execute([':id'=>$id]);
    $_SESSION['msg'] = ['tipo'=>'success','texto'=>'🗑️ Barbeiro removido.'];
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['msg'] = ['tipo'=>'warning','texto'=>'⚠️ Barbeiro possui agendamentos vinculados e não pode ser excluído.'];
    } else {
        error_log('[BarberPro] barbeiros/action.php: '.$e->getMessage());
        $_SESSION['msg'] = ['tipo'=>'danger','texto'=>'Erro ao processar.'];
    }
}
header('Location: /barberpro/barbeiros/'); exit;
