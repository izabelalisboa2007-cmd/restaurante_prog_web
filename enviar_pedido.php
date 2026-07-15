<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['cargo'] !== 'garcom') {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_cliente      = $conn->real_escape_string(trim($_POST['nome_cliente']));
    $mesa_id           = intval($_POST['mesa_id']);
    $forma_pagamento   = $conn->real_escape_string($_POST['forma_pagamento']);
    $garcom_id         = $_SESSION['usuario_id'];
    
    $itens_carrinho = json_decode($_POST['dados_itens'], true);

    if (empty($itens_carrinho)) {
        echo "<script>alert('Erro: O carrinho de pedidos está vazio.'); window.location.href='garcom.php';</script>";
        exit;
    }

    $conn->begin_transaction();

    try {
        
        $sql_busca_cliente = "SELECT id FROM clientes WHERE nome = '$nome_cliente' LIMIT 1";
        $resultado_busca = $conn->query($sql_busca_cliente);

        if ($resultado_busca && $resultado_busca->num_rows > 0) {
            $dados_cliente = $resultado_busca->fetch_assoc();
            $cliente_id = $dados_cliente['id'];
        } else {
            $sql_cliente = "INSERT INTO clientes (nome) VALUES ('$nome_cliente')";
            if (!$conn->query($sql_cliente)) {
                throw new Exception("Erro ao cadastrar o cliente.");
            }
            $cliente_id = $conn->insert_id;
        }

        $valor_total = 0;
        foreach ($itens_carrinho as $item) {
            $valor_total += ($item['preco'] * $item['quantidade']);
        }

        $sql_pedido = "INSERT INTO pedidos (mesa_id, usuario_garcom_id, cliente_id, status_pedido, forma_pagamento, valor_total) 
                       VALUES ($mesa_id, $garcom_id, $cliente_id, 'pendente', '$forma_pagamento', $valor_total)";
        if (!$conn->query($sql_pedido)) {
            throw new Exception("Erro ao gerar o cabeçalho do pedido.");
        }
        $pedido_id = $conn->insert_id;

        foreach ($itens_carrinho as $item) {
            $cardapio_id     = intval($item['id']);
            $quantidade      = intval($item['quantidade']);
            $preco_unitario  = floatval($item['preco']);

            $sql_item = "INSERT INTO itens_pedido (pedido_id, cardapio_id, quantidade, preco_unitario) 
                         VALUES ($pedido_id, $cardapio_id, $quantidade, $preco_unitario)";
            
            if (!$conn->query($sql_item)) {
                throw new Exception("Erro ao inserir itens no pedido.");
            }
        }

        $sql_mesa = "UPDATE mesas SET status = 'ocupada' WHERE id = $mesa_id";
        $conn->query($sql_mesa);

        $conn->commit();

        echo "<script>alert('Pedido enviado com sucesso para a Cozinha!'); window.location.href='garcom.php';</script>";
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Falha crítica ao enviar pedido: " . $e->getMessage() . "'); window.location.href='garcom.php';</script>";
        exit;
    }

} else {
    header("Location: garcom.php");
    exit;
}
?>