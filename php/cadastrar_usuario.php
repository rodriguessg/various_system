<?php
include './header.php';



// Conexão com o banco
try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

$mensagem = '';

// Processa ações (cadastro, edição, exclusão)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar') {
        $id = $_POST['id'] ?? null;
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $cargo = $_POST['cargo'];
        $senha = $_POST['senha'] ?? '';

        if (empty($nome) || empty($email) || empty($cargo)) {
            $mensagem = '<div class="alert alert-danger">Preencha todos os campos obrigatórios.</div>';
        } else {
            // Verifica e-mail duplicado
            $sql = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email, $id ?? 0]);
            if ($stmt->rowCount() > 0) {
                $mensagem = '<div class="alert alert-danger">E-mail já cadastrado.</div>';
            } else {
                if ($id) {
                    // Edição
                    if (!empty($senha)) {
                        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                        $sql = "UPDATE usuarios SET nome = ?, email = ?, cargo = ?, senha = ? WHERE id = ?";
                        $pdo->prepare($sql)->execute([$nome, $email, $cargo, $senhaHash, $id]);
                    } else {
                        $sql = "UPDATE usuarios SET nome = ?, email = ?, cargo = ? WHERE id = ?";
                        $pdo->prepare($sql)->execute([$nome, $email, $cargo, $id]);
                    }
                    $mensagem = '<div class="alert alert-success">Usuário atualizado com sucesso!</div>';
                } else {
                    // Novo
                    if (empty($senha) || strlen($senha) < 6) {
                        $mensagem = '<div class="alert alert-danger">Senha obrigatória com no mínimo 6 caracteres.</div>';
                    } else {
                        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                        $sql = "INSERT INTO usuarios (nome, email, senha, cargo, data_criacao) VALUES (?, ?, ?, ?, NOW())";
                        $pdo->prepare($sql)->execute([$nome, $email, $senhaHash, $cargo]);
                        $mensagem = '<div class="alert alert-success">Usuário cadastrado com sucesso!</div>';
                    }
                }
            }
        }
    }

    if ($acao === 'excluir' && isset($_POST['id_excluir'])) {
        $id = (int)$_POST['id_excluir'];
        $pdo->prepare("UPDATE usuarios SET ativo = 0 WHERE id = ?")->execute([$id]);
        $mensagem = '<div class="alert alert-success">Usuário excluído com sucesso!</div>';
    }
}

// Busca
$busca = trim($_GET['busca'] ?? '');
$sqlWhere = "WHERE ativo = 1";
$params = [];
if ($busca !== '') {
    $sqlWhere .= " AND (nome LIKE ? OR email LIKE ? OR id LIKE ?)";
    $termo = "%$busca%";
    $params = [$termo, $termo, $termo];
}

$stmt = $pdo->prepare("SELECT id, nome, email, cargo, data_criacao FROM usuarios $sqlWhere ORDER BY nome");
$stmt->execute($params);
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <h2 class="mb-0">Controle de Usuários</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUsuario">
                <i class="bi bi-plus-circle"></i> Adicionar Usuário
            </button>
        </div>

        <?php if ($mensagem) echo $mensagem; ?>

        <!-- Campo de busca -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="busca" class="form-control" placeholder="Buscar por nome, e-mail ou matrícula (ID)" value="<?php echo htmlspecialchars($busca); ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary w-100">
                            <i class="bi bi-search"></i> Buscar
                        </button>
                    </div>
                    <div class="col-md-3">
                        <?php if ($busca): ?>
                            <a href="cadastrar_usuario.php" class="btn btn-outline-secondary w-100">Limpar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela de usuários -->
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Matrícula</th>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Cargo</th>
                                <th>Data Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($usuarios) === 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Nenhum usuário encontrado.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $user['cargo'] == 'admin' ? 'danger' : 
                                                ($user['cargo'] == 'estoquista' ? 'info' : 'secondary'); 
                                        ?>">
                                            <?php echo ucfirst($user['cargo']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['data_criacao'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary me-1" 
                                                onclick="abrirModalEditar(<?php echo htmlspecialchars(json_encode($user)); ?>)"
                                                title="Alterar">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="confirmarExclusao(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nome']); ?>')"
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

<!-- Modal Cadastro/Edição -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitulo">Adicionar Usuário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="id" id="modalId">

                    <div class="mb-3">
                        <label class="form-label">Nome completo</label>
                        <input type="text" name="nome" id="modalNome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">E-mail</label>
                        <input type="email" name="email" id="modalEmail" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" id="modalLabelSenha">Senha</label>
                        <input type="password" name="senha" id="modalSenha" class="form-control" required>
                        <div class="form-text" id="modalSenhaHelp">Mínimo 6 caracteres</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cargo</label>
                        <select name="cargo" id="modalCargo" class="form-select" required>
                            <option value="funcionario">Funcionário</option>
                            <option value="estoquista">Estoquista</option>
                            <option value="admin">Administrador</option>
                        </select>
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

<!-- Modal Confirmação Exclusão -->
<div class="modal fade" id="modalExcluir" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id_excluir" id="excluirId">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">Confirmar Exclusão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Tem certeza que deseja <strong>excluir</strong> o usuário <span id="excluirNome" class="fw-bold"></span>?</p>
                    <p class="text-muted small">Esta ação não pode ser desfeita.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Excluir Permanentemente</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Abre modal para novo usuário
document.querySelector('[data-bs-target="#modalUsuario"]').addEventListener('click', function() {
    document.getElementById('modalTitulo').textContent = 'Adicionar Usuário';
    document.getElementById('modalId').value = '';
    document.getElementById('modalNome').value = '';
    document.getElementById('modalEmail').value = '';
    document.getElementById('modalCargo').value = 'funcionario';
    document.getElementById('modalSenha').required = true;
    document.getElementById('modalLabelSenha').textContent = 'Senha';
    document.getElementById('modalSenhaHelp').textContent = 'Mínimo 6 caracteres';
    document.getElementById('modalSenha').value = '';
});

// Abre modal para edição
function abrirModalEditar(user) {
    document.getElementById('modalTitulo').textContent = 'Editar Usuário';
    document.getElementById('modalId').value = user.id;
    document.getElementById('modalNome').value = user.nome;
    document.getElementById('modalEmail').value = user.email;
    document.getElementById('modalCargo').value = user.cargo;
    document.getElementById('modalSenha').required = false;
    document.getElementById('modalLabelSenha').textContent = 'Nova senha (deixe em branco para manter)';
    document.getElementById('modalSenhaHelp').textContent = 'Deixe em branco para não alterar a senha';
    document.getElementById('modalSenha').value = '';

    new bootstrap.Modal(document.getElementById('modalUsuario')).show();
}

// Confirma exclusão
function confirmarExclusao(id, nome) {
    document.getElementById('excluirId').value = id;
    document.getElementById('excluirNome').textContent = nome;
    new bootstrap.Modal(document.getElementById('modalExcluir')).show();
}
</script>

</body>
</html>

<?php
// Feche as tags abertas pelo header.php

include './footer.php';
?>