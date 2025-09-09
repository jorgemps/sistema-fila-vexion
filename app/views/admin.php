<?php
// Verificar se está logado e é admin
if (!isLoggedIn() || $_SESSION['user_perfil'] !== 'admin') {
    redirect('?page=dashboard');
}

// Buscar configuração atual da API
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT ac.* 
    FROM lojas l 
    JOIN api_config ac ON l.id_api_config = ac.id 
    WHERE l.id = ?
");
$stmt->execute([$_SESSION['user_loja_id']]);
$apiConfig = $stmt->fetch();

// Processar formulário de configuração da API
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'configurar_api') {
    try {
        $dominio = sanitize($_POST['dominio']);
        $usuario = sanitize($_POST['usuario']);
        $senha = sanitize($_POST['senha']);
        
        if ($apiConfig) {
            // Atualizar configuração existente
            $stmt = $db->prepare("
                UPDATE api_config 
                SET dominio = ?, usuario = ?, senha = ?, data_atualizacao = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$dominio, $usuario, $senha, $apiConfig['id']]);
        } else {
            // Criar nova configuração
            $stmt = $db->prepare("
                INSERT INTO api_config (dominio, usuario, senha, data_criacao) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$dominio, $usuario, $senha]);
            
            $apiConfigId = $db->lastInsertId();
            
            // Atualizar loja para usar esta configuração
            $stmt = $db->prepare("UPDATE lojas SET id_api_config = ? WHERE id = ?");
            $stmt->execute([$apiConfigId, $_SESSION['user_loja_id']]);
        }
        
        $successMessage = 'Configuração da API atualizada com sucesso!';
        
        // Recarregar configuração
        $stmt = $db->prepare("
            SELECT ac.* 
            FROM lojas l 
            JOIN api_config ac ON l.id_api_config = ac.id 
            WHERE l.id = ?
        ");
        $stmt->execute([$_SESSION['user_loja_id']]);
        $apiConfig = $stmt->fetch();
        
    } catch (Exception $e) {
        $errorMessage = 'Erro ao salvar configuração: ' . $e->getMessage();
    }
}

// Testar conexão com API
$testeApi = null;
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'testar_api' && $apiConfig) {
    try {
        $api = new AlmodeAPI();
        $testeApi = $api->testarConexao($_SESSION['user_loja_id']);
    } catch (Exception $e) {
        $testeApi = ['success' => false, 'message' => $e->getMessage()];
    }
}
?>

<!-- Header -->
<div class="header">
    <a href="?page=dashboard" class="logo">
        <i class="fas fa-cog"></i>
        Sistema de Fila - Vexion
    </a>
    <div class="user-info">
        <span class="user-name">
            <i class="fas fa-user-shield"></i>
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
        <li><a href="?page=relatorios" class="nav-link">
            <i class="fas fa-chart-line"></i> Relatórios
        </a></li>
        <li><a href="?page=admin" class="nav-link active">
            <i class="fas fa-cog"></i> Administração
        </a></li>
    </ul>
</nav>

