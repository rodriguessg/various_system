<?php
include './header.php';



try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// Dados para os cards
$mes_atual = date('Y-m');
$stmt = $pdo->prepare("
    SELECT p.nome, p.codigo, SUM(m.quantidade) AS total_saidas,
           ROUND(SUM(m.quantidade) / DAY(LAST_DAY(NOW())), 1) AS media_diaria
    FROM movimentacoes_estoque m
    JOIN produtos p ON p.id = m.produto_id
    WHERE m.tipo = 'saida' AND DATE_FORMAT(m.data_movimentacao, '%Y-%m') = ? AND p.ativo = 1
    GROUP BY p.id
    ORDER BY total_saidas DESC
    LIMIT 5
");
$stmt->execute([$mes_atual]);
$top_saidas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("SELECT codigo, nome, estoque_atual, estoque_minimo FROM produtos WHERE ativo = 1 AND (estoque_atual <= 10 OR estoque_atual <= estoque_minimo) ORDER BY estoque_atual ASC");
$estoque_baixo = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_produtos = $pdo->query("SELECT COUNT(*) FROM produtos WHERE ativo = 1")->fetchColumn();
$total_mov_mes = $pdo->prepare("SELECT COUNT(*) FROM movimentacoes_estoque WHERE DATE_FORMAT(data_movimentacao, '%Y-%m') = ?");
$total_mov_mes->execute([$mes_atual]);
$total_mov_mes = $total_mov_mes->fetchColumn();
$total_usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE ativo = 1")->fetchColumn();
?>

<!-- Adicionando AOS (Animate On Scroll) e estilos glassmorphism -->
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        font-family: 'Segoe UI', sans-serif;
    }

    .glass-card {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        overflow: hidden;
    }

    .glass-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
    }

    .stat-card {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border-radius: 14px;
        border-left: 5px solid;
        transition: all 0.4s ease;
    }

    .stat-card:hover {
        transform: scale(1.05);
    }

    .alert-glass {
        background: rgba(220, 53, 69, 0.15);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(220, 53, 69, 0.3);
        border-radius: 12px;
    }

    .top-item {
        background: rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .top-item:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: translateX(10px);
    }

    h1, h2, h5 {
        font-weight: 600;
        background: linear-gradient(90deg, #fff, #f0f0f0);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
</style>

<main class="main-content py-5">
    <div class="container-fluid">
        <div data-aos="fade-down" data-aos-duration="800">
            <h2 class="text-white mb-2 text-center display-5">Dashboard - Loja Various</h2>
            <p class="text-white-50 text-center mb-5 lead">Visão geral inteligente do seu estoque e movimentações</p>
        </div>

        <!-- Cards de Estatísticas -->
        <div class="row g-4 mb-5">
            <div class="col-md-3" data-aos="zoom-in" data-aos-delay="100">
                <div class="stat-card h-100 p-4 border-primary">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-box-seam display-4 text-primary opacity-75"></i>
                        <div class="ms-4">
                            <p class="text-white mb-1 small">Produtos Cadastrados</p>
                            <h3 class="text-white mb-0"><?php echo $total_produtos; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3" data-aos="zoom-in" data-aos-delay="200">
                <div class="stat-card h-100 p-4 border-success">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-arrow-left-right display-4 text-success opacity-75"></i>
                        <div class="ms-4">
                            <p class="text-white mb-1 small">Movimentações este mês</p>
                            <h3 class="text-white mb-0"><?php echo $total_mov_mes; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3" data-aos="zoom-in" data-aos-delay="300">
                <div class="stat-card h-100 p-4 border-warning">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle display-4 text-warning opacity-75"></i>
                        <div class="ms-4">
                            <p class="text-white mb-1 small">Estoque Baixo</p>
                            <h3 class="text-white mb-0"><?php echo count($estoque_baixo); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3" data-aos="zoom-in" data-aos-delay="400">
                <div class="stat-card h-100 p-4 border-info">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-people display-4 text-info opacity-75"></i>
                        <div class="ms-4">
                            <p class="text-white mb-1 small">Usuários Ativos</p>
                            <h3 class="text-white mb-0"><?php echo $total_usuarios; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top 5 Produtos Mais Vendidos -->
        <div class="row mb-5" data-aos="fade-up" data-aos-delay="200">
            <div class="col-12">
                <div class="glass-card p-4">
                    <h4 class="text-white mb-4">
                        <i class="bi bi-trophy text-warning me-2"></i> Top 5 Produtos Mais Usados/Saídos este Mês
                    </h4>
                    <?php if (empty($top_saidas)): ?>
                        <p class="text-white-50">Nenhuma movimentação de saída registrada este mês.</p>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($top_saidas as $i => $top): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="top-item p-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <span class="badge bg-warning text-dark fs-6 me-3"><?php echo $i + 1; ?>º</span>
                                            <h6 class="text-white mb-0"><?php echo htmlspecialchars($top['nome']); ?></h6>
                                        </div>
                                        <small class="text-white-50">Cód: <?php echo $top['codigo']; ?></small>
                                        <div class="mt-3">
                                            <div class="d-flex justify-content-between text-white">
                                                <span>Total Saídas</span>
                                                <strong><?php echo $top['total_saidas']; ?> un.</strong>
                                            </div>
                                            <div class="d-flex justify-content-between text-white-50 small">
                                                <span>Média Diária</span>
                                                <strong><?php echo $top['media_diaria']; ?> un/dia</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Alerta de Estoque Baixo -->
        <div class="row" data-aos="fade-up" data-aos-delay="400">
            <div class="col-12">
                <div class="glass-card p-4">
                    <h4 class="text-white mb-4">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i> Alerta: Produtos com Estoque Baixo
                    </h4>
                    <?php if (empty($estoque_baixo)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-check-circle-fill text-success display-1"></i>
                            <h5 class="text-white mt-3">Excelente! Todos os produtos estão com estoque adequado.</h5>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($estoque_baixo as $baixo): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="alert-glass p-3">
                                        <h6 class="text-white mb-2"><?php echo htmlspecialchars($baixo['nome']); ?></h6>
                                        <small class="text-white-50">Código: <?php echo $baixo['codigo']; ?></small>
                                        <div class="mt-3 d-flex justify-content-between align-items-end">
                                            <div>
                                                <span class="text-white-50 small">Estoque Atual</span>
                                                <h4 class="text-danger mb-0"><?php echo $baixo['estoque_atual']; ?></h4>
                                            </div>
                                            <div class="text-end">
                                                <span class="text-white-50 small">Mínimo</span>
                                                <h5 class="text-white mb-0"><?php echo $baixo['estoque_minimo']; ?></h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4 text-center">
                            <div class="alert alert-danger d-inline-block px-5 py-3">
                                <strong>Atenção:</strong> Reposição urgente necessária!
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        
    </div>
</main>

<script>
    AOS.init({
        once: true,
        duration: 800,
        easing: 'ease-out-quart'
    });
</script>

</body>
</html>

<?php
// Feche as tags abertas pelo header.php    
include './footer.php';     
?>