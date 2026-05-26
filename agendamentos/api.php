<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

// Endpoint restrito a usuários logados
if (empty($_SESSION['usuario'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['erro' => 'Não autorizado']);
    exit;
}

header('Content-Type: application/json');

$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

// Filtra/limpa parâmetros de data básica (YYYY-MM-DD)
$start = substr($start, 0, 10);
$end = substr($end, 0, 10);

$db = getDB();

$sql = "
    SELECT
        a.id_agendamento,
        a.data_agendamento,
        a.horario,
        a.status,
        c.nome AS nome_cliente,
        b.nome AS nome_barbeiro,
        b.id_barbeiro,
        s.nome_servico,
        s.valor,
        s.tempo_duracao
    FROM agendamento a
    JOIN cliente c ON c.id_cliente = a.id_cliente
    JOIN barbeiro b ON b.id_barbeiro = a.id_barbeiro
    JOIN servico s ON s.id_servico = a.id_servico
";

$where = [];
$params = [];

if (!empty($start)) {
    $where[] = "a.data_agendamento >= :start";
    $params[':start'] = $start;
}
if (!empty($end)) {
    $where[] = "a.data_agendamento <= :end";
    $params[':end'] = $end;
}

// Se o usuário logado for barbeiro (não admin), ele só vê sua própria agenda
if ($_SESSION['usuario']['nivel'] === 'Barbeiro' && !empty($_SESSION['usuario']['id_barbeiro'])) {
    $where[] = "a.id_barbeiro = :id_barbeiro";
    $params[':id_barbeiro'] = $_SESSION['usuario']['id_barbeiro'];
}

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY a.data_agendamento ASC, a.horario ASC";

try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $events = [];
    
    // Cores baseadas no status
    $colorMap = [
        'Pendente'   => '#f4a261', // Laranja
        'Confirmado' => '#2dc653', // Verde
        'Cancelado'  => '#e63946'  // Vermelho
    ];

    foreach ($rows as $r) {
        $startDt = $r['data_agendamento'] . 'T' . $r['horario'];
        
        // Calcular o horário de fim somando a duração
        $dt = new DateTime($startDt);
        $dt->modify('+' . $r['tempo_duracao'] . ' minutes');
        $endDt = $dt->format('Y-m-d\TH:i:s');

        $events[] = [
            'id'              => (string)$r['id_agendamento'],
            'title'           => $r['nome_cliente'] . ' - ' . $r['nome_servico'] . ' (' . $r['nome_barbeiro'] . ')',
            'start'           => $startDt,
            'end'             => $endDt,
            'backgroundColor' => $colorMap[$r['status']] ?? '#7209b7',
            'borderColor'     => $colorMap[$r['status']] ?? '#7209b7',
            'textColor'       => '#ffffff',
            'url'             => '/barberpro/agendamentos/form.php?id=' . $r['id_agendamento'],
            'extendedProps'   => [
                'status'   => $r['status'],
                'cliente'  => $r['nome_cliente'],
                'barbeiro' => $r['nome_barbeiro'],
                'servico'  => $r['nome_servico'],
                'valor'    => number_format((float)$r['valor'], 2, ',', '.')
            ]
        ];
    }

    echo json_encode($events);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}
