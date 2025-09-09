<?php
/**
 * Classe Vendedor - Modelo para gerenciamento de vendedores e fila
 */

class Vendedor {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Busca todos os vendedores de uma loja
     */
    public function getByLoja($lojaId) {
        try {
            $stmt = $this->db->prepare("
                SELECT v.*, 
                       CASE WHEN v.ultimo_atendimento IS NULL THEN 'Nunca' 
                            ELSE DATE_FORMAT(v.ultimo_atendimento, '%d/%m/%Y %H:%i') 
                       END as ultimo_atendimento_formatado
                FROM vendedores v 
                WHERE v.id_loja = ? 
                ORDER BY v.nome ASC
            ");
            $stmt->execute([$lojaId]);
            $result = $stmt->fetchAll();
            
            // Debug: log para verificar
            error_log("Vendedor::getByLoja - Loja ID: $lojaId, Encontrados: " . count($result));
            
            return $result;
        } catch (Exception $e) {
            error_log("Erro em Vendedor::getByLoja: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Busca a fila de atendimento ordenada
     */
    public function getFilaAtendimento($lojaId) {
        $stmt = $this->db->prepare("
            SELECT v.*, 
                   CASE 
                       WHEN v.ultimo_atendimento IS NULL THEN 0
                       ELSE UNIX_TIMESTAMP(v.ultimo_atendimento)
                   END as timestamp_ordenacao
            FROM vendedores v
            WHERE v.id_loja = ? AND v.ativo = 1
            ORDER BY timestamp_ordenacao ASC, v.id ASC
        ");
        $stmt->execute([$lojaId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca o próximo vendedor da fila
     */
    public function getProximoDaFila($lojaId) {
        $fila = $this->getFilaAtendimento($lojaId);
        return !empty($fila) ? $fila[0] : null;
    }
    
    /**
     * Inicia um atendimento (atualiza último atendimento)
     */
    public function iniciarAtendimento($vendedorId) {
        $stmt = $this->db->prepare("
            UPDATE vendedores 
            SET ultimo_atendimento = NOW() 
            WHERE id = ?
        ");
        return $stmt->execute([$vendedorId]);
    }
    
    /**
     * Cria um novo vendedor (cadastro manual)
     */
    public function create($dados) {
        $stmt = $this->db->prepare("
            INSERT INTO vendedores (origem, id_loja, nome, cpf, ativo) 
            VALUES ('manual', ?, ?, ?, 1)
        ");
        
        return $stmt->execute([
            $dados['id_loja'],
            $dados['nome'],
            $dados['cpf'] ?? null
        ]);
    }
    
    /**
     * Atualiza um vendedor
     */
    public function update($id, $dados) {
        $stmt = $this->db->prepare("
            UPDATE vendedores 
            SET nome = ?, cpf = ?, data_atualizacao = NOW()
            WHERE id = ? AND origem = 'manual'
        ");
        
        return $stmt->execute([
            $dados['nome'],
            $dados['cpf'] ?? null,
            $id
        ]);
    }
    
    /**
     * Atualiza status de um vendedor na fila
     */
    public function updateStatus($id, $ativo) {
        $stmt = $this->db->prepare("
            UPDATE vendedores 
            SET ativo = ?, data_atualizacao = NOW()
            WHERE id = ?
        ");
        
        return $stmt->execute([$ativo, $id]);
    }
    
    /**
     * Remove um vendedor (apenas os manuais)
     */
    public function delete($id) {
        $stmt = $this->db->prepare("
            DELETE FROM vendedores 
            WHERE id = ? AND origem = 'manual'
        ");
        
        return $stmt->execute([$id]);
    }
    
    /**
     * Busca vendedor por ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM vendedores WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Pula a vez de um vendedor (move para segunda posição)
     */
    public function pularVez($vendedorId) {
        // Buscar o vendedor e sua loja
        $vendedor = $this->findById($vendedorId);
        if (!$vendedor) {
            return false;
        }
        
        // Buscar o segundo da fila
        $fila = $this->getFilaAtendimento($vendedor['id_loja']);
        if (count($fila) < 2) {
            return false; // Não há como pular se não tem pelo menos 2 vendedores
        }
        
        $segundo = $fila[1];
        
        // Trocar os timestamps para inverter a ordem
        $stmt = $this->db->prepare("
            UPDATE vendedores 
            SET ultimo_atendimento = ? 
            WHERE id = ?
        ");
        
        // Dar um timestamp ligeiramente anterior ao segundo para o primeiro
        $novoTimestamp = date('Y-m-d H:i:s', strtotime($segundo['ultimo_atendimento'] ?? 'now') - 1);
        
        return $stmt->execute([$novoTimestamp, $vendedorId]);
    }
    
    /**
     * Busca estatísticas de vendedores
     */
    public function getEstatisticas($lojaId, $dataInicio = null, $dataFim = null) {
        $whereData = "";
        $params = [$lojaId];
        
        if ($dataInicio && $dataFim) {
            $whereData = "AND a.data_atendimento BETWEEN ? AND ?";
            $params[] = $dataInicio . ' 00:00:00';
            $params[] = $dataFim . ' 23:59:59';
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                v.id,
                v.nome,
                COUNT(a.id) as total_atendimentos,
                SUM(CASE WHEN a.status_venda = 'comprou' THEN 1 ELSE 0 END) as vendas_realizadas,
                SUM(CASE WHEN a.status_venda = 'comprou' THEN a.valor_venda ELSE 0 END) as faturamento,
                ROUND(
                    (SUM(CASE WHEN a.status_venda = 'comprou' THEN 1 ELSE 0 END) * 100.0 / 
                     NULLIF(COUNT(a.id), 0)), 2
                ) as taxa_conversao
            FROM vendedores v
            LEFT JOIN atendimentos a ON v.id = a.id_vendedor $whereData
            WHERE v.id_loja = ?
            GROUP BY v.id, v.nome
            ORDER BY faturamento DESC
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
?>

