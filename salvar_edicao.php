<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ----------------------------------------
// CONEXÃO COM BANCO (InfinityFree)
// ----------------------------------------
try {
    $conn = new mysqli(
        "sql104.infinityfree.com",       // Host
        "if0_40545609",                  // Usuário
        "xk2e2jQLBdntu",                 // Senha
        "if0_40545609_espaco_sabuts_sa"  // DB
    );
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['erro' => 'Falha na conexão: ' . $e->getMessage()]);
    exit;
}

// ----------------------------------------
// RECEBE OS DADOS
// ----------------------------------------
$id_pedido   = intval($_POST['id_pedido'] ?? 0);
$nome        = $_POST['nome'] ?? '';
$telefone    = $_POST['telefone'] ?? '';
$endereco    = $_POST['endereco'] ?? '';
$pagamento   = $_POST['pagamento'] ?? '';
$itens       = $_POST['item'] ?? [];

if ($id_pedido <= 0) {
    echo json_encode(['erro' => 'ID do pedido não informado.']);
    exit;
}

// ----------------------------------------
// BUSCA ID DA PESSOA
// ----------------------------------------
$stmt = $conn->prepare("SELECT id_pessoa FROM pedido WHERE id_pedido=?");
$stmt->bind_param("i", $id_pedido);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode(['erro' => 'Pedido não encontrado.']);
    exit;
}

$id_pessoa = $res->fetch_assoc()['id_pessoa'];

$conn->begin_transaction();

try {
    // ATUALIZA CLIENTE
    $stmt = $conn->prepare("UPDATE pessoa SET nome=?, telefone=?, endereco=? WHERE id_pessoa=?");
    $stmt->bind_param("sssi", $nome, $telefone, $endereco, $id_pessoa);
    $stmt->execute();

    // ATUALIZA FORMA DE PAGAMENTO
    $stmt = $conn->prepare("UPDATE pedido SET forma_pagamento=? WHERE id_pedido=?");
    $stmt->bind_param("si", $pagamento, $id_pedido);
    $stmt->execute();

    // APAGA ITENS ANTIGOS
    $stmt = $conn->prepare("DELETE FROM item_pedido WHERE id_pedido=?");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();

    // INSERE ITENS NOVOS
    $valor_total = 0;
    $stmtItem = $conn->prepare("INSERT INTO item_pedido (id_pedido, id_produto, quantidade, subtotal) VALUES (?, ?, ?, ?)");

    foreach ($itens as $id_produto => $dados) {
        if (!isset($dados['ativo'])) continue;

        $qtd = max(1, intval($dados['qtd']));

        $p = $conn->prepare("SELECT preco_unitario FROM produto WHERE id_produto=?");
        $p->bind_param("i", $id_produto);
        $p->execute();
        $resP = $p->get_result();
        if ($resP->num_rows == 0) continue;

        $preco = floatval($resP->fetch_assoc()['preco_unitario']);
        $subtotal = $preco * $qtd;
        $valor_total += $subtotal;

        $stmtItem->bind_param("iiid", $id_pedido, $id_produto, $qtd, $subtotal);
        $stmtItem->execute();
    }

    // ATUALIZA TOTAL DO PEDIDO
    $stmt = $conn->prepare("UPDATE pedido SET valor_total=? WHERE id_pedido=?");
    $stmt->bind_param("di", $valor_total, $id_pedido);
    $stmt->execute();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'id_pedido' => $id_pedido,
        'valor_total' => number_format($valor_total, 2, ',', '.'),
        'message' => 'Pedido atualizado com sucesso!'
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['erro' => 'Erro ao atualizar: ' . $e->getMessage()]);
}

$conn->close();
exit;
?>