<?php
// Buscar vendedores da loja
$vendedorModel = new Vendedor();
$vendedores = $vendedorModel->getByLoja($_SESSION['user_loja_id']);

// Verificar se a loja tem configuração de API
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT ac.* 
    FROM lojas l 
    JOIN api_config ac ON l.id_api_config = ac.id 
    WHERE l.id = ?
");
$stmt->execute([$_SESSION['user_loja_id']]);
$apiConfig = $stmt->fetch();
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
        <li><a href="?page=fila" class="nav-link">
            <i class="fas fa-list-ol"></i> Fila de Atendimento
        </a></li>
        <li><a href="?page=vendedores" class="nav-link active">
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
    <!-- Mensagens de Sucesso/Erro -->
    <?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            Vendedor criado com sucesso!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error']) && $_GET['error'] == '1'): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            Erro ao criar vendedor. Tente novamente.
        </div>
    <?php endif; ?>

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

    <!-- Ações Principais -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-users-cog"></i>
                Gerenciar Vendedores
            </h3>
        </div>
        
        <div style="display: flex; gap: 15px; flex-wrap: wrap; justify-content: center;">
            <?php if ($apiConfig): ?>
                <form method="POST" action="?action=sincronizar_vendedores" style="display: inline;">
                    <button type="submit" class="btn btn-primary" style="font-size: 16px; padding: 15px 25px;">
                        <i class="fas fa-sync-alt"></i>
                        Sincronizar com ALMODE
                    </button>
                </form>
                <div style="font-size: 12px; color: #666; text-align: center; margin-top: 5px;">
                    <i class="fas fa-info-circle"></i>
                    Busca vendedores automaticamente da API
                </div>
            <?php else: ?>
                <div style="background: rgba(255, 165, 2, 0.1); border: 1px solid rgba(255, 165, 2, 0.3); border-radius: 10px; padding: 15px; text-align: center; color: #f39c12;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>API não configurada</strong><br>
                    <small>Configure a API ALMODE no painel administrativo para sincronizar vendedores automaticamente.</small>
                </div>
            <?php endif; ?>
            
            <button onclick="mostrarModalCadastro()" class="btn btn-success" style="font-size: 16px; padding: 15px 25px;">
                <i class="fas fa-user-plus"></i>
                Adicionar Vendedor Manual
            </button>
            <div style="font-size: 12px; color: #666; text-align: center; margin-top: 5px;">
                <i class="fas fa-info-circle"></i>
                Para vendedores não cadastrados na API
            </div>
        </div>
    </div>

    <!-- Lista de Vendedores -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-list"></i>
                Vendedores Cadastrados (<?= count($vendedores) ?>)
            </h3>
            <button onclick="location.reload()" class="btn btn-secondary">
                <i class="fas fa-sync-alt"></i>
                Atualizar
            </button>
        </div>

        <?php if (!empty($vendedores)): ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Origem</th>
                            <th>CPF</th>
                            <th>Status na Fila</th>
                            <th>Último Atendimento</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($vendedor['nome']) ?></strong>
                                    <?php if ($vendedor['login_almode']): ?>
                                        <br><small style="color: #666;">Login: <?= htmlspecialchars($vendedor['login_almode']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($vendedor['origem'] === 'api'): ?>
                                        <span style="background: #667eea; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                            <i class="fas fa-cloud"></i> API
                                        </span>
                                    <?php else: ?>
                                        <span style="background: #6c757d; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                            <i class="fas fa-keyboard"></i> Manual
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $vendedor['cpf'] ? htmlspecialchars($vendedor['cpf']) : '-' ?>
                                </td>
                                <td>
                                    <form method="POST" action="?action=toggle_vendedor_status" style="display: inline;">
                                        <input type="hidden" name="vendedor_id" value="<?= $vendedor['id'] ?>">
                                        <select name="status" onchange="this.form.submit()" class="form-select" style="width: auto; padding: 6px 10px; font-size: 12px;">
                                            <option value="1" <?= $vendedor['ativo'] ? 'selected' : '' ?>>Ativo</option>
                                            <option value="0" <?= !$vendedor['ativo'] ? 'selected' : '' ?>>Folga</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <?= $vendedor['ultimo_atendimento'] ? formatDateBR($vendedor['ultimo_atendimento']) : '-' ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <?php if ($vendedor['origem'] === 'manual'): ?>
                                            <button onclick="editarVendedor(<?= $vendedor['id'] ?>, '<?= htmlspecialchars($vendedor['nome']) ?>', '<?= htmlspecialchars($vendedor['cpf']) ?>')" class="btn btn-warning" style="font-size: 12px; padding: 6px 10px;">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="excluirVendedor(<?= $vendedor['id'] ?>, '<?= htmlspecialchars($vendedor['nome']) ?>')" class="btn btn-danger" style="font-size: 12px; padding: 6px 10px;">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: #666; padding: 6px 10px;">
                                                <i class="fas fa-lock"></i> Gerenciado pela API
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-users-slash" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                <h3 style="color: #666;">Nenhum Vendedor Cadastrado</h3>
                <p style="color: #999; margin-bottom: 20px;">
                    Adicione vendedores sincronizando com a API ALMODE ou cadastrando manualmente.
                </p>
                <?php if ($apiConfig): ?>
                    <form method="POST" action="?action=sincronizar_vendedores" style="display: inline; margin-right: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sync-alt"></i>
                            Sincronizar com ALMODE
                        </button>
                    </form>
                <?php endif; ?>
                <button onclick="mostrarModalCadastro()" class="btn btn-success">
                    <i class="fas fa-user-plus"></i>
                    Adicionar Vendedor Manual
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de Cadastro/Edição de Vendedor -->
<div id="modalVendedor" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 15px; padding: 30px; width: 90%; max-width: 500px;">
        <h3 id="modalTitle" style="margin-bottom: 20px; text-align: center;">
            <i class="fas fa-user-plus"></i>
            Adicionar Vendedor Manual
        </h3>
        
        <form id="formVendedor" method="POST" action="?action=salvar_vendedor">
            <input type="hidden" id="vendedor_id" name="vendedor_id">
            
            <div class="form-group">
                <label class="form-label" for="modal_nome">
                    <i class="fas fa-user"></i>
                    Nome Completo *
                </label>
                <input 
                    type="text" 
                    id="modal_nome" 
                    name="nome" 
                    class="form-input" 
                    placeholder="Digite o nome completo do vendedor"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="modal_cpf">
                    <i class="fas fa-id-card"></i>
                    CPF (opcional)
                </label>
                <input 
                    type="text" 
                    id="modal_cpf" 
                    name="cpf" 
                    class="form-input" 
                    placeholder="000.000.000-00"
                    maxlength="14"
                >
            </div>

            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 25px;">
                <button type="button" onclick="fecharModal()" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Cancelar
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i>
                    Salvar Vendedor
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* Estilos específicos para a tela de vendedores */
.modal {
    animation: fadeIn 0.3s ease;
}

.modal > div {
    animation: slideInUp 0.3s ease;
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translate(-50%, -40%);
    }
    to {
        opacity: 1;
        transform: translate(-50%, -50%);
    }
}

