<?php
include './header.php';  // Mantém sidebar, Bootstrap e session_start()




try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// ==================== FUNÇÕES AUXILIARES ====================

function carregarDadosSelects($pdo) {
    $produtos = $pdo->query("SELECT id, codigo, nome, estoque_atual FROM produtos WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    $fornecedores = $pdo->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    $clientes = $pdo->query("SELECT id, nome FROM clientes WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    return compact('produtos', 'fornecedores', 'clientes');
}

function processarMovimentacao($pdo, $post, $user_id) {
    $produto_id = (int)$post['produto_id'];
    $tipo = $post['tipo'];
    $quantidade = (float)str_replace(',', '.', $post['quantidade']);
    $observacao = trim($post['observacao'] ?? '');
    $fornecedor_id = !empty($post['fornecedor_id']) ? (int)$post['fornecedor_id'] : null;
    $cliente_id = ($tipo === 'saida') ? (int)$post['cliente_id'] : null;

    if ($quantidade <= 0) {
        throw new Exception("A quantidade deve ser maior que zero.");
    }
    if ($tipo === 'entrada' && empty($fornecedor_id)) {
        throw new Exception("Selecione um fornecedor para entrada.");
    }
    if ($tipo === 'saida' && empty($cliente_id)) {
        throw new Exception("Selecione um cliente para saída.");
    }

    if ($tipo === 'saida') {
        $stmt = $pdo->prepare("SELECT estoque_atual FROM produtos WHERE id = ? AND ativo = 1");
        $stmt->execute([$produto_id]);
        $estoque = $stmt->fetchColumn();
        if ($estoque === false) throw new Exception("Produto não encontrado.");
        if ($estoque < $quantidade) throw new Exception("Estoque insuficiente! Disponível: $estoque");
    }

    $pdo->beginTransaction();

    $sql = "INSERT INTO movimentacoes_estoque 
            (produto_id, tipo, quantidade, observacao, usuario_id, fornecedor_id, cliente_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $pdo->prepare($sql)->execute([$produto_id, $tipo, $quantidade, $observacao, $user_id, $fornecedor_id, $cliente_id]);

    $operacao = $tipo === 'entrada' ? '+' : '-';
    $pdo->prepare("UPDATE produtos SET estoque_atual = estoque_atual $operacao ? WHERE id = ?")
        ->execute([$quantidade, $produto_id]);

    $pdo->commit();
}

// ==================== PROCESSAMENTO ====================
$mensagem = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
      
        $mensagem = '<div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-2"></i> Movimentação registrada com sucesso!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                     </div>';
    } catch (Exception $e) {
        $erro = '<div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i> Erro: ' . htmlspecialchars($e->getMessage()) . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                 </div>';
    }
}

// Carrega dados
['produtos' => $produtos, 'fornecedores' => $fornecedores, 'clientes' => $clientes] = carregarDadosSelects($pdo);
$produtos_json = json_encode(array_column($produtos, null, 'id'));
?>

<main class="main-content">
    <div class="container-fluid py-4">
        <h2 class="fw-bold mb-4">Movimentação de Estoque</h2>

        <?php echo $mensagem ?? $erro ?? ''; ?>

        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-5">
                        <form method="POST" id="formMovimentacao">
                            <div class="row g-4">

                                <!-- Produto + Quantidade + Tipo -->
                                <div class="col-lg-7">
                                    <label class="form-label fw-semibold">Produto <span class="text-danger">*</span></label>
                                    <select name="produto_id" id="produto_id" class="form-select form-select-lg" required>
                                        <option value="">Selecione...</option>
                                        <?php foreach ($produtos as $p): ?>
                                            <option value="<?php echo $p['id']; ?>">
                                                <?php echo htmlspecialchars($p['nome'] . ' (' . $p['codigo'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="estoqueInfo" class="mt-2"></div>
                                </div>

                                <div class="col-lg-3">
                                    <label class="form-label fw-semibold">Quantidade <span class="text-danger">*</span></label>
                                    <input type="number" name="quantidade" step="0.01" min="0.01" class="form-control form-control-lg" required>
                                </div>

                                <div class="col-lg-2">
                                    <label class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
                                    <select name="tipo" id="tipo" class="form-select form-select-lg" required>
                                        <option value="entrada">Entrada</option>
                                        <option value="saida">Saída</option>
                                    </select>
                                </div>

                            </div>

                            <!-- Fornecedor e Cliente -->
                            <div class="row g-4 mt-3">
                                <div class="col-lg-6">
                                    <label class="form-label fw-semibold">
                                        Fornecedor 
                                        <span id="fornecedorObrigatorio" class="text-danger" style="display:none;">*</span>
                                    </label>
                                    <select name="fornecedor_id" id="fornecedor_id" class="form-select">
                                        <option value="">Nenhum</option>
                                        <?php foreach ($fornecedores as $f): ?>
                                            <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['nome']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Obrigatório apenas em entradas</small>
                                </div>

                                <div class="col-lg-6" id="divCliente" style="display:none;">
                                    <label class="form-label fw-semibold">Cliente <span class="text-danger">*</span></label>
                                    <select name="cliente_id" class="form-select">
                                        <option value="">Selecione...</option>
                                        <?php foreach ($clientes as $c): ?>
                                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Observação -->
                            <div class="mt-4">
                                <label class="form-label fw-semibold">Observação</label>
                                <textarea name="observacao" class="form-control" rows="3" placeholder="Ex: NF #12345, devolução, uso em OS #10"></textarea>
                            </div>

                            <div class="mt-5 text-end">
                                <button type="submit" class="btn btn-success btn-lg px-5">
                                    <i class="bi bi-check-circle-fill me-2"></i> Registrar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-xl-10 offset-xl-1">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    Fornecedor é obrigatório em entradas. Em saídas, pode ser usado para devoluções.
                </div>
            </div>
        </div>
    </div>
</main>

<script>
const produtosMap = <?php echo $produtos_json; ?>;

document.getElementById('produto_id').addEventListener('change', function() {
    const id = this.value;
    const div = document.getElementById('estoqueInfo');
    if (!id || !produtosMap[id]) {
        div.innerHTML = '';
        return;
    }
    const p = produtosMap[id];
    const badge = p.estoque_atual <= 10 ? 'bg-danger' : 'bg-success';
    div.innerHTML = `<small class="text-muted"><strong>Estoque atual:</strong> <span class="badge ${badge} fs-6">${p.estoque_atual}</span></small>`;
});

document.getElementById('tipo').addEventListener('change', function() {
    const tipo = this.value;
    document.getElementById('divCliente').style.display = tipo === 'saida' ? 'block' : 'none';
    const ast = document.getElementById('fornecedorObrigatorio');
    const sel = document.getElementById('fornecedor_id');
    if (tipo === 'entrada') {
        ast.style.display = 'inline';
        sel.required = true;
    } else {
        ast.style.display = 'none';
        sel.required = false;
    }
});

document.getElementById('tipo').dispatchEvent(new Event('change'));
</script>

</body>
</html>