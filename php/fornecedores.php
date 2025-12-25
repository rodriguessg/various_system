<?php
include './header.php';


try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

$mensagem = '';

// Processa ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar') {
        $id = $_POST['id'] ?? null;
        $nome = trim($_POST['nome']);
        $cnpj = trim($_POST['cnpj'] ?? '');
        $endereco = trim($_POST['endereco'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($nome)) {
            $mensagem = '<div class="alert alert-danger">Nome é obrigatório.</div>';
        } else {
            // Verifica duplicidade de CNPJ ou email
            $sql = "SELECT id FROM fornecedores WHERE (cnpj = ? OR email = ?) AND id != ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cnpj, $email, $id ?? 0]);
            if ($stmt->rowCount() > 0) {
                $mensagem = '<div class="alert alert-danger">CNPJ ou e-mail já cadastrado.</div>';
            } else {
                try {
                    if ($id) {
                        $sql = "UPDATE fornecedores SET nome = ?, cnpj = ?, endereco = ?, telefone = ?, email = ? WHERE id = ?";
                        $pdo->prepare($sql)->execute([$nome, $cnpj, $endereco, $telefone, $email, $id]);
                        $mensagem = '<div class="alert alert-success">Fornecedor atualizado!</div>';
                    } else {
                        $sql = "INSERT INTO fornecedores (nome, cnpj, endereco, telefone, email) VALUES (?, ?, ?, ?, ?)";
                        $pdo->prepare($sql)->execute([$nome, $cnpj, $endereco, $telefone, $email]);
                        $mensagem = '<div class="alert alert-success">Fornecedor cadastrado!</div>';
                    }
                } catch (Exception $e) {
                    $mensagem = '<div class="alert alert-danger">Erro: ' . $e->getMessage() . '</div>';
                }
            }
        }
    }

    if ($acao === 'excluir' && isset($_POST['id_excluir'])) {
        $id = (int)$_POST['id_excluir'];
        // Verifica se tem movimentações ligadas
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM movimentacoes_estoque WHERE fornecedor_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $mensagem = '<div class="alert alert-danger">Fornecedor tem movimentações e não pode ser excluído.</div>';
        } else {
            $pdo->prepare("UPDATE fornecedores SET ativo = 0 WHERE id = ?")->execute([$id]);
            $mensagem = '<div class="alert alert-success">Fornecedor excluído!</div>';
        }
    }
}

// Busca
$busca = trim($_GET['busca'] ?? '');
$where = "WHERE ativo = 1";
$params = [];
if ($busca !== '') {
    $where .= " AND (nome LIKE ? OR cnpj LIKE ? OR email LIKE ?)";
    $termo = "%$busca%";
    $params = [$termo, $termo, $termo];
}

$stmt = $pdo->prepare("SELECT * FROM fornecedores $where ORDER BY nome");
$stmt->execute($params);
$fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <h2 class="mb-0">Controle de Fornecedores</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalFornecedor">
                <i class="bi bi-plus-circle"></i> Adicionar Fornecedor
            </button>
        </div>

        <?php if ($mensagem) echo $mensagem; ?>

        <!-- Busca -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="busca" class="form-control" placeholder="Buscar por nome, CNPJ ou e-mail" value="<?php echo htmlspecialchars($busca); ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Buscar</button>
                    </div>
                    <div class="col-md-3">
                        <?php if ($busca): ?><a href="fornecedores.php" class="btn btn-outline-secondary w-100">Limpar</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela -->
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Nome</th>
                                <th>CNPJ</th>
                                <th>Telefone</th>
                                <th>E-mail</th>
                                <th>Endereço</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($fornecedores)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Nenhum fornecedor encontrado.</td></tr>
                            <?php else: foreach ($fornecedores as $f): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($f['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($f['cnpj']); ?></td>
                                    <td><?php echo htmlspecialchars($f['telefone']); ?></td>
                                    <td><?php echo htmlspecialchars($f['email']); ?></td>
                                    <td><?php echo htmlspecialchars($f['endereco']); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="abrirModalEditar(<?php echo htmlspecialchars(json_encode($f)); ?>)"><i class="bi bi-pencil"></i></button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="confirmarExclusao(<?php echo $f['id']; ?>, '<?php echo htmlspecialchars($f['nome']); ?>')"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Fornecedor -->
<div class="modal fade" id="modalFornecedor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitulo">Adicionar Fornecedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="id" id="modalId">

                    <div class="mb-3">
                        <label class="form-label">Nome <span class="text-danger">*</span></label>
                        <input type="text" name="nome" id="modalNome" class="form-control" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">CNPJ</label>
                            <input type="text" name="cnpj" id="modalCnpj" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telefone</label>
                            <input type="text" name="telefone" id="modalTelefone" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">E-mail</label>
                        <input type="email" name="email" id="modalEmail" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Endereço</label>
                        <textarea name="endereco" id="modalEndereco" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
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
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id_excluir" id="excluirId">
                <div class="modal-header text-danger">
                    <h5 class="modal-title">Confirmar Exclusão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Tem certeza que deseja excluir <span id="excluirNome" class="fw-bold"></span>?</p>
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
// Funções para modals (similar às anteriores)
function abrirModalEditar(fornecedor) {
    document.getElementById('modalTitulo').textContent = 'Editar Fornecedor';
    document.getElementById('modalId').value = fornecedor.id;
    document.getElementById('modalNome').value = fornecedor.nome;
    document.getElementById('modalCnpj').value = fornecedor.cnpj || '';
    document.getElementById('modalTelefone').value = fornecedor.telefone || '';
    document.getElementById('modalEmail').value = fornecedor.email || '';
    document.getElementById('modalEndereco').value = fornecedor.endereco || '';
    new bootstrap.Modal(document.getElementById('modalFornecedor')).show();
}

function confirmarExclusao(id, nome) {
    document.getElementById('excluirId').value = id;
    document.getElementById('excluirNome').textContent = nome;
    new bootstrap.Modal(document.getElementById('modalExcluir')).show();
}
</script>

</body>
</html>
<?php include 'header.php'; ?>