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
    echo json_encode(['success' => false, 'message' => "Erro ao conectar ao banco."]);
    exit;
}

// ------------------------------------
// VALIDA ID
// ------------------------------------
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => "ID inválido"]);
    exit;
}

// ------------------------------------
// BUSCA PEDIDO
// ------------------------------------
try {

    $sql = "
        SELECT p.id_pedido, p.data_pedido, p.hora_pedido, p.forma_pagamento, p.valor_total,
               pes.nome AS cliente_nome, pes.telefone AS cliente_telefone, pes.endereco AS cliente_endereco
        FROM pedido p
        JOIN pessoa pes ON pes.id_pessoa = p.id_pessoa
        WHERE p.id_pedido = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => "Pedido não encontrado"]);
        exit;
    }

    $pedido = $res->fetch_assoc();

    // ------------------------------------
    // ITENS DO PEDIDO
    // ------------------------------------
    $sqlItens = "
        SELECT ip.id_produto, pr.nome_produto, ip.quantidade, pr.preco_unitario
        FROM item_pedido ip
        JOIN produto pr ON pr.id_produto = ip.id_produto
        WHERE ip.id_pedido = ?
    ";

    $stmt2 = $conn->prepare($sqlItens);
    $stmt2->bind_param("i", $id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();

    $itens = [];
    while ($i = $res2->fetch_assoc()) {
        $i['preco_unitario'] = floatval($i['preco_unitario']);
        $i['quantidade']     = intval($i['quantidade']);
        $i['id_produto']     = intval($i['id_produto']);
        $itens[] = $i;
    }

    // ------------------------------------
    // TODOS OS PRODUTOS
    // ------------------------------------
    $resProdutos = $conn->query("SELECT id_produto, nome_produto, preco_unitario FROM produto");
    $produtos = [];
    while ($p = $resProdutos->fetch_assoc()) {
        $p['preco_unitario'] = floatval($p['preco_unitario']);
        $p['id_produto'] = intval($p['id_produto']);
        $produtos[] = $p;
    }

    // ------------------------------------
    // RETORNO FINAL
    // ------------------------------------
    echo json_encode([
        'success' => true,
        'pedido' => [
            'id_pedido'      => intval($pedido['id_pedido']),
            'data'           => $pedido['data_pedido'],
            'hora'           => $pedido['hora_pedido'],
            'forma_pagamento'=> $pedido['forma_pagamento'],
            'valor_total'    => floatval($pedido['valor_total']),
            'cliente' => [
                'nome'      => $pedido['cliente_nome'],
                'telefone'  => $pedido['cliente_telefone'],
                'endereco'  => $pedido['cliente_endereco']
            ],
            'itens' => $itens
        ],
        'produtos' => $produtos
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Erro ao buscar pedido."]);
}

$conn->close();
?>