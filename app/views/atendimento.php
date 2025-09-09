<?php
// Verificar se há um atendimento em andamento
$vendedorId = $_SESSION['atendimento_vendedor_id'] ?? null;
$vendedor = null;

if ($vendedorId) {
    $vendedorModel = new Vendedor();
    $vendedor = $vendedorModel->findById($vendedorId);
}

// Se não há atendimento em andamento, redirecionar para a fila
if (!$vendedor) {
    $_SESSION['error'] = 'Nenhum atendimento em andamento. Inicie um atendimento na fila.';
    redirect('?page=fila');
}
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

    <!-- Informações do Atendimento -->
    <div class="card" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; margin-bottom: 30px;">
        <div style="text-align: center; padding: 20px;">
            <h2 style="color: white; margin-bottom: 10px;">
                <i class="fas fa-handshake"></i>
                Registrar Atendimento
            </h2>
            <h3 style="color: white; margin-bottom: 5px;">
                Vendedor: <?= htmlspecialchars($vendedor['nome']) ?>
            </h3>
            <p style="color: rgba(255,255,255,0.8);">
                <i class="fas fa-clock"></i>
                Atendimento iniciado em <?= date('d/m/Y H:i') ?>
            </p>
        </div>
    </div>

    <!-- Formulário de Atendimento -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-clipboard-list"></i>
                Dados do Atendimento
            </h3>
            <a href="?page=fila" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Voltar à Fila
            </a>
        </div>

        <form method="POST" action="?action=salvar_atendimento" id="atendimentoForm">
            <input type="hidden" name="id_vendedor" value="<?= $vendedor['id'] ?>">
            
            <!-- Dados do Cliente -->
            <div class="form-group">
                <label class="form-label" for="nome_cliente">
                    <i class="fas fa-user"></i>
                    Nome do Cliente *
                </label>
                <input 
                    type="text" 
                    id="nome_cliente" 
                    name="nome_cliente" 
                    class="form-input" 
                    placeholder="Digite o nome completo do cliente"
                    required
                    autocomplete="off"
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="cpf_cliente">
                    <i class="fas fa-id-card"></i>
                    CPF do Cliente (opcional)
                </label>
                <input 
                    type="text" 
                    id="cpf_cliente" 
                    name="cpf_cliente" 
                    class="form-input" 
                    placeholder="000.000.000-00"
                    maxlength="14"
                >
                <small style="color: #666; font-size: 12px;">
                    <i class="fas fa-info-circle"></i>
                    O CPF pode ser usado para buscar vendas na API ALMODE
                </small>
            </div>

            <!-- Status da Venda -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-shopping-cart"></i>
                    A venda foi realizada? *
                </label>
                <div class="form-radio">
                    <label class="radio-option">
                        <input type="radio" name="status_venda" value="comprou" required>
                        <span style="color: #2ed573; font-weight: bold;">
                            <i class="fas fa-check-circle"></i>
                            Sim, o cliente comprou
                        </span>
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="status_venda" value="nao_comprou" required>
                        <span style="color: #ff4757; font-weight: bold;">
                            <i class="fas fa-times-circle"></i>
                            Não, o cliente não comprou
                        </span>
                    </label>
                </div>
            </div>

            <!-- Campos para quando COMPROU -->
            <div id="campos_comprou" style="display: none;">
                <div class="card" style="background: rgba(46, 213, 115, 0.1); border: 2px solid rgba(46, 213, 115, 0.3); margin: 20px 0;">
                    <h4 style="color: #2ed573; margin-bottom: 20px;">
                        <i class="fas fa-money-bill-wave"></i>
                        Dados da Venda
                    </h4>
                    
                    <div class="form-group">
                        <label class="form-label" for="valor_venda">
                            <i class="fas fa-dollar-sign"></i>
                            Valor Total da Venda *
                        </label>
                        <input 
                            type="number" 
                            id="valor_venda" 
                            name="valor_venda" 
                            class="form-input" 
                            placeholder="0,00"
                            step="0.01"
                            min="0"
                        >
                    </div>

                    <div class="form-group">
                        <button type="button" class="btn btn-primary" onclick="buscarVendaAPI()">
                            <i class="fas fa-search"></i>
                            Buscar Venda na API ALMODE
                        </button>
                        <small style="display: block; margin-top: 5px; color: #666;">
                            <i class="fas fa-info-circle"></i>
                            Use esta opção para buscar automaticamente os dados da venda usando o CPF do cliente
                        </small>
                    </div>
                </div>
            </div>

            <!-- Campos para quando NÃO COMPROU -->
            <div id="campos_nao_comprou" style="display: none;">
                <div class="card" style="background: rgba(255, 71, 87, 0.1); border: 2px solid rgba(255, 71, 87, 0.3); margin: 20px 0;">
                    <h4 style="color: #ff4757; margin-bottom: 20px;">
                        <i class="fas fa-question-circle"></i>
                        Informações sobre a Não Compra
                    </h4>
                    
                    <div class="form-group">
                        <label class="form-label" for="produto_procurado">
                            <i class="fas fa-search"></i>
                            O que o cliente estava procurando?
                        </label>
                        <input 
                            type="text" 
                            id="produto_procurado" 
                            name="produto_procurado" 
                            class="form-input" 
                            placeholder="Ex: Camisa polo azul tamanho M, Calça jeans feminina..."
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="motivo_nao_compra">
                            <i class="fas fa-comment-alt"></i>
                            Por que o cliente não comprou?
                        </label>
                        <textarea 
                            id="motivo_nao_compra" 
                            name="motivo_nao_compra" 
                            class="form-input" 
                            rows="3"
                            placeholder="Ex: Não tinha o tamanho, preço muito alto, apenas pesquisando preços..."
                        ></textarea>
                    </div>

                    <!-- Motivos Rápidos -->
                    <div class="form-group">
                        <label class="form-label">Motivos Comuns (clique para selecionar):</label>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px;">
                            <button type="button" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;" onclick="adicionarMotivo('Não tinha o tamanho')">Não tinha o tamanho</button>
                            <button type="button" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;" onclick="adicionarMotivo('Preço muito alto')">Preço muito alto</button>
                            <button type="button" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;" onclick="adicionarMotivo('Apenas pesquisando')">Apenas pesquisando</button>
                            <button type="button" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;" onclick="adicionarMotivo('Não gostou do produto')">Não gostou do produto</button>
                            <button type="button" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;" onclick="adicionarMotivo('Vai pensar')">Vai pensar</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botões de Ação -->
            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
                <a href="?page=fila" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Cancelar
                </a>
                <button type="submit" class="btn btn-success" style="font-size: 18px; padding: 15px 30px;">
                    <i class="fas fa-save"></i>
                    Salvar Atendimento
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* Estilos específicos para a tela de atendimento */
.radio-option {
    background: white;
    border: 2px solid #e1e5e9;
    border-radius: 10px;
    padding: 15px;
    transition: all 0.3s ease;
    cursor: pointer;
    flex: 1;
}

