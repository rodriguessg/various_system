<?php
// criar_admin.php - Execute UMA VEZ só para criar o usuário admin

include 'conexao.php'; // Ajuste o caminho se necessário

$nome = "Administrador";
$email = "admin@various.com";
$senha_plana = "admin123"; // Você pode alterar essa senha depois
$senha_hash = password_hash($senha_plana, PASSWORD_DEFAULT);
$cargo = "admin";

$stmt = $conn->prepare("INSERT INTO usuarios (nome, email, senha, cargo) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $nome, $email, $senha_hash, $cargo);

if ($stmt->execute()) {
    echo "Usuário administrador criado com sucesso!<br>";
    echo "E-mail: <strong>admin@various.com</strong><br>";
    echo "Senha: <strong>admin123</strong><br>";
    echo "<hr><small>Apague ou renomeie este arquivo após usar, por segurança.</small>";
} else {
    if ($conn->errno == 1062) { // Duplicate entry
        echo "Usuário já existe. Use os dados abaixo para login.";
    } else {
        echo "Erro: " . $conn->error;
    }
}

$stmt->close();
$conn->close();
?>