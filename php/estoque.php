<?php
include './header.php';


try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// ==================== FUNÇÕES AUXILIARES ====================

/**
 * Gera código automático sequencial (PROD-0001, PROD-0002...)
 */
function gerarCodigoProduto($pdo) {
    $stmt = $pdo->query("SELECT codigo FROM produtos WHERE codigo LIKE 'PROD-%' ORDER BY id DESC LIMIT 1");
    $ultimo = $stmt->fetchColumn();
    if ($ultimo) {
        $numero = (int)substr($ultimo, 5) + 1;
        return 'PROD-' . str_pad($numero, 4, '0', STR_PAD_LEFT);
    }
    return 'PROD-0001';
}

/**
 * Processa cadastro ou edição de produto
 */
function processarProduto($pdo, $post) {
    $id = $post['id'] ?? null;
    $codigo = trim($post['codigo']);
    $nome = trim($post['nome']);
    $descricao = trim($post['descricao'] ?? '');
    $unidade = $post['unidade'];
    $preco_custo = (float)str_replace(',', '.', $post['preco_custo'] ?? 0);
    $preco_venda = (float)str_replace(',', '.', $post['preco_venda'] ?? 0);
    $estoque_minimo = (int)($post['estoque_minimo'] ?? 0);

    if (empty($codigo) || empty($nome)) {
        throw new Exception("Código e nome são obrigatórios.");
    }

    if ($id) {
        // Edição
        $sql = "UPDATE produtos SET 
                    codigo = ?, nome = ?, descricao = ?, unidade = ?, 
                    preco_custo = ?, preco_venda = ?, estoque_minimo = ? 
                WHERE id = ?";
        $pdo->prepare($sql)->execute([$codigo, $nome, $descricao, $unidade, $preco_custo, $preco_venda, $estoque_minimo, $id]);
    } else {
        // Novo
        $sql = "INSERT INTO produtos 
                    (codigo, nome, descricao, unidade, preco_custo, preco_venda, estoque_minimo) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$codigo, $nome, $descricao, $unidade, $preco_custo, $preco_venda, $estoque_minimo]);
    }
}

/**
 * Processa exclusão (desativação lógica)
 */
function excluirProduto($pdo, $id) {
    // Verifica se há movimentações
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM movimentacoes_estoque WHERE produto_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception("Não é possível excluir: o produto possui movimentações registradas.");
    }
    $pdo->prepare("UPDATE produtos SET ativo = 0 WHERE id = ?")->execute([$id]);
}

// ==================== PROCESSAMENTO PRINCIPAL ====================
$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['acao'] === 'salvar_produto') {
            processarProduto($pdo, $_POST);
            $mensagem = '<div class="alert alert-success alert-dismissible fade show">
                            Produto salvo com sucesso!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                         </div>';
        } elseif ($_POST['acao'] === 'excluir_produto') {
            excluirProduto($pdo, (int)$_POST['id_excluir']);
            $mensagem = '<div class="alert alert-success alert-dismissible fade show">
                            Produto excluído com sucesso!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                         </div>';
        }
    } catch (Exception $e) {
        $mensagem = '<div class="alert alert-danger alert-dismissible fade show">
                        Erro: ' . htmlspecialchars($e->getMessage()) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                     </div>';
    }
}

// Busca
$busca = trim($_GET['busca'] ?? '');
$where = "WHERE ativo = 1";
$params = [];
if ($busca !== '') {
    $where .= " AND (codigo LIKE ? OR nome LIKE ? OR descricao LIKE ?)";
    $termo = "%$busca%";
    $params = [$termo, $termo, $termo];
}

