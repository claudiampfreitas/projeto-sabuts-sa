<?php
header('Content-Type: application/json; charset=utf-8');

// Evita warnings quebrando o JSON
error_reporting(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// -------------------------------------------------------
// CONEXÃO COM O BANCO (InfinityFree)
// -------------------------------------------------------
try {
    $conn = new mysqli(
        "sql104.infinityfree.com",       // Hostname
        "if0_40545609",                   // Username
        "xk2e2jQLBdntu",                  // Password
        "if0_40545609_espaco_sabuts_sa"   // Database
    );
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['erro' => "Falha na conexão: " . $e->getMessage()]);
    exit;
}

// ----------------------------
// RECEBENDO DADOS
// ----------------------------
$nome      = trim($_POST['nome'] ?? '');
$telefone  = trim($_POST['telefone'] ?? '');
$endereco  = trim($_POST['endereco'] ?? '');
$pagamento = trim($_POST['pagamento'] ?? '');
$itens     = $_POST['item'] ?? [];

if (!$nome || !$telefone || !$endereco || !$pagamento) {
    echo json_encode(['erro' => "Todos os campos são obrigatórios."]);
    exit;
}

// Verifica se tem pelo menos 1 item marcado
$itensValidos = false;
foreach ($itens as $x) {
    if (isset($x['ativo'])) {
        $itensValidos = true;
        break;
    }
}

if (!$itensValidos) {
    echo json_encode(['erro' => "Selecione ao menos 1 item."]);
    exit;
}

$dataHoje  = date("Y-m-d");
$horaAgora = date("H:i:s");

try {

    // -------------------------------------------------------
    // 1. Inserir nova pessoa
    // -------------------------------------------------------
    $cpf_cliente = null;
    $email       = "";

    $stmt = $conn->prepare("
        INSERT INTO pessoa (nome, cpf, email, telefone, endereco)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("sssss", $nome, $cpf_cliente, $email, $telefone, $endereco);
    $stmt->execute();

    $id_pessoa = $conn->insert_id;

    if ($id_pessoa <= 2) {
        throw new Exception("Erro interno: ID de pessoa reservado foi gerado (1 ou 2).");
    }

    // -------------------------------------------------------
    // 2. Criar cliente
    // -------------------------------------------------------
    $stmt = $conn->prepare("INSERT INTO cliente (id_pessoa, data_cadastro) VALUES (?, ?)");
    $stmt->bind_param("is", $id_pessoa, $dataHoje);
    $stmt->execute();

    // -------------------------------------------------------
    // 3. Criar pedido
    // -------------------------------------------------------
    $id_funcionario = 2; // temporário
    $stmt = $conn->prepare("
        INSERT INTO pedido (id_pessoa, id_funcionario, data_pedido, hora_pedido, forma_pagamento, valor_total)
        VALUES (?, ?, ?, ?, ?, 0)
    ");
    $stmt->bind_param("iisss", $id_pessoa, $id_funcionario, $dataHoje, $horaAgora, $pagamento);
    $stmt->execute();

    $id_pedido = $conn->insert_id;

    // -------------------------------------------------------
    // 4. Inserir itens do pedido
    // -------------------------------------------------------
    $valor_total = 0;
    foreach ($itens as $id_produto => $dados) {

        if (!isset($dados['ativo'])) continue;

        $qtd = max(1, intval($dados['qtd']));

        // Pega preço do produto
        $stmt = $conn->prepare("SELECT preco_unitario FROM produto WHERE id_produto=?");
        $stmt->bind_param("i", $id_produto);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows == 0) continue;

        $preco = floatval($res->fetch_assoc()['preco_unitario']);
        $subtotal = $preco * $qtd;
        $valor_total += $subtotal;

        $stmt = $conn->prepare("
            INSERT INTO item_pedido (id_pedido, id_produto, quantidade, subtotal)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iiid", $id_pedido, $id_produto, $qtd, $subtotal);
        $stmt->execute();
    }

    // -------------------------------------------------------
    // 5. Atualiza valor total do pedido
    // -------------------------------------------------------
    $stmt = $conn->prepare("UPDATE pedido SET valor_total=? WHERE id_pedido=?");
    $stmt->bind_param("di", $valor_total, $id_pedido);
    $stmt->execute();

    // -------------------------------------------------------
    // 6. Retorno JSON
    // -------------------------------------------------------
    echo json_encode([
        'success'     => true,
        'id'          => $id_pedido,
        'nome'        => $nome,
        'telefone'    => $telefone,
        'endereco'    => $endereco,
        'pagamento'   => $pagamento,
        'valor_total' => number_format($valor_total, 2, ',', '.')
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(['erro' => $e->getMessage()]);
}

$conn->close();
exit;
?>