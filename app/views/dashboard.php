<?php
// Buscar dados para o dashboard
$atendimentoModel = new Atendimento();
$vendedorModel = new Vendedor();

// Definir período (hoje por padrão)
$dataInicio = $_GET['data_inicio'] ?? date('Y-m-d');
$dataFim = $_GET['data_fim'] ?? date('Y-m-d');

// Buscar estatísticas
$stats = $atendimentoModel->getEstatisticas($_SESSION['user_loja_id'], $dataInicio, $dataFim);
$vendedoresStats = $vendedorModel->getEstatisticas($_SESSION['user_loja_id'], $dataInicio, $dataFim);
$motivosNaoCompra = $atendimentoModel->getMotivosSemCompra($_SESSION['user_loja_id'], $dataInicio, $dataFim);
$produtosProcurados = $atendimentoModel->getProdutosProcurados($_SESSION['user_loja_id'], $dataInicio, $dataFim);
$atendimentosRecentes = $atendimentoModel->getByLoja($_SESSION['user_loja_id'], $dataInicio, $dataFim, 10);

// Próximo da fila
$proximoVendedor = $vendedorModel->getProximoDaFila($_SESSION['user_loja_id']);
?>

<!-- Header -->
<div class="header">
    <a href="?page=dashboard" class="logo">
        <i class="fas fa-users"></i>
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
        <li><a href="?page=dashboard" class="nav-link active">
            <i class="fas fa-chart-bar"></i> Dashboard
        </a></li>
        <li><a href="?page=fila" class="nav-link">
            <i class="fas fa-list-ol"></i> Fila de Atendimento
        </a></li>
        <li><a href="?page=vendedores" class="nav-link">
            <i class="fas fa-users-cog"></i> Gerenciar Vendedores
        </a></li>
        <li><a href="?page=relatorios" class="nav-link">
            <i class="fas fa-file-alt"></i> Relatórios
        </a></li>
        <?php if (isAdmin()): ?>
        <li><a href="?page=admin" class="nav-link">
            <i class="fas fa-cog"></i> Administração
        </a></li>
        <?php endif; ?>
    </ul>
</nav>

<div class="container">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= $_SESSION['success'] ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <?= $_SESSION['error'] ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Filtro de Período -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-calendar-alt"></i>
                Período de Análise
            </h3>
        </div>
        <form method="GET" class="d-flex gap-15 align-center">
            <input type="hidden" name="page" value="dashboard">
            <div class="form-group mb-0">
                <label class="form-label">Data Início:</label>
                <input type="date" name="data_inicio" class="form-input" value="<?= $dataInicio ?>" style="width: auto;">
            </div>
            <div class="form-group mb-0">
                <label class="form-label">Data Fim:</label>
                <input type="date" name="data_fim" class="form-input" value="<?= $dataFim ?>" style="width: auto;">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i>
                Filtrar
            </button>
            <a href="?page=dashboard" class="btn btn-secondary">
                <i class="fas fa-calendar-day"></i>
                Hoje
            </a>
        </form>
    </div>

    <!-- Estatísticas Principais -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value"><?= $stats['total_atendimentos'] ?? 0 ?></div>
            <div class="stat-label">Clientes Atendidos</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-value"><?= $stats['total_vendas'] ?? 0 ?></div>
            <div class="stat-label">Vendas Realizadas</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-value"><?= formatMoney($stats['faturamento_total'] ?? 0) ?></div>
            <div class="stat-label">Faturamento</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-value"><?= number_format($stats['taxa_conversao'] ?? 0, 1) ?>%</div>
            <div class="stat-label">Taxa de Conversão</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-value"><?= formatMoney($stats['ticket_medio'] ?? 0) ?></div>
            <div class="stat-label">Ticket Médio</div>
        </div>

        <?php if ($proximoVendedor): ?>
        <div class="stat-card" style="background: linear-gradient(135deg, #2ed573, #1e90ff); color: white;">
            <div class="stat-icon" style="color: white;">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="stat-value" style="color: white; font-size: 18px;">
                <?= htmlspecialchars($proximoVendedor['nome']) ?>
            </div>
            <div class="stat-label" style="color: rgba(255,255,255,0.9);">Próximo da Fila</div>
        </div>
        <?php endif; ?>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 25px;">
        <!-- Ranking de Vendedores -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-trophy"></i>
                    Ranking de Vendedores
                </h3>
            </div>
            <?php if (!empty($vendedoresStats)): ?>
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($vendedoresStats as $index => $vendedor): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; border-bottom: 1px solid #f1f3f4; <?= $index === 0 ? 'background: linear-gradient(90deg, rgba(46, 213, 115, 0.1), white);' : '' ?>">
                            <div>
                                <strong><?= $index + 1 ?>º <?= htmlspecialchars($vendedor['nome']) ?></strong>
                                <div style="font-size: 12px; color: #666;">
                                    <?= $vendedor['total_atendimentos'] ?> atendimentos • 
                                    <?= $vendedor['vendas_realizadas'] ?> vendas • 
                                    <?= number_format($vendedor['taxa_conversao'] ?? 0, 1) ?>%
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <strong style="color: #2ed573;"><?= formatMoney($vendedor['faturamento']) ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    <i class="fas fa-info-circle"></i>
                    Nenhum dado encontrado para o período selecionado.
                </p>
            <?php endif; ?>
        </div>

        <!-- Motivos de Não Compra -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-exclamation-circle"></i>
                    Motivos de Não Compra
                </h3>
            </div>
            <?php if (!empty($motivosNaoCompra)): ?>
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($motivosNaoCompra as $motivo): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; border-bottom: 1px solid #f1f3f4;">
                            <div style="flex: 1;">
                                <?= htmlspecialchars($motivo['motivo_nao_compra']) ?>
                            </div>
                            <div style="background: #ff4757; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">
                                <?= $motivo['quantidade'] ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">
                    <i class="fas fa-smile"></i>
                    Nenhum motivo de não compra registrado!
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Atendimentos Recentes -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-clock"></i>
                Atendimentos Recentes
            </h3>
            <a href="?page=fila" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Novo Atendimento
            </a>
        </div>
        <?php if (!empty($atendimentosRecentes)): ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Vendedor</th>
                            <th>Cliente</th>
                            <th>Status</th>
                            <th>Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($atendimentosRecentes as $atendimento): ?>
                            <tr>
                                <td><?= formatDateBR($atendimento['data_atendimento']) ?></td>
                                <td><?= htmlspecialchars($atendimento['vendedor_nome']) ?></td>
                                <td><?= htmlspecialchars($atendimento['nome_cliente']) ?></td>
                                <td>
                                    <?php if ($atendimento['status_venda'] === 'comprou'): ?>
                                        <span style="background: #2ed573; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                            <i class="fas fa-check"></i> Comprou
                                        </span>
                                    <?php else: ?>
                                        <span style="background: #ff4757; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                            <i class="fas fa-times"></i> Não Comprou
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $atendimento['valor_venda'] ? formatMoney($atendimento['valor_venda']) : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 40px;">
                <i class="fas fa-inbox"></i><br>
                Nenhum atendimento registrado para o período selecionado.
            </p>
        <?php endif; ?>
    </div>
</div>

<style>
@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stats-grid > div:nth-child(5) {
        grid-column: span 2;
    }
    
    div[style*="grid-template-columns: 1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
    
    .d-flex.gap-15 {
        flex-direction: column;
        gap: 10px;
    }
    
    .d-flex.gap-15 .form-group {
        width: 100%;
    }
    
    .d-flex.gap-15 .btn {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid > div:nth-child(5) {
        grid-column: span 1;
    }
}
</style>

