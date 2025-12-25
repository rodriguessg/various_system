<?php
// php/autenticar.php

session_start();

// NÃO coloque nenhum echo, espaço ou HTML antes disto!
header('Content-Type: application/json');

// Inclui conexão
require_once 'conexao.php';

// Resposta padrão
$resposta = ['sucesso' => false, 'mensagem' => 'Erro desconhecido.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $resposta['mensagem'] = 'Método não permitido.';
    echo json_encode($resposta);
    exit;
}

$email = $_POST['email'] ?? '';
$senha = $_POST['senha'] ?? '';

if (empty($email) || empty($senha)) {
    $resposta['mensagem'] = 'E-mail e senha são obrigatórios.';
    echo json_encode($resposta);
    exit;
}

// Busca o usuário
$stmt = $conn->prepare("SELECT id, nome, senha, cargo FROM usuarios WHERE email = ?");
if (!$stmt) {
    $resposta['mensagem'] = 'Erro no banco de dados.';
    echo json_encode($resposta);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $usuario = $result->fetch_assoc();
    
    if (password_verify($senha, $usuario['senha'])) {
        // Login sucesso
        $_SESSION['usuario_id']    = $usuario['id'];
        $_SESSION['usuario_nome']  = $usuario['nome'];
        $_SESSION['usuario_cargo'] = $usuario['cargo'];
        
        $resposta = ['sucesso' => true];
    } else {
        $resposta['mensagem'] = 'Senha incorreta.';
    }
} else {
    $resposta['mensagem'] = 'E-mail não encontrado.';
}

$stmt->close();
$conn->close();

echo json_encode($resposta);
exit;
?>