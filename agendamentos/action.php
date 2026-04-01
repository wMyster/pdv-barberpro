<?php
/**
 * agendamentos/action.php — Processa ações POST (confirmar, cancelar, deletar).
 *
 * SEGURANÇA:
 *  - Só aceita POST. GET redirecionado.
 *  - CSRF token validado antes de qualquer operação no banco.
 *  - id_agendamento validado como inteiro positivo (FILTER_VALIDATE_INT).
 *  - Prepared statement: sem interpolação de dado externo na query.
 *  - Redireciona com header() após ação — padrão PRG (Post/Redirect/Get),
 *    que evita reenvio duplo do formulário ao pressionar F5.
 */

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../db.php';

// Só aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /barberpro/agendamentos/');
    exit;
}

// Gera CSRF token se não existir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Valida CSRF
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $_SESSION['msg'] = ['tipo' => 'danger', 'texto' => 'Requisição inválida (CSRF). Tente novamente.'];
    header('Location: /barberpro/agendamentos/');
    exit;
}

// Valida id_agendamento
$id = filter_input(INPUT_POST, 'id_agendamento', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['msg'] = ['tipo' => 'danger', 'texto' => 'ID de agendamento inválido.'];
    header('Location: /barberpro/agendamentos/');
    exit;
}

$acao = trim($_POST['acao'] ?? '');
$db   = getDB();

try {
    switch ($acao) {
        case 'confirmar':
            /**
             * Só confirma se estiver Pendente.
             * WHERE com status garante idempotência: confirmar duas vezes não causa problema.
             */
            $stmt = $db->prepare(
                "UPDATE agendamento SET status = 'Confirmado'
                 WHERE id_agendamento = :id AND status = 'Pendente'"
            );
            $stmt->execute([':id' => $id]);
            $msg = $stmt->rowCount()
                ? ['tipo' => 'success', 'texto' => '✅ Agendamento confirmado com sucesso!']
                : ['tipo' => 'warning', 'texto' => 'Agendamento não encontrado ou já confirmado.'];
            break;

        case 'cancelar':
            $stmt = $db->prepare(
                "UPDATE agendamento SET status = 'Cancelado'
                 WHERE id_agendamento = :id AND status IN ('Pendente','Confirmado')"
            );
            $stmt->execute([':id' => $id]);
            $msg = $stmt->rowCount()
                ? ['tipo' => 'success', 'texto' => '❌ Agendamento cancelado.']
                : ['tipo' => 'warning', 'texto' => 'Agendamento não pode ser cancelado.'];
            break;

        case 'deletar':
            $stmt = $db->prepare("DELETE FROM agendamento WHERE id_agendamento = :id");
            $stmt->execute([':id' => $id]);
            $msg = ['tipo' => 'success', 'texto' => '🗑️ Agendamento removido.'];
            break;

        default:
            $msg = ['tipo' => 'danger', 'texto' => 'Ação desconhecida.'];
    }
} catch (PDOException $e) {
    error_log('[BarberPro] action.php erro: ' . $e->getMessage());
    $msg = ['tipo' => 'danger', 'texto' => 'Erro ao processar. Tente novamente.'];
}

$_SESSION['msg'] = $msg;
$redirect = $_POST['redirect'] ?? '/barberpro/agendamentos/';
header('Location: ' . filter_var($redirect, FILTER_SANITIZE_URL));
exit;
