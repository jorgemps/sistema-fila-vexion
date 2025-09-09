<?php
/**
 * Sistema de Fila de Atendimento - Vexion
 * Arquivo principal (index.php)
 */

// Incluir configurações e modelos
if (file_exists('../test_config.php') && isset($_GET['test'])) {
    require_once '../test_config.php';
} else {
    require_once '../app/config/config.php';
}
require_once '../app/models/User.php';
require_once '../app/models/Vendedor.php';
require_once '../app/models/Atendimento.php';
require_once '../app/models/AlmodeAPI.php';

// Roteamento simples
$page = $_GET['page'] ?? 'login';
$action = $_GET['action'] ?? '';

// Verificar se usuário está logado (exceto para login)
if ($page !== 'login' && !isLoggedIn()) {
    redirect('?page=login');
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'login':
            processLogin();
            break;
        case 'logout':
            processLogout();
            break;
        case 'iniciar_atendimento':
            processIniciarAtendimento();
            break;
        case 'salvar_atendimento':
            processSalvarAtendimento();
            break;
        case 'sincronizar_vendedores':
            processSincronizarVendedores();
            break;
        case 'salvar_vendedor':
            processSalvarVendedor();
            break;
        case 'toggle_vendedor_status':
            processToggleVendedorStatus();
            break;
        case 'editar_vendedor':
            processEditarVendedor();
            break;
        case 'excluir_vendedor':
            processExcluirVendedor();
            break;
        case 'pular_vez':
            processPularVez();
            break;
    }
}

// Função para processar login
function processLogin() {
    $email = sanitize($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    
    if (empty($email) || empty($senha)) {
        $_SESSION['error'] = 'Por favor, preencha todos os campos.';
        return;
    }
    
    $userModel = new User();
    $user = $userModel->authenticate($email, $senha);
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nome'] = $user['nome'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_perfil'] = $user['perfil'];
        $_SESSION['user_loja_id'] = $user['id_loja'];
        $_SESSION['user_loja_nome'] = $user['loja_nome'];
        
        redirect('?page=dashboard');
    } else {
        $_SESSION['error'] = 'Email ou senha incorretos.';
    }
}

// Função para processar logout
function processLogout() {
    session_destroy();
    redirect('?page=login');
}

// Função para iniciar atendimento
function processIniciarAtendimento() {
    $vendedorId = (int)$_POST['vendedor_id'];
    
    $vendedorModel = new Vendedor();
    if ($vendedorModel->iniciarAtendimento($vendedorId)) {
        $_SESSION['success'] = 'Atendimento iniciado com sucesso!';
        $_SESSION['atendimento_vendedor_id'] = $vendedorId;
    } else {
        $_SESSION['error'] = 'Erro ao iniciar atendimento.';
    }
    
    redirect('?page=atendimento');
}

// Função para salvar atendimento
function processSalvarAtendimento() {
    $dados = [
        'id_vendedor' => (int)$_POST['id_vendedor'],
        'id_loja' => $_SESSION['user_loja_id'],
        'nome_cliente' => sanitize($_POST['nome_cliente']),
        'cpf_cliente' => sanitize($_POST['cpf_cliente'] ?? ''),
        'status_venda' => $_POST['status_venda'],
        'valor_venda' => $_POST['status_venda'] === 'comprou' ? (float)$_POST['valor_venda'] : null,
        'produto_procurado' => $_POST['status_venda'] === 'nao_comprou' ? sanitize($_POST['produto_procurado']) : null,
        'motivo_nao_compra' => $_POST['status_venda'] === 'nao_comprou' ? sanitize($_POST['motivo_nao_compra']) : null
    ];
    
    $atendimentoModel = new Atendimento();
    if ($atendimentoModel->create($dados)) {
        $_SESSION['success'] = 'Atendimento registrado com sucesso!';
        unset($_SESSION['atendimento_vendedor_id']);
        redirect('?page=fila');
    } else {
        $_SESSION['error'] = 'Erro ao registrar atendimento.';
    }
}

