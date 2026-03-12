<?php
header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ------------------------------------
// CONEXÃO COM O BANCO (InfinityFree)
// ------------------------------------
try {
    $conn = new mysqli(
        "sql104.infinityfree.com",      // Hostname
        "if0_40545609",                  // Username
        "xk2e2jQLBdntu",                 // Password
        "if0_40545609_espaco_sabuts_sa"  // Database
    );
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Falha na conexão com o banco."]);
    exit;
}

try {
    // Busca todos os pedidos
    $sql = "
        SELECT p.id_pedido, p.data_pedido, p.hora_pedido, p.forma_pagamento, p.valor_total,
               pes.nome AS cliente_nome, pes.telefone AS cliente_telefone, pes.endereco AS cliente_endereco
        FROM pedido p
        JOIN pessoa pes ON pes.id_pessoa = p.id_pessoa
        ORDER BY p.data_pedido DESC, p.hora_pedido DESC
    ";
    $result = $conn->query($sql);
    $pedidos = [];

    while ($row = $result->fetch_assoc()) {
        $id_pedido = $row['id_pedido'];

        // Busca os itens de cada pedido
        $stmt = $conn->prepare("
            SELECT pr.nome_produto AS nome, ip.quantidade AS qtd, ip.subtotal
            FROM item_pedido ip
            JOIN produto pr ON pr.id_produto = ip.id_produto
            WHERE ip.id_pedido = ?
        ");
        $stmt->bind_param("i", $id_pedido);
        $stmt->execute();
        $res_itens = $stmt->get_result();
        $itens = [];

        while ($item = $res_itens->fetch_assoc()) {
            // Formata subtotal como R$ XX,XX
            $item['subtotal'] = number_format($item['subtotal'], 2, ',', '.');
            $itens[] = $item;
        }

        $pedidos[] = [
            'id_pedido'       => $row['id_pedido'],
            'data_pedido'     => $row['data_pedido'],
            'hora_pedido'     => $row['hora_pedido'],
            'forma_pagamento' => $row['forma_pagamento'],
            'valor_total'     => number_format($row['valor_total'], 2, ',', '.'),
            'cliente'         => [
                'nome'     => $row['cliente_nome'],
                'telefone' => $row['cliente_telefone'],
                'endereco' => $row['cliente_endereco']
            ],
            'itens'           => $itens
        ];
    }

    echo json_encode(['success' => true, 'pedidos' => $pedidos], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
exit;
?>