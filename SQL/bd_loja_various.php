<?php
// bd_loja_various.php
// Script PHP para criar o banco de dados e tabelas para a loja de equipamentos de iluminação e serviços de drywall.
// Este script usa MySQLi. Certifique-se de ajustar as credenciais de conexão com o banco de dados.
// AVISO: Este script cria o banco de dados se não existir e deleta se existir (para fins de teste). Use com cautela em produção.

$servername = "localhost"; // Altere para o seu servidor
$username = "root"; // Altere para o seu usuário
$password = ""; // Altere para a sua senha
$dbname = "loja_various";

// Criar conexão
$conn = new mysqli($servername, $username, $password);

// Verificar conexão
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

// Deletar banco de dados se existir (para reiniciar)
$sql = "DROP DATABASE IF EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    echo "Banco de dados deletado com sucesso (se existia).<br>";
} else {
    echo "Erro ao deletar banco de dados: " . $conn->error . "<br>";
}

// Criar banco de dados
$sql = "CREATE DATABASE $dbname";
if ($conn->query($sql) === TRUE) {
    echo "Banco de dados criado com sucesso.<br>";
} else {
    echo "Erro ao criar banco de dados: " . $conn->error . "<br>";
}

// Selecionar o banco de dados
$conn->select_db($dbname);

// Criar tabela de usuários para controle de acesso
$sql = "CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    cargo ENUM('admin', 'funcionario', 'gerente') NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Tabela 'usuarios' criada com sucesso.<br>";
} else {
    echo "Erro ao criar tabela 'usuarios': " . $conn->error . "<br>";
}

// Criar tabela de clientes
$sql = "CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telefone VARCHAR(20),
    endereco TEXT,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Tabela 'clientes' criada com sucesso.<br>";
} else {
    echo "Erro ao criar tabela 'clientes': " . $conn->error . "<br>";
}

// Criar tabela de produtos (equipamentos de iluminação e materiais para drywall)
$sql = "CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    preco DECIMAL(10,2) NOT NULL,
    quantidade_estoque INT DEFAULT 0,
    categoria ENUM('iluminacao', 'drywall', 'outros') NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Tabela 'produtos' criada com sucesso.<br>";
} else {
    echo "Erro ao criar tabela 'produtos': " . $conn->error . "<br>";
}

// Criar tabela de entradas de produtos (compras/fornecimentos)
$sql = "CREATE TABLE entradas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    data_entrada DATE NOT NULL,
    fornecedor VARCHAR(100),
    usuario_id INT NOT NULL,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Tabela 'entradas' criada com sucesso.<br>";
} else {
    echo "Erro ao criar tabela 'entradas': " . $conn->error . "<br>";
}

// Criar tabela de saídas de produtos (vendas/saídas)
$sql = "CREATE TABLE saidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    data_saida DATE NOT NULL,
    cliente_id INT,
    usuario_id INT NOT NULL,
    FOREIGN KEY (produto_id) REFERENCES produtos(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Tabela 'saidas' criada com sucesso.<br>";
} else {
    echo "Erro ao criar tabela 'saidas': " . $conn->error . "<br>";
}

// Criar tabela de ordens de serviço (para serviços de drywall)
$sql = "CREATE TABLE ordens_servico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    descricao TEXT NOT NULL,
    data_servico DATE NOT NULL,
    status ENUM('pendente', 'em_andamento', 'concluido', 'cancelado') DEFAULT 'pendente',
    valor DECIMAL(10,2),
    usuario_id INT NOT NULL,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Tabela 'ordens_servico' criada com sucesso.<br>";
} else {
    echo "Erro ao criar tabela 'ordens_servico': " . $conn->error . "<br>";
}

// Fechar conexão
$conn->close();

echo "Banco de dados e tabelas criados com sucesso!";
?>