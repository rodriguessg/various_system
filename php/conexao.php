<?php
// php/conexao.php - Versão limpa para produção (sem echoes)

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "loja_various";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // Em produção, não mostre detalhes do erro ao usuário
    die("Erro de conexão com o banco de dados.");
    // Ou redirecione: header("Location: erro.html"); exit;
}

$conn->set_charset("utf8mb4");
?>