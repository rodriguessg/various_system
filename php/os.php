<?php
include './header.php';



try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

$mensagem = '';

// Primeiro: Crie essas tabelas se ainda não existirem
/*
CREATE TABLE os_materiais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    os_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (os_id) REFERENCES ordens_servico(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);
*/

// Processa ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar_os') {
        $id = $_POST['id'] ?? null;
        $cliente_id = (int)$_POST['cliente_id'];
        $fornecedor_id = $_POST['fornecedor_id'] ? (int)$_POST['fornecedor_id'] : null;
        $descricao = trim($_POST['descricao']);
        $endereco = trim($_POST['endereco'] ?? '');
        $status = $_POST['status'];

        if (empty($cliente_id) || empty($descricao)) {
            $mensagem = '<div class="alert alert-danger">Cliente e descrição são obrigatórios.</div>';
        } else {
            try {
                $pdo->beginTransaction();

                if ($id) {
                    // Atualiza OS
                    $sql = "UPDATE ordens_servico SET cliente_id = ?, fornecedor_id = ?, descricao = ?, endereco = ?, status = ? WHERE id = ?";
                    $pdo->prepare($sql)->execute([$cliente_id, $fornecedor_id, $descricao, $endereco, $status, $id]);
                    $os_id = $id;
                } else {
                    // Cria nova OS
                    $sql = "INSERT INTO ordens_servico (cliente_id, fornecedor_id, descricao, endereco, status) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$cliente_id, $fornecedor_id, $descricao, $endereco, $status]);
                    $os_id = $pdo->lastInsertId();
                }

                // Remove materiais antigos (se edição)
                if ($id) {
                    $pdo->prepare("DELETE FROM os_materiais WHERE os_id = ?")->execute([$os_id]);
                }

                // Adiciona novos materiais
                if (isset($_POST['materiais']) && is_array($_POST['materiais'])) {
                    $stmt = $pdo->prepare("INSERT INTO os_materiais (os_id, produto_id, quantidade) VALUES (?, ?, ?)");
                    foreach ($_POST['materiais'] as $mat) {
                        $produto_id = (int)$mat['produto_id'];
                        $quantidade = (float)str_replace(',', '.', $mat['quantidade']);
                        if ($produto_id && $quantidade > 0) {
                            $stmt->execute([$os_id, $produto_id, $quantidade]);

                            // Se status for concluída, dá saída no estoque
                            if ($status === 'concluida') {
                                $check = $pdo->prepare("SELECT estoque_atual FROM produtos WHERE id = ?");
                                $check->execute([$produto_id]);
                                $estoque = $check->fetchColumn();

                                if ($estoque < $quantidade) {
                                    throw new Exception("Estoque insuficiente para o produto ID $produto_id (necessário: $quantidade, disponível: $estoque)");
                                }

                                $pdo->prepare("UPDATE produtos SET estoque_atual = estoque_atual - ? WHERE id = ?")
                                    ->execute([$quantidade, $produto_id]);

                                // Registra movimentação de saída
                                $pdo->prepare("INSERT INTO movimentacoes_estoque (produto_id, tipo, quantidade, observacao, usuario_id, cliente_id) VALUES (?, 'saida', ?, ?, ?, ?)")
                                    ->execute([$produto_id, $quantidade, "Saída automática - OS #$os_id", $_SESSION['user_id'], $cliente_id]);
                            }
                        }
                    }
                }

                $pdo->commit();
                $mensagem = '<div class="alert alert-success">OS salva com sucesso! Materiais atualizados.</div>';
            } catch (Exception $e) {
                $pdo->rollBack();
                $mensagem = '<div class="alert alert-danger">Erro: ' . $e->getMessage() . '</div>';
            }
        }
    }

    if ($acao === 'excluir' && isset($_POST['id_excluir'])) {
        $id = (int)$_POST['id_excluir'];
        $pdo->prepare("DELETE FROM os_materiais WHERE os_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM ordens_servico WHERE id = ?")->execute([$id]);
        $mensagem = '<div class="alert alert-success">OS excluída com sucesso!</div>';
    }
}

