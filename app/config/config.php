<?php
/**
 * Configuração Final - Sistema de Fila Vexion
 * Dados do banco já configurados
 */

// Configurações do banco de dados - HOSTINGER
define('DB_HOST', 'localhost');
define('DB_NAME', 'u895305183_FILA');
define('DB_USER', 'u895305183_appfila');
define('DB_PASS', 'Appfila123');
define('DB_CHARSET', 'utf8mb4');

// Configurações do site
define('SITE_URL', 'https://www.vexion.com.br/appfila');
define('SITE_NAME', 'Sistema de Fila Vexion');
define('TIMEZONE', 'America/Sao_Paulo');
define('SESSION_TIMEOUT', 3600);
define('HASH_SALT', 'vexion_fila_salt_2025');
define('DEBUG_MODE', false);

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
}
?>

