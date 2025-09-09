<?php
/**
 * Script de Instalação Automática - Sistema de Fila Vexion
 * Execute este arquivo apenas UMA VEZ após fazer upload para a Hostinger
 */

// Verificar se já foi instalado
if (file_exists('app/config/config.php') && !isset($_GET['force'])) {
    die('Sistema já instalado. Para reinstalar, acesse: install.php?force=1');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Processar formulários
if ($_POST) {
    switch ($step) {
        case 1:
            // Testar conexão com banco
            try {
                $dsn = "mysql:host={$_POST['db_host']};dbname={$_POST['db_name']};charset=utf8mb4";
                $pdo = new PDO($dsn, $_POST['db_user'], $_POST['db_pass']);
                
                // Salvar configurações na sessão
                session_start();
                $_SESSION['install_config'] = $_POST;
                header('Location: install.php?step=2');
                exit;
                
            } catch (PDOException $e) {
                $error = "Erro de conexão: " . $e->getMessage();
            }
            break;
            
        case 2:
            // Criar arquivo de configuração e executar SQL
            session_start();
            $config = $_SESSION['install_config'];
            
            // Criar arquivo config.php
            $configContent = file_get_contents('app/config/config_hostinger.php');
            $configContent = str_replace('u895305183_vexion_fila', $config['db_name'], $configContent);
            $configContent = str_replace('u895305183_user', $config['db_user'], $configContent);
            $configContent = str_replace('Appfila@123', $config['db_pass'], $configContent);
            $configContent = str_replace('localhost', $config['db_host'], $configContent);
            $configContent = str_replace('https://fila.vexion.com.br', $_POST['site_url'], $configContent);
            $configContent = str_replace('vexion_fila_salt_', $_POST['hash_salt'] . '_', $configContent);
            
            file_put_contents('app/config/config.php', $configContent);
            
            // Executar SQL
            try {
                $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";
                $pdo = new PDO($dsn, $config['db_user'], $config['db_pass']);
                
                $sql = file_get_contents('sql/database.sql');
                $pdo->exec($sql);
                
                header('Location: install.php?step=3');
                exit;
                
            } catch (Exception $e) {
                $error = "Erro ao executar SQL: " . $e->getMessage();
            }
            break;
            
        case 3:
            // Criar usuário administrador
            try {
                require_once 'app/config/config.php';
                
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("
                    INSERT INTO usuarios (nome, email, senha, perfil, ativo) 
                    VALUES (?, ?, ?, 'admin', 1)
                ");
                $stmt->execute([
                    $_POST['admin_nome'],
                    $_POST['admin_email'],
                    password_hash($_POST['admin_senha'], PASSWORD_DEFAULT)
                ]);
                
                header('Location: install.php?step=4');
                exit;
                
            } catch (Exception $e) {
                $error = "Erro ao criar administrador: " . $e->getMessage();
            }
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - Sistema de Fila Vexion</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.2);
        }
        h1 {
            text-align: center;
            color: #667eea;
            margin-bottom: 30px;
        }
        .step {
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .error {
            background: #ff4757;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .success {
            background: #2ed573;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .info {
            background: #3742fa;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        small {
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Instalação do Sistema de Fila Vexion</h1>
        
        <div class="step">
            Passo <?= $step ?> de 4
        </div>
        
        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
            <div class="info">
                <strong>Passo 1:</strong> Configuração do Banco de Dados<br>
                Insira as informações do seu banco MySQL da Hostinger.
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Host do Banco:</label>
                    <input type="text" name="db_host" value="localhost" required>
                    <small>Geralmente é "localhost" na Hostinger</small>
                </div>
                
                <div class="form-group">
                    <label>Nome do Banco:</label>
                    <input type="text" name="db_name" placeholder="u123456789_vexion_fila" required>
                    <small>Nome do banco criado no painel da Hostinger</small>
                </div>
                
                <div class="form-group">
                    <label>Usuário do Banco:</label>
                    <input type="text" name="db_user" placeholder="u123456789_user" required>
                    <small>Usuário do banco de dados</small>
                </div>
                
                <div class="form-group">
                    <label>Senha do Banco:</label>
                    <input type="password" name="db_pass" required>
                    <small>Senha do banco de dados</small>
                </div>
                
                <button type="submit">Testar Conexão e Continuar</button>
            </form>
            
        <?php elseif ($step == 2): ?>
            <div class="info">
                <strong>Passo 2:</strong> Configurações do Site<br>
                Configure as informações básicas do sistema.
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>URL do Site:</label>
                    <input type="url" name="site_url" value="https://<?= $_SERVER['HTTP_HOST'] ?>" required>
                    <small>URL completa do seu site (com https://)</small>
                </div>
                
                <div class="form-group">
                    <label>Salt de Segurança:</label>
                    <input type="text" name="hash_salt" value="<?= uniqid('vexion_', true) ?>" required>
                    <small>Chave única para segurança (pode manter a gerada)</small>
                </div>
                
                <button type="submit">Criar Configuração e Instalar Banco</button>
            </form>
            
        <?php elseif ($step == 3): ?>
            <div class="info">
                <strong>Passo 3:</strong> Criar Administrador<br>
                Crie o primeiro usuário administrador do sistema.
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nome Completo:</label>
                    <input type="text" name="admin_nome" placeholder="Administrador" required>
                </div>
                
                <div class="form-group">
                    <label>E-mail:</label>
                    <input type="email" name="admin_email" placeholder="admin@seudominio.com" required>
                    <small>Este será seu login no sistema</small>
                </div>
                
                <div class="form-group">
                    <label>Senha:</label>
                    <input type="password" name="admin_senha" minlength="6" required>
                    <small>Mínimo 6 caracteres</small>
                </div>
                
                <button type="submit">Criar Administrador</button>
            </form>
            
        <?php elseif ($step == 4): ?>
            <div class="success">
                <h2>🎉 Instalação Concluída!</h2>
                <p>O Sistema de Fila Vexion foi instalado com sucesso.</p>
            </div>
            
            <div class="info">
                <h3>Próximos Passos:</h3>
                <ol>
                    <li><strong>Faça login</strong> com as credenciais de administrador criadas</li>
                    <li><strong>Configure a API ALMODE</strong> no painel administrativo</li>
                    <li><strong>Crie sua primeira loja</strong> e associe à API</li>
                    <li><strong>Adicione usuários gerentes</strong> para cada loja</li>
                    <li><strong>Sincronize os vendedores</strong> ou adicione manualmente</li>
                </ol>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="index.php" style="background: linear-gradient(45deg, #2ed573, #1e90ff); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block;">
                    🚀 Acessar Sistema
                </a>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; color: #856404;">
                <strong>⚠️ Importante:</strong> Por segurança, delete o arquivo <code>install.php</code> após a instalação.
            </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 30px; color: #666; font-size: 14px;">
            Sistema de Fila Vexion v1.0 - Setembro 2025
        </div>
    </div>
</body>
</html>