/* Responsividade */
@media (max-width: 768px) {
    .table {
        font-size: 12px;
    }
    
    .table th,
    .table td {
        padding: 8px 6px;
    }
    
    div[style*="display: flex"][style*="gap: 15px"] {
        flex-direction: column;
        align-items: center;
    }
    
    .modal > div {
        width: 95%;
        padding: 20px;
    }
}
</style>

<script>
// JavaScript para funcionalidades da tela de vendedores
function mostrarModalCadastro() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Adicionar Vendedor Manual';
    document.getElementById('formVendedor').action = '?action=salvar_vendedor';
    document.getElementById('vendedor_id').value = '';
    document.getElementById('modal_nome').value = '';
    document.getElementById('modal_cpf').value = '';
    document.getElementById('modalVendedor').style.display = 'block';
    document.getElementById('modal_nome').focus();
}

function editarVendedor(id, nome, cpf) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Editar Vendedor';
    document.getElementById('formVendedor').action = '?action=editar_vendedor';
    document.getElementById('vendedor_id').value = id;
    document.getElementById('modal_nome').value = nome;
    document.getElementById('modal_cpf').value = cpf || '';
    document.getElementById('modalVendedor').style.display = 'block';
    document.getElementById('modal_nome').focus();
}

function fecharModal() {
    document.getElementById('modalVendedor').style.display = 'none';
}

function excluirVendedor(id, nome) {
    if (confirm(`Tem certeza que deseja excluir o vendedor "${nome}"?\n\nEsta ação não pode ser desfeita.`)) {
        // Criar formulário temporário para exclusão
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '?action=excluir_vendedor';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'vendedor_id';
        input.value = id;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
    }
}

// Máscara para CPF no modal
document.addEventListener('DOMContentLoaded', function() {
    const cpfInput = document.getElementById('modal_cpf');
    cpfInput.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        this.value = value;
    });
});

// Fechar modal clicando fora
document.getElementById('modalVendedor').addEventListener('click', function(e) {
    if (e.target === this) {
        fecharModal();
    }
});

// Fechar modal com ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        fecharModal();
    }
});

// Confirmação para sincronização
document.querySelectorAll('form[action*="sincronizar_vendedores"]').forEach(form => {
    form.addEventListener('submit', function(e) {
        if (!confirm('Deseja sincronizar os vendedores com a API ALMODE?\n\nIsso pode adicionar novos vendedores ou atualizar os existentes.')) {
            e.preventDefault();
            return;
        }
        
        const button = this.querySelector('button');
        button.innerHTML = '<div class="loading"></div> Sincronizando...';
        button.disabled = true;
    });
});

// Loading nos botões de status
document.querySelectorAll('select[name="status"]').forEach(select => {
    select.addEventListener('change', function() {
        const form = this.closest('form');
        const button = document.createElement('div');
        button.innerHTML = '<div class="loading" style="width: 16px; height: 16px;"></div>';
        button.style.display = 'inline-block';
        this.parentNode.appendChild(button);
        this.disabled = true;
    });
});
</script>

