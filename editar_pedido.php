<?php
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ----------------------------
// CONEXÃO COM O BANCO REMOTO
// ----------------------------
$hostname = "sql104.infinityfree.com";
$username = "if0_40545609";
$password = "xk2e2jQLBdntu";
$dbname   = "if0_40545609_espaco_sabuts_sa";

try {
    $conn = new mysqli($hostname, $username, $password, $dbname);
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Erro na conexão com o banco."]);
    exit;
}

// ----------------------------
// VALIDA ID DO PEDIDO
// ----------------------------
$id_pedido = intval($_GET['id'] ?? 0);
if ($id_pedido <= 0) {
    echo json_encode(['success' => false, 'message' => "ID do pedido não informado."]);
    exit;
}

try {
    // ----------------------------
    // BUSCA DADOS DO PEDIDO E CLIENTE
    // ----------------------------
    $sql = "
        SELECT p.id_pedido, p.data_pedido, p.hora_pedido, p.forma_pagamento, p.valor_total,
               pes.id_pessoa, pes.nome AS cliente_nome, pes.telefone AS cliente_telefone, pes.endereco AS cliente_endereco
        FROM pedido p
        JOIN pessoa pes ON pes.id_pessoa = p.id_pessoa
        WHERE p.id_pedido = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => "Pedido não encontrado."]);
        exit;
    }

    $pedido = $result->fetch_assoc();

    // ----------------------------
    // BUSCA ITENS DO PEDIDO
    // ----------------------------
    $stmt_itens = $conn->prepare("
        SELECT ip.id_item, ip.quantidade, ip.subtotal,
               pr.id_produto, pr.nome_produto, pr.preco_unitario
        FROM item_pedido ip
        JOIN produto pr ON pr.id_produto = ip.id_produto
        WHERE ip.id_pedido = ?
    ");
    $stmt_itens->bind_param("i", $id_pedido);
    $stmt_itens->execute();
    $result_itens = $stmt_itens->get_result();

    $itens = [];
    while ($item = $result_itens->fetch_assoc()) {
        $itens[] = [
            'id_item' => intval($item['id_item']),
            'id_produto'     => intval($item['id_produto']),
            'nome_produto'   => $item['nome_produto'],
            'quantidade'     => intval($item['quantidade']),
            'preco'          => number_format(floatval($item['preco_unitario']), 2, ',', '.'),
            'subtotal'       => number_format(floatval($item['subtotal']), 2, ',', '.')
        ];
    }

    // ----------------------------
    // MONTA RETORNO JSON
    // ----------------------------
    $saida = [
        'success' => true,
        'pedido' => [
            'id_pedido'   => intval($pedido['id_pedido']),
            'data'        => $pedido['data_pedido'],
            'hora'        => $pedido['hora_pedido'],
            'forma_pagamento' => $pedido['forma_pagamento'],
            'valor_total' => number_format(floatval($pedido['valor_total']), 2, ',', '.'),
            'cliente' => [
                'id_pessoa' => intval($pedido['id_pessoa']),
                'nome'      => $pedido['cliente_nome'],
                'telefone'  => $pedido['cliente_telefone'],
                'endereco'  => $pedido['cliente_endereco']
            ],
            'itens' => $itens
        ]
    ];

    echo json_encode($saida, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Erro ao buscar pedido: " . $e->getMessage()]);
}

$conn->close();
exit;
?>