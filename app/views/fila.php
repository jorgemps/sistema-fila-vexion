<?php
// Buscar dados da fila
$vendedorModel = new Vendedor();
$filaVendedores = $vendedorModel->getFilaAtendimento($_SESSION['user_loja_id']);
$proximoVendedor = !empty($filaVendedores) ? $filaVendedores[0] : null;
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
        <li><a href="?page=dashboard" class="nav-link">
            <i class="fas fa-chart-bar"></i> Dashboard
        </a></li>
        <li><a href="?page=fila" class="nav-link active">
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

    <!-- Próximo da Fila -->
    <?php if ($proximoVendedor): ?>
    <div class="card" style="background: linear-gradient(135deg, #2ed573, #1e90ff); color: white; margin-bottom: 30px;">
        <div style="text-align: center; padding: 20px;">
            <h2 style="color: white; margin-bottom: 15px;">
                <i class="fas fa-user-tie"></i>
                Vendedor da Vez
            </h2>
            <h1 style="color: white; font-size: 36px; margin-bottom: 20px;">
                <?= htmlspecialchars($proximoVendedor['nome']) ?>
            </h1>
            <form method="POST" action="?action=iniciar_atendimento" style="display: inline;">
                <input type="hidden" name="vendedor_id" value="<?= $proximoVendedor['id'] ?>">
                <button type="submit" class="btn" style="background: white; color: #2ed573; font-size: 18px; padding: 15px 30px;">
                    <i class="fas fa-play"></i>
                    Iniciar Novo Atendimento
                </button>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-users-slash" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
            <h3 style="color: #666; margin-bottom: 15px;">Nenhum Vendedor Disponível</h3>
            <p style="color: #999; margin-bottom: 20px;">
                Não há vendedores ativos na fila de atendimento.
            </p>
            <a href="?page=vendedores" class="btn btn-primary">
                <i class="fas fa-users-cog"></i>
                Gerenciar Vendedores
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Fila de Atendimento -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-list-ol"></i>
                Ordem da Fila de Atendimento
            </h3>
            <div class="d-flex gap-10">
                <button onclick="location.reload()" class="btn btn-secondary">
                    <i class="fas fa-sync-alt"></i>
                    Atualizar
                </button>
                <a href="?page=vendedores" class="btn btn-primary">
                    <i class="fas fa-users-cog"></i>
                    Gerenciar Vendedores
                </a>
            </div>
        </div>

        <?php if (!empty($filaVendedores)): ?>
            <div id="filaContainer">
                <?php foreach ($filaVendedores as $index => $vendedor): ?>
                    <div class="fila-vendedor <?= $index === 0 ? 'proximo' : '' ?> <?= !$vendedor['ativo'] ? 'folga' : '' ?>" 
                         data-vendedor-id="<?= $vendedor['id'] ?>">
                        <div class="vendedor-info">
                            <h4>
                                <?= $index + 1 ?>º 
                                <?= htmlspecialchars($vendedor['nome']) ?>
                                <?php if ($vendedor['origem'] === 'api'): ?>
                                    <small style="background: #667eea; color: white; padding: 2px 6px; border-radius: 8px; font-size: 10px;">API</small>
                                <?php endif; ?>
                            </h4>
                            <div class="vendedor-status">
                                <?php if ($index === 0): ?>
                                    <i class="fas fa-star" style="color: #2ed573;"></i>
                                    <span style="color: #2ed573; font-weight: bold;">Próximo da Fila</span>
                                <?php elseif (!$vendedor['ativo']): ?>
                                    <i class="fas fa-pause-circle" style="color: #ffa502;"></i>
                                    <span style="color: #ffa502;">Em Folga</span>
                                <?php else: ?>
                                    <i class="fas fa-clock" style="color: #666;"></i>
                                    <span>Aguardando</span>
                                <?php endif; ?>
                                
                                <?php if ($vendedor['ultimo_atendimento']): ?>
                                    <small style="margin-left: 10px; color: #999;">
                                        Último: <?= formatDateBR($vendedor['ultimo_atendimento']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="vendedor-actions">
                            <?php if ($index === 0 && $vendedor['ativo']): ?>
                                <form method="POST" action="?action=iniciar_atendimento" style="display: inline;">
                                    <input type="hidden" name="vendedor_id" value="<?= $vendedor['id'] ?>">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-play"></i>
                                        Iniciar Atendimento
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($index === 0 && count($filaVendedores) > 1): ?>
                                <button onclick="pularVez(<?= $vendedor['id'] ?>)" class="btn btn-warning">
                                    <i class="fas fa-forward"></i>
                                    Pular Vez
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-users-slash" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <h3 style="color: #666;">Fila Vazia</h3>
                <p style="color: #999; margin-bottom: 20px;">
                    Não há vendedores na fila de atendimento.
                </p>
                <a href="?page=vendedores" class="btn btn-primary">
                    <i class="fas fa-users-cog"></i>
                    Gerenciar Vendedores
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Estatísticas Rápidas -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value"><?= count($filaVendedores) ?></div>
            <div class="stat-label">Vendedores na Fila</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-value"><?= count(array_filter($filaVendedores, fn($v) => $v['ativo'])) ?></div>
            <div class="stat-label">Vendedores Ativos</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stat-value"><?= count(array_filter($filaVendedores, fn($v) => !$v['ativo'])) ?></div>
            <div class="stat-label">Vendedores em Folga</div>
        </div>
    </div>
</div>

<style>
/* Animações específicas para a fila */
@keyframes pulseGreen {
    0% { box-shadow: 0 0 0 0 rgba(46, 213, 115, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(46, 213, 115, 0); }
    100% { box-shadow: 0 0 0 0 rgba(46, 213, 115, 0); }
}

.fila-vendedor.proximo {
    animation: pulseGreen 2s infinite;
}

/* Efeitos hover */
.fila-vendedor:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
}

.fila-vendedor.proximo:hover {
    transform: translateX(5px) scale(1.02);
}

/* Responsividade */
@media (max-width: 768px) {
    .fila-vendedor {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .vendedor-actions {
        display: flex;
        gap: 10px;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .vendedor-actions .btn {
        flex: 1;
        min-width: 120px;
    }
}
</style>

<script>
// JavaScript para funcionalidades da fila
function pularVez(vendedorId) {
    if (confirm('Tem certeza que deseja pular a vez deste vendedor?')) {
        // Criar um formulário temporário para enviar a requisição
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '?action=pular_vez';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'vendedor_id';
        input.value = vendedorId;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

// Auto-refresh da página a cada 30 segundos
let autoRefreshInterval;

function startAutoRefresh() {
    autoRefreshInterval = setInterval(() => {
        // Só atualiza se não há modais abertos ou formulários sendo preenchidos
        if (!document.querySelector('.modal:not([style*="display: none"])') && 
            !document.activeElement.matches('input, textarea, select')) {
            location.reload();
        }
    }, 30000); // 30 segundos
}

function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
}

// Iniciar auto-refresh quando a página carregar
document.addEventListener('DOMContentLoaded', function() {
    startAutoRefresh();
    
    // Parar auto-refresh quando o usuário estiver interagindo
    document.addEventListener('mousedown', stopAutoRefresh);
    document.addEventListener('keydown', stopAutoRefresh);
    
    // Reiniciar auto-refresh após 5 segundos de inatividade
    let inactivityTimer;
    document.addEventListener('mouseup', () => {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(startAutoRefresh, 5000);
    });
    
    document.addEventListener('keyup', () => {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(startAutoRefresh, 5000);
    });
});

// Adicionar efeito visual ao iniciar atendimento
document.querySelectorAll('form[action*="iniciar_atendimento"]').forEach(form => {
    form.addEventListener('submit', function() {
        const button = this.querySelector('button');
        button.innerHTML = '<div class="loading"></div> Iniciando...';
        button.disabled = true;
    });
});
</script>

