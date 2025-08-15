<?php
require_once __DIR__ . '/funcoes.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

if ($action === 'disponibilidade') {
    $plano = $_GET['plano'] ?? 'bronze';
    $dias = max(1, min((int)($_GET['dias'] ?? 30), 120));
    $out = disponibilidade_proximos_dias($plano, $dias);
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'checar') {
    $plano = $_GET['plano'] ?? 'bronze';
    $data = $_GET['data'] ?? '';
    $disp = disponibilidade($plano, $data);
    echo json_encode(['disponivel' => $disp], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'locar') {
    require_login();
    $json = json_decode(file_get_contents('php://input'), true);
    $plano = $json['plano'] ?? '';
    $data = $json['data'] ?? '';
    $qtd = (int)($json['qtd'] ?? 1);
    $res = criar_locacao($plano, $data, $qtd, $_SESSION['user']['cpf']);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok'=>false,'msg'=>'Ação inválida']);
