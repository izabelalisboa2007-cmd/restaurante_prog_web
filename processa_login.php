<?php
session_start();
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $cargo = $conn->real_escape_string($_POST['cargo']);
    $email = $conn->real_escape_string($_POST['email']);
    $senha = $_POST['senha'];

    $sql = "SELECT * FROM usuarios WHERE email = '$email' AND cargo = '$cargo' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $usuario = $result->fetch_assoc();
        $senhaHash = $usuario['senha'] ?? '';
        $senhaCorreta = password_verify($senha, $senhaHash);

        if (!$senhaCorreta && $senha === $senhaHash) {
            $senhaCorreta = true;
            $novoHash = password_hash($senha, PASSWORD_DEFAULT);
            $idUsuario = intval($usuario['id']);
            $conn->query("UPDATE usuarios SET senha = '" . $conn->real_escape_string($novoHash) . "' WHERE id = $idUsuario");
        }

        if ($senhaCorreta) {
            $_SESSION['usuario_id']   = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['cargo']        = $usuario['cargo'];

            if ($usuario['cargo'] == 'administrador') {
                header("Location: admin.php");
            } elseif ($usuario['cargo'] == 'garcom') {
                header("Location: garcom.php");
            } elseif ($usuario['cargo'] == 'cozinheiro') {
                header("Location: cozinha.php");
            }
            exit;
        } else {
            header("Location: index.php?erro=1");
            exit;
        }
    } else {
        header("Location: index.php?erro=1");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>