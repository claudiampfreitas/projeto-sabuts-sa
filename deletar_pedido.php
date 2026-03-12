<?php
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ----------------------------
// CONEXÃO COM O BANCO (InfinityFree)
// ----------------------------
try {
    $conn = new mysqli(
        "sql104.infinityfree.com",      // Hostname
        "if0_40545609",                  // Username
        "xk2e2jQLBdntu",                 // Password
        "if0_40545609_espaco_sabuts_sa"  // Database
    );
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => "Erro na conexão ao banco."]);
    exit;
}

// ----------------------------
// RECEBENDO IDS[]
// ----------------------------
$ids = $_POST['ids'] ?? [];

if (!is_array($ids) || count($ids) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Nenhum pedido selecionado.'
    ]);
    exit;
}

try {
    // INICIA TRANSAÇÃO
    $conn->begin_transaction();

    foreach ($ids as $id_pedido) {

        $id_pedido = intval($id_pedido);

        if ($id_pedido <= 0) continue;

        // 1) APAGAR ITENS DO PEDIDO
        $stmt = $conn->prepare("DELETE FROM item_pedido WHERE id_pedido = ?");
        $stmt->bind_param("i", $id_pedido);
        $stmt->execute();

        // 2) APAGAR O PEDIDO
        $stmt = $conn->prepare("DELETE FROM pedido WHERE id_pedido = ?");
        $stmt->bind_param("i", $id_pedido);
        $stmt->execute();
    }

    // CONFIRMA ALTERAÇÃO
    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Pedido(s) deletado(s) com sucesso!'
    ]);

} catch (Exception $e) {

    // VOLTA TUDO SE DER ERRO
    $conn->rollback();

    echo json_encode([
        'success' => false,
        'message' => "Erro ao deletar pedido(s): " . $e->getMessage()
    ]);
}

$conn->close();
exit;
?>