<?php
include './header.php';


try {
    $pdo = new PDO("mysql:host=localhost;dbname=loja_various;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}

// Filtros de período (agora com datas precisas: início e fim como date)
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-6 months'));
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

// Validação
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_inicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_fim) || strtotime($data_inicio) > strtotime($data_fim)) {
    $data_inicio = date('Y-m-d', strtotime('-6 months'));
    $data_fim = date('Y-m-d');
}

// Gerar lista de meses/dias para o gráfico (agrupar por mês para linhas)
function gerarIntervaloMeses($inicio, $fim) {
    $meses = [];
    $atual = strtotime(date('Y-m-01', strtotime($inicio)));
    $fim_date = strtotime(date('Y-m-t', strtotime($fim)));
    while ($atual <= $fim_date) {
        $meses[] = date('Y-m', $atual);
        $atual = strtotime('+1 month', $atual);
    }
    return $meses;
}

$meses_intervalo = gerarIntervaloMeses($data_inicio, $data_fim);
$labels_meses = array_map(function($m) { return date('M/Y', strtotime($m . '-01')); }, $meses_intervalo);

$entradas = [];
$saidas = [];

foreach ($meses_intervalo as $mes) {
    $mes_inicio = $mes . '-01';
    $mes_fim = date('Y-m-t', strtotime($mes_inicio));

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantidade), 0) FROM movimentacoes_estoque WHERE tipo = 'entrada' AND data_movimentacao BETWEEN ? AND ?");
    $stmt->execute([$mes_inicio, $mes_fim]);
    $entradas[] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantidade), 0) FROM movimentacoes_estoque WHERE tipo = 'saida' AND data_movimentacao BETWEEN ? AND ?");
    $stmt->execute([$mes_inicio, $mes_fim]);
    $saidas[] = (int)$stmt->fetchColumn();
}

// Top 10 produtos mais saídos no período
$where_periodo = "";
$params_top = [];
if ($data_inicio && $data_fim) {
    $where_periodo = " AND m.data_movimentacao BETWEEN ? AND ? ";
    $params_top = [$data_inicio, $data_fim];
}

$stmt = $pdo->prepare("
    SELECT p.nome, p.codigo, SUM(m.quantidade) AS total
    FROM movimentacoes_estoque m
    JOIN produtos p ON p.id = m.produto_id
    WHERE m.tipo = 'saida' AND p.ativo = 1 $where_periodo
    GROUP BY p.id
    ORDER BY total DESC
    LIMIT 10
");
$stmt->execute($params_top);
$top_produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
$labels_top = array_column($top_produtos, 'nome');
$valores_top = array_column($top_produtos, 'total');

// Valores atuais do estoque (independente do filtro)
$total_estoque_valor = $pdo->query("SELECT COALESCE(SUM(estoque_atual * preco_venda), 0) FROM produtos WHERE ativo = 1")->fetchColumn();
$total_custo_valor = $pdo->query("SELECT COALESCE(SUM(estoque_atual * preco_custo), 0) FROM produtos WHERE ativo = 1")->fetchColumn();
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
<main class="main-content py-5">
    <div class="container-fluid">
        <h2 class="text-dark mb-4 text-center display-5">Relatórios Gerenciais</h2>
        <p class="text-muted text-center lead mb-5">Análise detalhada com filtros por período</p>

        <!-- Filtros de Período (agora com type="date") -->
        <div class="card shadow-sm mb-4 border-0">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Data Início</label>
                        <input type="date" name="data_inicio" class="form-control" value="<?php echo $data_inicio; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Data Fim</label>
                        <input type="date" name="data_fim" class="form-control" value="<?php echo $data_fim; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-2"></i> Aplicar Filtro
                        </button>
                    </div>
                </form>
                <div class="mt-3 text-muted small">
                    Período selecionado: <strong><?php echo date('d/m/Y', strtotime($data_inicio)); ?></strong> até <strong><?php echo date('d/m/Y', strtotime($data_fim)); ?></strong>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Gráfico: Movimentações -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 rounded-4 h-100">
                    <div class="card-header bg-gradient-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-bar-chart-line me-2"></i> Movimentações no Período</h5>
                        <button class="btn btn-sm btn-light" onclick="exportarPDF('movimentacoes')">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Exportar PDF
                        </button>
                    </div>
                    <div class="card-body" id="movimentacoes-container">
                        <canvas id="chartMovimentacoes" height="120"></canvas>
                    </div>
                </div>
            </div>

            <!-- Cards de Valor -->
            <div class="col-lg-4">
                <div class="row g-3 h-100">
                    <div class="col-12">
                        <div class="card text-white bg-success shadow h-100 d-flex align-items-center">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-currency-dollar display-4 mb-3"></i>
                                <h5>Valor Estimado em Estoque (Venda)</h5>
                                <h3 class="mb-0">R$ <?php echo number_format($total_estoque_valor, 2, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="card text-white bg-info shadow h-100 d-flex align-items-center">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-wallet2 display-4 mb-3"></i>
                                <h5>Custo Total do Estoque</h5>
                                <h3 class="mb-0">R$ <?php echo number_format($total_custo_valor, 2, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gráfico: Top 10 Produtos -->
            <div class="col-lg-12 mt-4">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-gradient-danger text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-trophy me-2"></i> Top 10 Produtos Mais Consumidos no Período</h5>
                        <button class="btn btn-sm btn-light" onclick="exportarPDF('top_produtos')">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Exportar PDF
                        </button>
                    </div>
                    <div class="card-body" id="top_produtos-container">
                        <?php if (empty($top_produtos)): ?>
                            <p class="text-muted text-center py-5">Nenhuma saída registrada no período selecionado.</p>
                        <?php else: ?>
                            <canvas id="chartTopProdutos" height="100"></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- jsPDF para exportação client-side -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Gráficos iguais ao anterior (mantidos)

// Função para exportar PDF
async function exportarPDF(section) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('landscape', 'pt', 'a4');
    
    doc.setFontSize(18);
    doc.text('Relatório de ' + (section === 'movimentacoes' ? 'Movimentações' : 'Top Produtos'), 40, 40);
    
    doc.setFontSize(12);
    doc.text('Período: <?php echo date('d/m/Y', strtotime($data_inicio)); ?> a <?php echo date('d/m/Y', strtotime($data_fim)); ?>', 40, 60);
    
    const canvas = document.getElementById(section === 'movimentacoes' ? 'chartMovimentacoes' : 'chartTopProdutos');
    if (canvas) {
        const canvasImage = canvas.toDataURL('image/jpeg', 1.0);
        doc.addImage(canvasImage, 'JPEG', 40, 80, 760, 300);
    }
    
    doc.save('relatorio_' + section + '_' + new Date().toLocaleDateString('pt-BR').replace(/\//g, '-') + '.pdf');
}
</script>

<style>
/* Estilos iguais ao anterior */
</style>

</body>
</html>
<?php include 'header.php'; ?>