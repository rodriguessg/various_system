<?php
session_start();
header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT os.*, c.nome AS cliente_nome, f.nome AS fornecedor_nome
    FROM ordens_servico os
    LEFT JOIN clientes c ON c.id = os.cliente_id
    LEFT JOIN fornecedores f ON f.id = os.fornecedor_id
    WHERE os.id = ?
");
$stmt->execute([$id]);
$os = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$os) {
    echo json_encode(['error' => 'OS not found']);
    exit;
}

$stmt = $pdo->prepare("SELECT produto_id, quantidade FROM os_materiais WHERE os_id = ?");
$stmt->execute([$id]);
$os['materiais'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($os);