<!-- Conteúdo Principal -->
<div class="container">
    <div class="page-header">
        <h1 class="page-title">
            <i class="fas fa-cog"></i>
            Administração do Sistema
        </h1>
        <p class="page-subtitle">Configurações avançadas e integração com API ALMODE</p>
    </div>

    <!-- Mensagens -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= $successMessage ?>
        </div>
    <?php endif; ?>

    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <?= $errorMessage ?>
        </div>
    <?php endif; ?>

    <!-- Configuração da API ALMODE -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-cloud"></i>
                Configuração da API ALMODE
            </h3>
        </div>
        
        <form method="POST" class="config-form">
            <input type="hidden" name="action" value="configurar_api">
            
            <div class="form-group">
                <label for="dominio">
                    <i class="fas fa-globe"></i>
                    Domínio Completo da API
                </label>
                <input 
                    type="url" 
                    id="dominio" 
                    name="dominio" 
                    class="form-control" 
                    placeholder="https://franquias.amctextil.com.br"
                    value="<?= htmlspecialchars($apiConfig['dominio'] ?? '') ?>"
                    required
                >
                <small class="form-help">
                    <i class="fas fa-info-circle"></i>
                    URL completa do sistema ALMODE (ex: https://franquias.amctextil.com.br)
                </small>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="usuario">
                        <i class="fas fa-user"></i>
                        Usuário da API
                    </label>
                    <input 
                        type="text" 
                        id="usuario" 
                        name="usuario" 
                        class="form-control" 
                        placeholder="teste1"
                        value="<?= htmlspecialchars($apiConfig['usuario'] ?? '') ?>"
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label for="senha">
                        <i class="fas fa-lock"></i>
                        Senha da API
                    </label>
                    <input 
                        type="password" 
                        id="senha" 
                        name="senha" 
                        class="form-control" 
                        placeholder="••••••••"
                        value="<?= htmlspecialchars($apiConfig['senha'] ?? '') ?>"
                        required
                    >
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Salvar Configuração
                </button>
                
                <?php if ($apiConfig): ?>
                    <button type="submit" name="action" value="testar_api" class="btn btn-secondary">
                        <i class="fas fa-plug"></i>
                        Testar Conexão
                    </button>
                <?php endif; ?>
            </div>
        </form>
        
        <!-- Resultado do Teste -->
        <?php if ($testeApi): ?>
            <div class="test-result">
                <?php if ($testeApi['success']): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Conexão bem-sucedida!</strong><br>
                        <?= htmlspecialchars($testeApi['message']) ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle"></i>
                        <strong>Falha na conexão:</strong><br>
                        <?= htmlspecialchars($testeApi['message']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Status da Integração -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i>
                Status da Integração
            </h3>
        </div>
        
        <div class="status-grid">
            <div class="status-item">
                <div class="status-icon <?= $apiConfig ? 'success' : 'warning' ?>">
                    <i class="fas fa-<?= $apiConfig ? 'check' : 'exclamation-triangle' ?>"></i>
                </div>
                <div class="status-content">
                    <h4>Configuração da API</h4>
                    <p><?= $apiConfig ? 'Configurada' : 'Não configurada' ?></p>
                </div>
            </div>
            
            <div class="status-item">
                <div class="status-icon <?= ($testeApi && $testeApi['success']) ? 'success' : 'inactive' ?>">
                    <i class="fas fa-<?= ($testeApi && $testeApi['success']) ? 'wifi' : 'wifi-slash' ?>"></i>
                </div>
                <div class="status-content">
                    <h4>Conexão com API</h4>
                    <p><?= ($testeApi && $testeApi['success']) ? 'Ativa' : 'Não testada' ?></p>
                </div>
            </div>
            
            <div class="status-item">
                <div class="status-icon info">
                    <i class="fas fa-sync"></i>
                </div>
                <div class="status-content">
                    <h4>Sincronização</h4>
                    <p><?= $apiConfig ? 'Disponível' : 'Indisponível' ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Informações do Sistema -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-server"></i>
                Informações do Sistema
            </h3>
        </div>
        
        <div class="system-info">
            <div class="info-row">
                <span class="info-label">Versão do Sistema:</span>
                <span class="info-value">1.0.0</span>
            </div>
            <div class="info-row">
                <span class="info-label">Última Atualização:</span>
                <span class="info-value"><?= date('d/m/Y H:i') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Loja Atual:</span>
                <span class="info-value"><?= $_SESSION['user_loja_nome'] ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Usuário Logado:</span>
                <span class="info-value"><?= $_SESSION['user_nome'] ?> (<?= $_SESSION['user_perfil'] ?>)</span>
            </div>
        </div>
    </div>
</div>

<style>
.config-form {
    padding: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-group label i {
    margin-right: 8px;
    color: #667eea;
}

.form-control {
    width: 100%;
    padding: 12px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
}

.form-help {
    display: block;
    margin-top: 5px;
    font-size: 12px;
    color: #666;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e1e5e9;
}

.test-result {
    margin-top: 20px;
    padding: 0 20px 20px;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-success {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
}

.alert-danger {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
}

.status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    padding: 20px;
}

.status-item {
    display: flex;
    align-items: center;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.status-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    font-size: 20px;
}

.status-icon.success {
    background: #28a745;
    color: white;
}

.status-icon.warning {
    background: #ffc107;
    color: white;
}

.status-icon.inactive {
    background: #6c757d;
    color: white;
}

.status-icon.info {
    background: #17a2b8;
    color: white;
}

.status-content h4 {
    margin: 0 0 5px 0;
    font-size: 16px;
    color: #333;
}

.status-content p {
    margin: 0;
    font-size: 14px;
    color: #666;
}

.system-info {
    padding: 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #e1e5e9;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 500;
    color: #333;
}

.info-value {
    color: #666;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .status-grid {
        grid-template-columns: 1fr;
    }
    
    .info-row {
        flex-direction: column;
        gap: 5px;
    }
}
</style>

