<?php
/**
 * Script de Debug - Verificar dados de vendedores
 */

require_once 'app/config/config.php';

echo "<h2>🔍 DEBUG - Vendedores</h2>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Verificar sessão simulada
    session_start();
    if (!isset($_SESSION['user_loja_id'])) {
        // Simular login do gerente
        $_SESSION['user_loja_id'] = 1;
        $_SESSION['user_nome'] = 'Debug User';
        echo "<p>✅ Sessão simulada: user_loja_id = 1</p>";
    }
    
    echo "<p><strong>ID da Loja na Sessão:</strong> " . $_SESSION['user_loja_id'] . "</p>";
    
    // Verificar lojas
    echo "<h3>📋 Lojas no banco:</h3>";
    $stmt = $db->query("SELECT * FROM lojas");
    $lojas = $stmt->fetchAll();
    foreach ($lojas as $loja) {
        echo "<p>ID: {$loja['id']} - Nome: {$loja['nome']}</p>";
    }
    
    // Verificar vendedores
    echo "<h3>👥 Vendedores no banco:</h3>";
    $stmt = $db->query("SELECT * FROM vendedores ORDER BY id");
    $vendedores = $stmt->fetchAll();
    
    if (empty($vendedores)) {
        echo "<p>❌ <strong>NENHUM VENDEDOR ENCONTRADO!</strong></p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Nome</th><th>ID Loja</th><th>Origem</th><th>Ativo</th></tr>";
        foreach ($vendedores as $v) {
            echo "<tr>";
            echo "<td>{$v['id']}</td>";
            echo "<td>{$v['nome']}</td>";
            echo "<td>{$v['id_loja']}</td>";
            echo "<td>{$v['origem']}</td>";
            echo "<td>" . ($v['ativo'] ? 'Sim' : 'Não') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Testar query específica
    echo "<h3>🔍 Teste da Query Específica:</h3>";
    $stmt = $db->prepare("SELECT * FROM vendedores WHERE id_loja = ? ORDER BY nome");
    $stmt->execute([$_SESSION['user_loja_id']]);
    $vendedoresLoja = $stmt->fetchAll();
    
    echo "<p><strong>Vendedores da loja {$_SESSION['user_loja_id']}:</strong> " . count($vendedoresLoja) . "</p>";
    
    if (!empty($vendedoresLoja)) {
        foreach ($vendedoresLoja as $v) {
            echo "<p>✅ {$v['nome']} (ID: {$v['id']})</p>";
        }
    } else {
        echo "<p>❌ Nenhum vendedor encontrado para a loja {$_SESSION['user_loja_id']}</p>";
    }
    
    // Verificar usuários
    echo "<h3>👤 Usuários no banco:</h3>";
    $stmt = $db->query("SELECT id, nome, email, id_loja FROM usuarios");
    $usuarios = $stmt->fetchAll();
    foreach ($usuarios as $user) {
        echo "<p>ID: {$user['id']} - {$user['nome']} ({$user['email']}) - Loja: {$user['id_loja']}</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>Erro:</strong> " . $e->getMessage() . "</p>";
}
?>

<br><a href="index.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔙 Voltar ao Sistema</a>