$stmt = $pdo->prepare("SELECT * FROM produtos $where ORDER BY nome");
$stmt->execute($params);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Controle de Produtos e Estoque</h2>
            <button class="btn btn-primary btn-lg shadow" onclick="abrirModalNovo()">
                <i class="bi bi-plus-circle me-2"></i> Adicionar Produto
            </button>
        </div>

        <?php echo $mensagem; ?>

        <!-- Busca -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-lg-8">
                        <input type="text" name="busca" class="form-control form-control-lg" 
                               placeholder="Buscar por código, nome ou descrição..." value="<?php echo htmlspecialchars($busca); ?>">
                    </div>
                    <div class="col-lg-4">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline-primary btn-lg flex-fill">
                                <i class="bi bi-search me-2"></i> Buscar
                            </button>
                            <?php if ($busca): ?>
                                <a href="estoque.php" class="btn btn-outline-secondary btn-lg">Limpar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th class="ps-4">Código</th>
                                <th>Produto</th>
                                <th>Unidade</th>
                                <th class="text-center">Estoque Atual</th>
                                <th class="text-center">Estoque Mínimo</th>
                                <th class="text-end pe-4">Preço Venda</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($produtos)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        Nenhum produto encontrado.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($produtos as $p): ?>
                                    <tr <?php if ($p['estoque_atual'] <= max(10, $p['estoque_minimo'])) echo 'class="table-danger"'; ?>>
                                        <td class="ps-4 fw-bold"><?php echo htmlspecialchars($p['codigo']); ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($p['nome']); ?></div>
                                            <?php if ($p['descricao']): ?>
                                                <small class="text-muted"><?php echo htmlspecialchars($p['descricao']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($p['unidade']); ?></td>
                                        <td class="text-center">
                                            <span class="badge fs-5 <?php echo $p['estoque_atual'] <= max(10, $p['estoque_minimo']) ? 'bg-danger' : 'bg-success'; ?>">
                                                <?php echo $p['estoque_atual']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center"><?php echo $p['estoque_minimo']; ?></td>
                                        <td class="text-end pe-4 fw-bold">
                                            R$ <?php echo number_format($p['preco_venda'], 2, ',', '.'); ?>
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-outline-primary me-2" 
                                                    onclick="abrirModalEditar(<?php echo htmlspecialchars(json_encode($p)); ?>)"
                                                    title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="confirmarExclusao(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars(addslashes($p['nome'])); ?>')"
                                                    title="Excluir">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Produto -->
<div class="modal fade" id="modalProduto" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitulo">Adicionar Produto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="acao" value="salvar_produto">
                    <input type="hidden" name="id" id="modalId">

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Código <small class="text-muted">(auto-gerado)</small></label>
                            <input type="text" name="codigo" id="modalCodigo" class="form-control" readonly>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nome do Produto <span class="text-danger">*</span></label>
                            <input type="text" name="nome" id="modalNome" class="form-control" required>
                        </div>
                    </div>

                    <div class="row g-3 mt-3">
                        <div class="col-md-8">
                            <label class="form-label">Descrição</label>
                            <textarea name="descricao" id="modalDescricao" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Unidade</label>
                            <select name="unidade" id="modalUnidade" class="form-select">
                                <option value="unidade">Unidade</option>
                                <option value="metro">Metro</option>
                                <option value="kg">Kg</option>
                                <option value="rolo">Rolo</option>
                                <option value="caixa">Caixa</option>
                                <option value="peça">Peça</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mt-3">
                        <div class="col-md-4">
                            <label class="form-label">Preço de Custo (R$)</label>
                            <input type="text" name="preco_custo" id="modalPrecoCusto" class="form-control money" value="0,00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Preço de Venda (R$)</label>
                            <input type="text" name="preco_venda" id="modalPrecoVenda" class="form-control money" value="0,00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estoque Mínimo</label>
                            <input type="number" name="estoque_minimo" id="modalEstoqueMinimo" class="form-control" min="0" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar Produto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Exclusão -->
<div class="modal fade" id="modalExcluir" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="acao" value="excluir_produto">
                <input type="hidden" name="id_excluir" id="excluirId">
                <div class="modal-header text-danger">
                    <h5 class="modal-title">Confirmar Exclusão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Tem certeza que deseja excluir o produto <strong id="excluirNome"></strong>?</p>
                    <p class="small text-muted">Produtos com movimentações não podem ser excluídos.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Excluir</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Máscara monetária brasileira
document.querySelectorAll('.money').forEach(input => {
    input.addEventListener('input', function(e) {
        let v = e.target.value.replace(/\D/g, '');
        v = (v / 100).toFixed(2) + '';
        v = v.replace(".", ",");
        v = v.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        e.target.value = v;
    });
});

function abrirModalNovo() {
    document.getElementById('modalTitulo').textContent = 'Adicionar Produto';
    document.getElementById('modalId').value = '';
    document.getElementById('modalCodigo').value = '<?php echo gerarCodigoProduto($pdo); ?>';
    document.getElementById('modalNome').value = '';
    document.getElementById('modalDescricao').value = '';
    document.getElementById('modalUnidade').value = 'unidade';
    document.getElementById('modalPrecoCusto').value = '0,00';
    document.getElementById('modalPrecoVenda').value = '0,00';
    document.getElementById('modalEstoqueMinimo').value = '0';
    new bootstrap.Modal(document.getElementById('modalProduto')).show();
}

function abrirModalEditar(produto) {
    document.getElementById('modalTitulo').textContent = 'Editar Produto';
    document.getElementById('modalId').value = produto.id;
    document.getElementById('modalCodigo').value = produto.codigo;
    document.getElementById('modalNome').value = produto.nome;
    document.getElementById('modalDescricao').value = produto.descricao || '';
    document.getElementById('modalUnidade').value = produto.unidade;
    document.getElementById('modalPrecoCusto').value = parseFloat(produto.preco_custo).toLocaleString('pt-BR', {minimumFractionDigits: 2});
    document.getElementById('modalPrecoVenda').value = parseFloat(produto.preco_venda).toLocaleString('pt-BR', {minimumFractionDigits: 2});
    document.getElementById('modalEstoqueMinimo').value = produto.estoque_minimo;
    new bootstrap.Modal(document.getElementById('modalProduto')).show();
}

function confirmarExclusao(id, nome) {
    document.getElementById('excluirId').value = id;
    document.getElementById('excluirNome').textContent = nome;
    new bootstrap.Modal(document.getElementById('modalExcluir')).show();
}
</script>

</body>
</html>