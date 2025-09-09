<?php
/**
 * Classe User - Modelo para gerenciamento de usuários
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Autentica um usuário
     */
    public function authenticate($email, $senha) {
        $stmt = $this->db->prepare("
            SELECT u.*, l.nome as loja_nome 
            FROM usuarios u 
            LEFT JOIN lojas l ON u.id_loja = l.id 
            WHERE u.email = ? AND u.ativo = 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && $this->verifyPassword($senha, $user['senha'])) {
            // Remover senha do array antes de retornar
            unset($user['senha']);
            return $user;
        }
        
        return false;
    }
    
    /**
     * Verifica senha (compatível com MD5 legado e password_hash)
     */
    private function verifyPassword($senha, $hash) {
        // Verificar se é hash MD5 (32 caracteres)
        if (strlen($hash) === 32) {
            return md5($senha) === $hash;
        }
        
        // Verificar com password_verify para hashes modernos
        return password_verify($senha, $hash);
    }
    
    /**
     * Cria um novo usuário
     */
    public function create($dados) {
        $stmt = $this->db->prepare("
            INSERT INTO usuarios (nome, email, senha, perfil, id_loja, ativo) 
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        
        $senhaHash = password_hash($dados['senha'], PASSWORD_DEFAULT);
        
        return $stmt->execute([
            $dados['nome'],
            $dados['email'],
            $senhaHash,
            $dados['perfil'],
            $dados['id_loja'] ?? null
        ]);
    }
    
    /**
     * Busca usuário por ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT u.*, l.nome as loja_nome 
            FROM usuarios u 
            LEFT JOIN lojas l ON u.id_loja = l.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if ($user) {
            unset($user['senha']);
        }
        
        return $user;
    }
    
    /**
     * Lista todos os usuários
     */
    public function getAll() {
        $stmt = $this->db->query("
            SELECT u.id, u.nome, u.email, u.perfil, u.ativo, 
                   l.nome as loja_nome, u.data_criacao
            FROM usuarios u 
            LEFT JOIN lojas l ON u.id_loja = l.id 
            ORDER BY u.nome
        ");
        
        return $stmt->fetchAll();
    }
    
    /**
     * Atualiza um usuário
     */
    public function update($id, $dados) {
        $sql = "UPDATE usuarios SET nome = ?, email = ?, perfil = ?, id_loja = ?";
        $params = [$dados['nome'], $dados['email'], $dados['perfil'], $dados['id_loja'] ?? null];
        
        // Se uma nova senha foi fornecida
        if (!empty($dados['senha'])) {
            $sql .= ", senha = ?";
            $params[] = password_hash($dados['senha'], PASSWORD_DEFAULT);
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Ativa/desativa um usuário
     */
    public function toggleStatus($id) {
        $stmt = $this->db->prepare("UPDATE usuarios SET ativo = NOT ativo WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Verifica se email já existe
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM usuarios WHERE email = ?";
        $params = [$email];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchColumn() > 0;
    }
}
?>