// Busca OS com materiais
$busca = trim($_GET['busca'] ?? '');
$where = "";
$params = [];
if ($busca !== '') {
    $where = "WHERE (c.nome LIKE ? OR os.descricao LIKE ?)";
    $termo = "%$busca%";
    $params = [$termo, $termo];
}

$stmt = $pdo->prepare("
    SELECT os.id, os.descricao, os.endereco, os.status, os.data_criacao,
           c.nome AS cliente_nome, f.nome AS fornecedor_nome
    FROM ordens_servico os
    LEFT JOIN clientes c ON c.id = os.cliente_id
    LEFT JOIN fornecedores f ON f.id = os.fornecedor_id
    $where
    ORDER BY os.data_criacao DESC
");
$stmt->execute($params);
$ordens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Carrega materiais para cada OS (se editar)
function carregarMateriaisOS($pdo, $os_id) {
    $stmt = $pdo->prepare("SELECT om.produto_id, p.nome, p.codigo, om.quantidade FROM os_materiais om JOIN produtos p ON p.id = om.produto_id WHERE om.os_id = ?");
    $stmt->execute([$os_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Listas
$clientes = $pdo->query("SELECT id, nome FROM clientes WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$fornecedores = $pdo->query("SELECT id, nome FROM fornecedores WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$produtos = $pdo->query("SELECT id, nome, codigo, estoque_atual FROM produtos WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movimentação de Estoque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            padding-top: 56px; /* Espaço para navbar fixa */
        }
        .sidebar {
            width: 250px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        @media (max-width: 991.98px) {
            .sidebar {
                width: 100%;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<main class="main-content">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Gestão de Ordens de Serviço (OS)</h2>
            <button class="btn btn-primary" onclick="abrirModalNova()">
                <i class="bi bi-plus-circle"></i> Nova OS
            </button>
        </div>

        <?php if ($mensagem) echo $mensagem; ?>

        <!-- Busca -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="busca" class="form-control" placeholder="Buscar por cliente ou descrição" value="<?php echo htmlspecialchars($busca); ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Buscar</button>
                    </div>
                    <div class="col-md-3">
                        <?php if ($busca): ?><a href="os.php" class="btn btn-outline-secondary w-100">Limpar</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lista de OS -->
        <div class="row">
            <?php foreach ($ordens as $os): 
                $materiais = carregarMateriaisOS($pdo, $os['id']);
            ?>
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">OS #<?php echo $os['id']; ?></h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="abrirModalEditar(<?php echo $os['id']; ?>)"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-outline-danger" onclick="confirmarExclusao(<?php echo $os['id']; ?>)"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                        <div class="card-body">
                            <p><strong>Cliente:</strong> <?php echo htmlspecialchars($os['cliente_nome']); ?></p>
                            <?php if ($os['fornecedor_nome']): ?>
                                <p><strong>Fornecedor:</strong> <?php echo htmlspecialchars($os['fornecedor_nome']); ?></p>
                            <?php endif; ?>
                            <p><strong>Descrição:</strong> <?php echo nl2br(htmlspecialchars($os['descricao'])); ?></p>
                            <?php if ($os['endereco']): ?>
                                <p><strong>Endereço:</strong> <?php echo htmlspecialchars($os['endereco']); ?></p>
                            <?php endif; ?>
                            <p><strong>Status:</strong> 
                                <span class="badge <?php echo $os['status'] == 'pendente' ? 'bg-warning' : ($os['status'] == 'em_andamento' ? 'bg-info' : ($os['status'] == 'concluida' ? 'bg-success' : 'bg-secondary')); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $os['status'])); ?>
                                </span>
                            </p>
                            <?php if (!empty($materiais)): ?>
                                <hr>
                                <h6>Materiais Utilizados</h6>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($materiais as $mat): ?>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><?php echo htmlspecialchars($mat['nome']); ?> (<?php echo $mat['codigo']; ?>)</span>
                                            <span class="badge bg-primary rounded-pill"><?php echo $mat['quantidade']; ?> un</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <small class="text-muted mt-2 d-block">Criada em: <?php echo date('d/m/Y H:i', strtotime($os['data_criacao'])); ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<!-- Modal OS com Materiais -->
<div class="modal fade" id="modalOS" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitulo">Nova Ordem de Serviço</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="acao" value="salvar_os">
                    <input type="hidden" name="id" id="modalId">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Cliente <span class="text-danger">*</span></label>
                            <select name="cliente_id" id="modalCliente" class="form-select" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($clientes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fornecedor (opcional)</label>
                            <select name="fornecedor_id" id="modalFornecedor" class="form-select">
                                <option value="">Nenhum</option>
                                <?php foreach ($fornecedores as $f): ?>
                                    <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label class="form-label">Descrição do Serviço <span class="text-danger">*</span></label>
                        <textarea name="descricao" id="modalDescricao" class="form-control" rows="4" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Endereço do Serviço</label>
                        <input type="text" name="endereco" id="modalEndereco" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="modalStatus" class="form-select">
                            <option value="pendente">Pendente</option>
                            <option value="em_andamento">Em Andamento</option>
                            <option value="concluida">Concluída (dá baixa no estoque)</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                        <div class="form-text">Ao marcar como "Concluída", os materiais serão automaticamente baixados do estoque.</div>
                    </div>

                    <hr>
                    <h5>Materiais Utilizados</h5>
                    <div id="materiaisContainer">
                        <!-- Linhas adicionadas dinamicamente via JS -->
                    </div>
                    <button type="button" class="btn btn-outline-secondary mt-2" onclick="adicionarLinhaMaterial()">
                        <i class="bi bi-plus-circle"></i> Adicionar Material
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Salvar OS</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Dados globais
const produtos = <?php echo json_encode($produtos); ?>;

// Abre modal nova OS
function abrirModalNova() {
    document.getElementById('modalTitulo').textContent = 'Nova Ordem de Serviço';
    document.getElementById('modalId').value = '';
    document.getElementById('modalCliente').value = '';
    document.getElementById('modalFornecedor').value = '';
    document.getElementById('modalDescricao').value = '';
    document.getElementById('modalEndereco').value = '';
    document.getElementById('modalStatus').value = 'pendente';
    document.getElementById('materiaisContainer').innerHTML = '';
    adicionarLinhaMaterial(); // pelo menos uma linha
    new bootstrap.Modal(document.getElementById('modalOS')).show();
}

// Abre modal edição
async function abrirModalEditar(os_id) {
    const response = await fetch(`os_detalhes.php?id=${os_id}`);
    const os = await response.json();

    document.getElementById('modalTitulo').textContent = 'Editar Ordem de Serviço #' + os_id;
    document.getElementById('modalId').value = os_id;
    document.getElementById('modalCliente').value = os.cliente_id || '';
    document.getElementById('modalFornecedor').value = os.fornecedor_id || '';
    document.getElementById('modalDescricao').value = os.descricao || '';
    document.getElementById('modalEndereco').value = os.endereco || '';
    document.getElementById('modalStatus').value = os.status;

    const container = document.getElementById('materiaisContainer');
    container.innerHTML = '';
    if (os.materiais && os.materiais.length > 0) {
        os.materiais.forEach(mat => adicionarLinhaMaterial(mat.produto_id, mat.quantidade));
    } else {
        adicionarLinhaMaterial();
    }

    new bootstrap.Modal(document.getElementById('modalOS')).show();
}

// Adiciona linha de material
function adicionarLinhaMaterial(produto_id = '', quantidade = '') {
    const container = document.getElementById('materiaisContainer');
    const index = container.children.length;
    const div = document.createElement('div');
    div.className = 'row g-3 mb-3 align-items-center';
    div.innerHTML = `
        <div class="col-md-7">
            <select name="materiais[${index}][produto_id]" class="form-select" required>
                <option value="">Selecione um produto...</option>
                ${produtos.map(p => `<option value="${p.id}" ${p.id == produto_id ? 'selected' : ''}>${p.nome} (${p.codigo}) - Estoque: ${p.estoque_atual}</option>`).join('')}
            </select>
        </div>
        <div class="col-md-4">
            <input type="number" step="0.01" name="materiais[${index}][quantidade]" class="form-control" placeholder="Quantidade" value="${quantidade}" required>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    container.appendChild(div);
}

// Confirma exclusão
function confirmarExclusao(id) {
    if (confirm('Tem certeza que deseja excluir esta OS?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id_excluir" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

</body>
</html>