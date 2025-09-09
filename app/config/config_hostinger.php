<?php
/**
 * Configuração para Produção - Hostinger
 * Renomeie este arquivo para config.php após configurar
 */

// ⚠️ IMPORTANTE: Configure estas variáveis com os dados da sua Hostinger
define('DB_HOST', 'localhost'); // Geralmente 'localhost' na Hostinger
define('DB_NAME', 'u895305183_vexion_fila'); // Substitua pelo nome do seu banco
define('DB_USER', 'u895305183_user'); // Substitua pelo seu usuário
define('DB_PASS', 'Appfila@123'); // Substitua pela sua senha
define('DB_CHARSET', 'utf8mb4');

// Configurações do site
define('SITE_URL', 'https://fila.vexion.com.br'); // Substitua pelo seu domínio
define('SITE_NAME', 'Sistema de Fila Vexion');
define('TIMEZONE', 'America/Sao_Paulo');
define('SESSION_TIMEOUT', 3600); // 1 hora
define('HASH_SALT', 'vexion_fila_salt_' . date('Y')); // Mude para algo único
define('DEBUG_MODE', false); // SEMPRE false em produção

// Classe de conexão com banco de dados
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // Em produção, não mostrar detalhes do erro
            if (DEBUG_MODE) {
                die("Erro de conexão: " . $e->getMessage());
            } else {
                die("Erro de conexão com o banco de dados. Contate o administrador.");
            }
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// Funções auxiliares
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['user_perfil'] === 'admin';
}

function formatDateBR($date) {
    if (empty($date)) return '-';
    return date('d/m/Y H:i', strtotime($date));
}

function formatMoney($value) {
    if (empty($value)) return 'R$ 0,00';
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function logError($message, $context = []) {
    if (DEBUG_MODE) {
        error_log("[VEXION] " . $message . " " . json_encode($context));
    }
}

function logActivity($user_id, $action, $details = '') {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO logs_atividade (user_id, acao, detalhes, ip_address, user_agent, data_criacao) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $user_id,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        logError("Erro ao registrar atividade", ['error' => $e->getMessage()]);
    }
}

// Configurações de segurança
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_only_cookies', 1);

// Configurar timezone
date_default_timezone_set(TIMEZONE);

// Iniciar sessão
session_start();

// Verificar timeout de sessão
if (isLoggedIn() && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_destroy();
        redirect('?page=login&timeout=1');
    }
}
$_SESSION['last_activity'] = time();

// Headers de segurança
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');

// Configurações de erro para produção
if (!DEBUG_MODE) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../../logs/php_errors.log');
}

// Criar diretório de logs se não existir
$logDir = __DIR__ . '/../../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Função para verificar se é ambiente de produção
function isProduction() {
    return !DEBUG_MODE && (
        strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') === false &&
        strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') === false
    );
}

// Configurações específicas para produção
if (isProduction()) {
    // Configurar cache de sessão
    ini_set('session.cache_limiter', 'nocache');
    
    // Configurar garbage collection
    ini_set('session.gc_probability', 1);
    ini_set('session.gc_divisor', 100);
    ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);
}

// Verificar se todas as tabelas necessárias existem
function checkDatabaseTables() {
    try {
        $db = Database::getInstance()->getConnection();
        $tables = ['usuarios', 'lojas', 'vendedores', 'atendimentos', 'api_config'];
        
        foreach ($tables as $table) {
            $stmt = $db->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            if (!$stmt->fetch()) {
                logError("Tabela não encontrada: $table");
                if (DEBUG_MODE) {
                    die("Erro: Tabela '$table' não encontrada. Execute o script SQL de instalação.");
                }
                return false;
            }
        }
        return true;
    } catch (Exception $e) {
        logError("Erro ao verificar tabelas", ['error' => $e->getMessage()]);
        return false;
    }
}

// Verificar banco de dados apenas se não for página de login
if (!isset($_GET['page']) || $_GET['page'] !== 'login') {
    if (!checkDatabaseTables()) {
        if (!DEBUG_MODE) {
            die("Sistema em manutenção. Contate o administrador.");
        }
    }
}
?>