.radio-option:hover {
    border-color: #667eea;
    transform: translateY(-2px);
}

.radio-option input[type="radio"]:checked + span {
    font-weight: bold;
}

.radio-option:has(input[type="radio"]:checked) {
    border-color: #667eea;
    background: rgba(102, 126, 234, 0.1);
}

/* Animações para mostrar/ocultar campos */
#campos_comprou, #campos_nao_comprou {
    transition: all 0.3s ease;
    overflow: hidden;
}

/* Responsividade */
@media (max-width: 768px) {
    .form-radio {
        flex-direction: column;
        gap: 10px;
    }
    
    .radio-option {
        text-align: center;
    }
    
    div[style*="display: flex"][style*="gap: 15px"] {
        flex-direction: column;
    }
    
    div[style*="display: flex"][style*="flex-wrap: wrap"] {
        justify-content: center;
    }
}
</style>

<script>
// JavaScript para funcionalidades da tela de atendimento
document.addEventListener('DOMContentLoaded', function() {
    // Focar no campo nome do cliente
    document.getElementById('nome_cliente').focus();
    
    // Controlar exibição dos campos baseado no status da venda
    const radios = document.querySelectorAll('input[name="status_venda"]');
    const camposComprou = document.getElementById('campos_comprou');
    const camposNaoComprou = document.getElementById('campos_nao_comprou');
    const valorVenda = document.getElementById('valor_venda');
    
    radios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'comprou') {
                camposComprou.style.display = 'block';
                camposNaoComprou.style.display = 'none';
                valorVenda.required = true;
                
                // Remover required dos campos de não compra
                document.getElementById('produto_procurado').required = false;
                document.getElementById('motivo_nao_compra').required = false;
            } else {
                camposComprou.style.display = 'none';
                camposNaoComprou.style.display = 'block';
                valorVenda.required = false;
                
                // Não tornar obrigatório, mas sugerir preenchimento
                // document.getElementById('produto_procurado').required = true;
                // document.getElementById('motivo_nao_compra').required = true;
            }
        });
    });
    
    // Máscara para CPF
    const cpfInput = document.getElementById('cpf_cliente');
    cpfInput.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        this.value = value;
    });
    
    // Máscara para valor monetário
    const valorInput = document.getElementById('valor_venda');
    valorInput.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        value = (value / 100).toFixed(2);
        this.value = value;
    });
});

// Função para adicionar motivo rápido
function adicionarMotivo(motivo) {
    const campo = document.getElementById('motivo_nao_compra');
    if (campo.value) {
        campo.value += ', ' + motivo;
    } else {
        campo.value = motivo;
    }
}

// Função para buscar venda na API (placeholder)
function buscarVendaAPI() {
    const cpf = document.getElementById('cpf_cliente').value;
    
    if (!cpf) {
        alert('Por favor, informe o CPF do cliente para buscar a venda na API.');
        document.getElementById('cpf_cliente').focus();
        return;
    }
    
    // Aqui seria implementada a busca na API ALMODE
    alert('Funcionalidade de busca na API será implementada na próxima fase.\n\nPor enquanto, digite o valor manualmente.');
}

// Validação do formulário
document.getElementById('atendimentoForm').addEventListener('submit', function(e) {
    const nomeCliente = document.getElementById('nome_cliente').value.trim();
    const statusVenda = document.querySelector('input[name="status_venda"]:checked');
    
    if (!nomeCliente) {
        alert('Por favor, informe o nome do cliente.');
        document.getElementById('nome_cliente').focus();
        e.preventDefault();
        return;
    }
    
    if (!statusVenda) {
        alert('Por favor, informe se a venda foi realizada ou não.');
        e.preventDefault();
        return;
    }
    
    if (statusVenda.value === 'comprou') {
        const valorVenda = document.getElementById('valor_venda').value;
        if (!valorVenda || parseFloat(valorVenda) <= 0) {
            alert('Por favor, informe o valor da venda.');
            document.getElementById('valor_venda').focus();
            e.preventDefault();
            return;
        }
    }
    
    // Confirmar salvamento
    if (!confirm('Tem certeza que deseja salvar este atendimento?')) {
        e.preventDefault();
        return;
    }
    
    // Adicionar loading no botão
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<div class="loading"></div> Salvando...';
    submitBtn.disabled = true;
});
</script>

