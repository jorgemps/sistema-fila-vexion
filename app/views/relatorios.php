<?php
// Verificar se está logado
if (!isLoggedIn()) {
    redirect('?page=login');
}

// Buscar dados para relatórios
$atendimento = new Atendimento();
$vendedor = new Vendedor();

// Período padrão (últimos 30 dias)
$dataInicio = $_GET['data_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
$dataFim = $_GET['data_fim'] ?? date('Y-m-d');

// Estatísticas do período
$stats = $atendimento->getEstatisticasPeriodo($_SESSION['user_loja_id'], $dataInicio, $dataFim);
$vendedores = $vendedor->getByLoja($_SESSION['user_loja_id']);
$rankingVendedores = $atendimento->getRankingVendedores($_SESSION['user_loja_id'], $dataInicio, $dataFim);
?>

<!-- Header -->
<div class="header">
    <a href="?page=dashboard" class="logo">
        <i class="fas fa-chart-line"></i>
        Sistema de Fila - Vexion
    </a>
    <div class="user-info">
        <span class="user-name">
            <i class="fas fa-user"></i>
            <?= $_SESSION['user_nome'] ?>
            <?php if ($_SESSION['user_loja_nome']): ?>
                <small>(<?= $_SESSION['user_loja_nome'] ?>)</small>
            <?php endif; ?>
        </span>
        <form method="POST" action="?action=logout" style="display: inline;">
            <button type="submit" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                Sair
            </button>
        </form>
    </div>
</div>

<!-- Navegação -->
<nav class="nav">
    <ul class="nav-links">
        <li><a href="?page=dashboard" class="nav-link">
            <i class="fas fa-chart-bar"></i> Dashboard
        </a></li>
        <li><a href="?page=fila" class="nav-link">
            <i class="fas fa-list-ol"></i> Fila de Atendimento
        </a></li>
        <li><a href="?page=vendedores" class="nav-link">
            <i class="fas fa-users"></i> Gerenciar Vendedores
        </a></li>
        <li><a href="?page=relatorios" class="nav-link active">
            <i class="fas fa-chart-line"></i> Relatórios
        </a></li>
        <li><a href="?page=admin" class="nav-link">
            <i class="fas fa-cog"></i> Administração
        </a></li>
    </ul>
</nav>

<!-- Conteúdo Principal -->
<div class="container">
    <div class="page-header">
        <h1 class="page-title">
            <i class="fas fa-chart-line"></i>
            Relatórios e Análises
        </h1>
        <p class="page-subtitle">Análise detalhada do desempenho da equipe de vendas</p>
    </div>

    <!-- Filtros de Período -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-calendar"></i>
                Período de Análise
            </h3>
        </div>
        <form method="GET" action="?page=relatorios" class="filter-form">
            <input type="hidden" name="page" value="relatorios">
            <div class="form-row">
                <div class="form-group">
                    <label>Data Início:</label>
                    <input type="date" name="data_inicio" value="<?= $dataInicio ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Data Fim:</label>
                    <input type="date" name="data_fim" value="<?= $dataFim ?>" class="form-control">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Filtrar
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Estatísticas Gerais -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?= $stats['total_atendimentos'] ?? 0 ?></h3>
                <p>Clientes Atendidos</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-content">
                <h3><?= $stats['total_vendas'] ?? 0 ?></h3>
                <p>Vendas Realizadas</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-content">
                <h3>R$ <?= number_format($stats['faturamento_total'] ?? 0, 2, ',', '.') ?></h3>
                <p>Faturamento Total</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-content">
                <h3><?= number_format($stats['taxa_conversao'] ?? 0, 1) ?>%</h3>
                <p>Taxa de Conversão</p>
            </div>
        </div>
    </div>

    <!-- Ranking de Vendedores -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-trophy"></i>
                Ranking de Vendedores
            </h3>
        </div>
        
        <?php if (!empty($rankingVendedores)): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Posição</th>
                            <th>Vendedor</th>
                            <th>Atendimentos</th>
                            <th>Vendas</th>
                            <th>Faturamento</th>
                            <th>Taxa de Conversão</th>
                            <th>Ticket Médio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rankingVendedores as $index => $vendedor): ?>
                            <tr>
                                <td>
                                    <span class="ranking-position">
                                        <?php if ($index === 0): ?>
                                            <i class="fas fa-trophy" style="color: #ffd700;"></i>
                                        <?php elseif ($index === 1): ?>
                                            <i class="fas fa-medal" style="color: #c0c0c0;"></i>
                                        <?php elseif ($index === 2): ?>
                                            <i class="fas fa-medal" style="color: #cd7f32;"></i>
                                        <?php else: ?>
                                            <?= $index + 1 ?>º
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($vendedor['nome']) ?></strong>
                                </td>
                                <td><?= $vendedor['total_atendimentos'] ?></td>
                                <td><?= $vendedor['total_vendas'] ?></td>
                                <td>R$ <?= number_format($vendedor['faturamento'], 2, ',', '.') ?></td>
                                <td><?= number_format($vendedor['taxa_conversao'], 1) ?>%</td>
                                <td>R$ <?= number_format($vendedor['ticket_medio'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-chart-line"></i>
                <h3>Nenhum Dado Encontrado</h3>
                <p>Não há dados de atendimento para o período selecionado.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Motivos de Não Compra -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-exclamation-triangle"></i>
                Principais Motivos de Não Compra
            </h3>
        </div>
        
        <?php 
        $motivosNaoCompra = $atendimento->getMotivosnaoCompra($_SESSION['user_loja_id'], $dataInicio, $dataFim);
        if (!empty($motivosNaoCompra)): 
        ?>
            <div class="motivos-grid">
                <?php foreach ($motivosNaoCompra as $motivo): ?>
                    <div class="motivo-card">
                        <div class="motivo-count"><?= $motivo['total'] ?></div>
                        <div class="motivo-text"><?= htmlspecialchars($motivo['motivo']) ?></div>
                        <div class="motivo-percent"><?= number_format($motivo['percentual'], 1) ?>%</div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Excelente!</h3>
                <p>Não há registros de não compra no período selecionado.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.filter-form {
    padding: 20px;
}

.form-row {
    display: flex;
    gap: 20px;
    align-items: end;
    flex-wrap: wrap;
}

.form-group {
    display: flex;
    flex-direction: column;
    min-width: 150px;
}

.form-group label {
    margin-bottom: 5px;
    font-weight: 500;
    color: #333;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    display: flex;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
}

.stat-icon i {
    color: white;
    font-size: 24px;
}

.stat-content h3 {
    margin: 0;
    font-size: 28px;
    font-weight: bold;
    color: #333;
}

.stat-content p {
    margin: 5px 0 0 0;
    color: #666;
    font-size: 14px;
}

.ranking-position {
    font-size: 18px;
    font-weight: bold;
}

.motivos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    padding: 20px;
}

.motivo-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    border-left: 4px solid #dc3545;
}

.motivo-count {
    font-size: 24px;
    font-weight: bold;
    color: #dc3545;
}

.motivo-text {
    margin: 8px 0;
    font-weight: 500;
    color: #333;
}

.motivo-percent {
    font-size: 12px;
    color: #666;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
    }
    
    .form-group {
        width: 100%;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

