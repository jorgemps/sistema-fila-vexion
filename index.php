<?php
/**
 * Sistema de Fila de Atendimento - Vexion
 * Arquivo principal (index.php) - VERSÃO FINAL
 */

// Incluir configurações e modelos
require_once 'app/config/config.php';
require_once 'app/models/User.php';
require_once 'app/models/Vendedor.php';
require_once 'app/models/Atendimento.php';
require_once 'app/models/AlmodeAPI.php';

// Processar ações
$action = $_GET['action'] ?? '';
$page = $_GET['page'] ?? 'login';

// Se não estiver logado, forçar login
if (!isLoggedIn() && $page !== 'login' && $action !== 'login') {
    $page = 'login';
}

// Processar login
if ($action === 'login' && $_POST) {
    $email = sanitize($_POST['email']);
    $senha = $_POST['senha'];
    
    $user = new User();
    $userData = $user->authenticate($email, $senha);
    
    if ($userData) {
        $_SESSION['user_id'] = $userData['id'];
        $_SESSION['user_nome'] = $userData['nome'];
        $_SESSION['user_email'] = $userData['email'];
        $_SESSION['user_perfil'] = $userData['perfil'];
        $_SESSION['user_loja_id'] = $userData['id_loja'];
        $_SESSION['user_loja_nome'] = $userData['loja_nome'];
        
        redirect('?page=dashboard');
    } else {
        $error = 'E-mail ou senha incorretos.';
    }
}

// Processar logout
if ($action === 'logout') {
    session_destroy();
    redirect('?page=login');
}

// Processar ações AJAX
if ($action === 'ajax') {
    header('Content-Type: application/json');
    
    $ajax_action = $_POST['ajax_action'] ?? '';
    
    switch ($ajax_action) {
        case 'proximo_vendedor':
            $vendedor = new Vendedor();
            $proximo = $vendedor->getProximoVendedor($_SESSION['user_loja_id']);
            echo json_encode(['success' => true, 'vendedor' => $proximo]);
            break;
            
        case 'iniciar_atendimento':
            $vendedor_id = $_POST['vendedor_id'];
            $vendedor = new Vendedor();
            $vendedor->marcarAtendimento($vendedor_id);
            echo json_encode(['success' => true]);
            break;
            
        case 'salvar_atendimento':
            $atendimento = new Atendimento();
            $dados = [
                'id_vendedor' => $_POST['id_vendedor'],
                'id_loja' => $_SESSION['user_loja_id'],
                'nome_cliente' => sanitize($_POST['nome_cliente']),
                'cpf_cliente' => sanitize($_POST['cpf_cliente']),
                'status_venda' => $_POST['status_venda'],
                'valor_venda' => $_POST['valor_venda'] ? floatval($_POST['valor_venda']) : null,
                'produto_procurado' => sanitize($_POST['produto_procurado']),
                'motivo_nao_compra' => sanitize($_POST['motivo_nao_compra'])
            ];
            
            $id = $atendimento->criar($dados);
            echo json_encode(['success' => true, 'id' => $id]);
            break;
            
        case 'buscar_venda_almode':
            $cpf = sanitize($_POST['cpf']);
            $api = new AlmodeAPI();
            $venda = $api->buscarVendaPorCPF($cpf, $_SESSION['user_loja_id']);
            echo json_encode($venda);
            break;
            
        case 'sincronizar_vendedores':
            $vendedor = new Vendedor();
            $resultado = $vendedor->sincronizarComAlmode($_SESSION['user_loja_id']);
            echo json_encode($resultado);
            break;
            
        case 'toggle_vendedor':
            $vendedor_id = $_POST['vendedor_id'];
            $vendedor = new Vendedor();
            $resultado = $vendedor->toggleStatus($vendedor_id);
            echo json_encode(['success' => $resultado]);
            break;
            
        case 'dashboard_stats':
            $atendimento = new Atendimento();
            $stats = $atendimento->getEstatisticas($_SESSION['user_loja_id']);
            echo json_encode($stats);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Ação não encontrada']);
    }
    exit;
}

// Processar outras ações
switch ($action) {
    case 'criar_vendedor':
        if ($_POST && isLoggedIn()) {
            $vendedor = new Vendedor();
            $dados = [
                'id_loja' => $_SESSION['user_loja_id'],
                'nome' => sanitize($_POST['nome']),
                'cpf' => sanitize($_POST['cpf']),
                'origem' => 'manual'
            ];
            
            if ($vendedor->criar($dados)) {
                $_SESSION['success_message'] = 'Vendedor criado com sucesso!';
                redirect('?page=vendedores&success=1');
            } else {
                $_SESSION['error_message'] = 'Erro ao criar vendedor.';
                redirect('?page=vendedores&error=1');
            }
        }
        break;
        
    case 'editar_vendedor':
        if ($_POST && isLoggedIn()) {
            $vendedor = new Vendedor();
            $dados = [
                'nome' => sanitize($_POST['nome']),
                'cpf' => sanitize($_POST['cpf'])
            ];
            
            if ($vendedor->atualizar($_POST['id'], $dados)) {
                $success = 'Vendedor atualizado com sucesso!';
            } else {
                $error = 'Erro ao atualizar vendedor.';
            }
        }
        break;
}

// Definir título da página
$pageTitle = 'Sistema de Fila Vexion';
switch ($page) {
    case 'dashboard':
        $pageTitle = 'Dashboard - Sistema de Fila';
        break;
    case 'fila':
        $pageTitle = 'Fila de Atendimento - Sistema de Fila';
        break;
    case 'atendimento':
        $pageTitle = 'Novo Atendimento - Sistema de Fila';
        break;
    case 'vendedores':
        $pageTitle = 'Gerenciar Vendedores - Sistema de Fila';
        break;
    case 'relatorios':
        $pageTitle = 'Relatórios - Sistema de Fila';
        break;
    case 'admin':
        $pageTitle = 'Administração - Sistema de Fila';
        break;
    case 'login':
        $pageTitle = 'Login - Sistema de Fila';
        break;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php
    // Incluir a view apropriada
    switch ($page) {
        case 'login':
            include 'app/views/login.php';
            break;
        case 'dashboard':
            include 'app/views/dashboard.php';
            break;
        case 'fila':
            include 'app/views/fila.php';
            break;
        case 'atendimento':
            include 'app/views/atendimento.php';
            break;
        case 'vendedores':
            include 'app/views/vendedores.php';
            break;
        case 'relatorios':
            include 'app/views/relatorios.php';
            break;
        case 'admin':
            include 'app/views/admin.php';
            break;
        default:
            include 'app/views/login.php';
    }
    ?>
    
    <script src="assets/js/script.js"></script>
</body>
</html>

