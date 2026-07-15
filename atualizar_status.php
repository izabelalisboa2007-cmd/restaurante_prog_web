<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['cargo'] !== 'cozinheiro') {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pedido_id   = intval($_POST['pedido_id']);
    $novo_status = $conn->real_escape_string($_POST['novo_status']);

    
    $sql_info = "SELECT p.usuario_garcom_id, m.numero_mesa 
                 FROM pedidos p 
                 JOIN mesas m ON p.mesa_id = m.id 
                 WHERE p.id = $pedido_id LIMIT 1";
    $result_info = $conn->query($sql_info);
    
    if ($result_info && $result_info->num_rows > 0) {
        $pedido_dados = $result_info->fetch_assoc();
        $garcom_id   = $pedido_dados['usuario_garcom_id'];
        $numero_mesa = $pedido_dados['numero_mesa'];

        
        $sql_update = "UPDATE pedidos SET status_pedido = '$novo_status' WHERE id = $pedido_id";
        $conn->query($sql_update);

        
        if ($novo_status === 'entregue') {
            $sql_mesa_dispo = "UPDATE pedidos p SET status_pedido = 'entregue' WHERE id = $pedido_id";
            
            $conn->query("UPDATE mesas SET status = 'disponivel' WHERE id = (SELECT mesa_id FROM pedidos WHERE id = $pedido_id)");
        }

        
        $mensagem = "O pedido da Mesa $numero_mesa mudou para: *{$novo_status}*";
        
        $sql_notificacao = "INSERT INTO notificacoes (pedido_id, garcom_id, mensagem) 
                            VALUES ($pedido_id, $garcom_id, '$mensagem')";
        $conn->query($sql_notificacao);
    }

    
    header("Location: cozinha.php");
    exit;
} else {
    header("Location: cozinha.php");
    exit;
}
?>