// Função para sincronizar vendedores
function processSincronizarVendedores() {
    try {
        // Buscar configuração da API para a loja do usuário
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT ac.cnpj 
            FROM lojas l 
            JOIN api_config ac ON l.id_api_config = ac.id 
            WHERE l.id = ?
        ");
        $stmt->execute([$_SESSION['user_loja_id']]);
        $config = $stmt->fetch();
        
        if (!$config) {
            throw new Exception('Configuração da API não encontrada para esta loja.');
        }
        
        $api = new AlmodeAPI($config['cnpj']);
        $resultado = $api->sincronizarVendedores('34f660f4-39e4-40e8-92bd-8a2f274a1efe', $_SESSION['user_loja_id']);
        
        if ($resultado['sucesso']) {
            $_SESSION['success'] = $resultado['mensagem'];
        } else {
            $_SESSION['error'] = $resultado['mensagem'];
        }
        
    } catch (Exception $e) {
        $_SESSION['error'] = 'Erro na sincronização: ' . $e->getMessage();
    }
    
    redirect('?page=vendedores');
}

// Função para salvar vendedor manual
function processSalvarVendedor() {
    $dados = [
        'id_loja' => $_SESSION['user_loja_id'],
        'nome' => sanitize($_POST['nome']),
        'cpf' => sanitize($_POST['cpf'] ?? '')
    ];
    
    $vendedorModel = new Vendedor();
    if ($vendedorModel->create($dados)) {
        $_SESSION['success'] = 'Vendedor cadastrado com sucesso!';
    } else {
        $_SESSION['error'] = 'Erro ao cadastrar vendedor.';
    }
    
    redirect('?page=vendedores');
}

// Função para alterar status do vendedor
function processToggleVendedorStatus() {
    $vendedorId = (int)$_POST['vendedor_id'];
    $status = (int)$_POST['status'];
    
    $vendedorModel = new Vendedor();
    if ($vendedorModel->updateStatus($vendedorId, $status)) {
        $_SESSION['success'] = 'Status do vendedor atualizado!';
    } else {
        $_SESSION['error'] = 'Erro ao atualizar status.';
    }
    
    redirect('?page=vendedores');
}

// Função para editar vendedor manual
function processEditarVendedor() {
    $vendedorId = (int)$_POST['vendedor_id'];
    $dados = [
        'nome' => sanitize($_POST['nome']),
        'cpf' => sanitize($_POST['cpf'] ?? '')
    ];
    
    $vendedorModel = new Vendedor();
    if ($vendedorModel->update($vendedorId, $dados)) {
        $_SESSION['success'] = 'Vendedor atualizado com sucesso!';
    } else {
        $_SESSION['error'] = 'Erro ao atualizar vendedor.';
    }
    
    redirect('?page=vendedores');
}

// Função para excluir vendedor manual
function processExcluirVendedor() {
    $vendedorId = (int)$_POST['vendedor_id'];
    
    $vendedorModel = new Vendedor();
    if ($vendedorModel->delete($vendedorId)) {
        $_SESSION['success'] = 'Vendedor excluído com sucesso!';
    } else {
        $_SESSION['error'] = 'Erro ao excluir vendedor.';
    }
    
    redirect('?page=vendedores');
}

// Função para pular vez do vendedor
function processPularVez() {
    $vendedorId = (int)$_POST['vendedor_id'];
    
    $vendedorModel = new Vendedor();
    if ($vendedorModel->pularVez($vendedorId)) {
        $_SESSION['success'] = 'Vez do vendedor alterada com sucesso!';
    } else {
        $_SESSION['error'] = 'Erro ao alterar vez do vendedor.';
    }
    
    redirect('?page=fila');
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php
    // Incluir a página solicitada
    switch ($page) {
        case 'login':
            include '../app/views/login.php';
            break;
        case 'dashboard':
            include '../app/views/dashboard.php';
            break;
        case 'fila':
            include '../app/views/fila.php';
            break;
        case 'atendimento':
            include '../app/views/atendimento.php';
            break;
        case 'vendedores':
            include '../app/views/vendedores.php';
            break;
        case 'relatorios':
            include '../app/views/relatorios.php';
            break;
        case 'admin':
            if (isAdmin()) {
                include '../app/views/admin.php';
            } else {
                redirect('?page=dashboard');
            }
            break;
        default:
            include '../app/views/dashboard.php';
    }
    ?>
    
    <script src="../assets/js/script.js"></script>
</body>
</html>

