<?php
/**
 * Classe Atendimento - Modelo para gerenciamento de atendimentos
 */

class Atendimento {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Registra um novo atendimento
     */
    public function create($dados) {
        $stmt = $this->db->prepare("
            INSERT INTO atendimentos (
                id_vendedor, id_loja, nome_cliente, cpf_cliente, 
                status_venda, valor_venda, id_pedido_erp, 
                produtos_vendidos_json, produto_procurado, motivo_nao_compra
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $dados['id_vendedor'],
            $dados['id_loja'],
            $dados['nome_cliente'],
            $dados['cpf_cliente'] ?? null,
            $dados['status_venda'],
            $dados['valor_venda'] ?? null,
            $dados['id_pedido_erp'] ?? null,
            $dados['produtos_vendidos_json'] ?? null,
            $dados['produto_procurado'] ?? null,
            $dados['motivo_nao_compra'] ?? null
        ]);
    }
    
    /**
     * Busca atendimentos de uma loja
     */
    public function getByLoja($lojaId, $dataInicio = null, $dataFim = null, $limit = 100) {
        $whereData = "";
        $params = [$lojaId];
        
        if ($dataInicio && $dataFim) {
            $whereData = "AND a.data_atendimento BETWEEN ? AND ?";
            $params[] = $dataInicio . ' 00:00:00';
            $params[] = $dataFim . ' 23:59:59';
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                a.*,
                v.nome as vendedor_nome
            FROM atendimentos a
            JOIN vendedores v ON a.id_vendedor = v.id
            WHERE a.id_loja = ? $whereData
            ORDER BY a.data_atendimento DESC
            LIMIT ?
        ");
        
        $params[] = $limit;
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca atendimentos de um vendedor específico
     */
    public function getByVendedor($vendedorId, $dataInicio = null, $dataFim = null) {
        $whereData = "";
        $params = [$vendedorId];
        
        if ($dataInicio && $dataFim) {
            $whereData = "AND data_atendimento BETWEEN ? AND ?";
            $params[] = $dataInicio . ' 00:00:00';
            $params[] = $dataFim . ' 23:59:59';
        }
        
        $stmt = $this->db->prepare("
            SELECT * FROM atendimentos 
            WHERE id_vendedor = ? $whereData
            ORDER BY data_atendimento DESC
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca estatísticas de atendimentos
     */
    public function getEstatisticas($lojaId, $dataInicio = null, $dataFim = null) {
        $whereData = "";
        $params = [$lojaId];
        
        if ($dataInicio && $dataFim) {
            $whereData = "AND data_atendimento BETWEEN ? AND ?";
            $params[] = $dataInicio . ' 00:00:00';
            $params[] = $dataFim . ' 23:59:59';
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_atendimentos,
                SUM(CASE WHEN status_venda = 'comprou' THEN 1 ELSE 0 END) as total_vendas,
                SUM(CASE WHEN status_venda = 'comprou' THEN valor_venda ELSE 0 END) as faturamento_total,
                ROUND(AVG(CASE WHEN status_venda = 'comprou' THEN valor_venda END), 2) as ticket_medio,
                ROUND(
                    (SUM(CASE WHEN status_venda = 'comprou' THEN 1 ELSE 0 END) * 100.0 / 
                     NULLIF(COUNT(*), 0)), 2
                ) as taxa_conversao
            FROM atendimentos 
            WHERE id_loja = ? $whereData
        ");
        
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    /**
     * Busca motivos de não compra mais frequentes
     */
    public function getMotivosSemCompra($lojaId, $dataInicio = null, $dataFim = null) {
        $whereData = "";
        $params = [$lojaId];
        
        if ($dataInicio && $dataFim) {
            $whereData = "AND data_atendimento BETWEEN ? AND ?";
            $params[] = $dataInicio . ' 00:00:00';
            $params[] = $dataFim . ' 23:59:59';
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                motivo_nao_compra,
                COUNT(*) as quantidade
            FROM atendimentos 
            WHERE id_loja = ? AND status_venda = 'nao_comprou' 
                  AND motivo_nao_compra IS NOT NULL AND motivo_nao_compra != '' 
                  $whereData
            GROUP BY motivo_nao_compra
            ORDER BY quantidade DESC
            LIMIT 10
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca produtos mais procurados (mas não comprados)
     */
    public function getProdutosProcurados($lojaId, $dataInicio = null, $dataFim = null) {
        $whereData = "";
        $params = [$lojaId];
        
        if ($dataInicio && $dataFim) {
            $whereData = "AND data_atendimento BETWEEN ? AND ?";
            $params[] = $dataInicio . ' 00:00:00';
            $params[] = $dataFim . ' 23:59:59';
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                produto_procurado,
                COUNT(*) as quantidade
            FROM atendimentos 
            WHERE id_loja = ? AND status_venda = 'nao_comprou' 
                  AND produto_procurado IS NOT NULL AND produto_procurado != '' 
                  $whereData
            GROUP BY produto_procurado
            ORDER BY quantidade DESC
            LIMIT 10
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca atendimentos por período (para gráficos)
     */
    public function getAtendimentosPorPeriodo($lojaId, $dataInicio, $dataFim, $agrupamento = 'day') {
        $formatoData = $agrupamento === 'month' ? '%Y-%m' : '%Y-%m-%d';
        
        $stmt = $this->db->prepare("
            SELECT 
                DATE_FORMAT(data_atendimento, '$formatoData') as periodo,
                COUNT(*) as total_atendimentos,
                SUM(CASE WHEN status_venda = 'comprou' THEN 1 ELSE 0 END) as vendas,
                SUM(CASE WHEN status_venda = 'comprou' THEN valor_venda ELSE 0 END) as faturamento
            FROM atendimentos 
            WHERE id_loja = ? AND data_atendimento BETWEEN ? AND ?
            GROUP BY periodo
            ORDER BY periodo
        ");
        
        $stmt->execute([$lojaId, $dataInicio . ' 00:00:00', $dataFim . ' 23:59:59']);
        return $stmt->fetchAll();
    }
    
    /**
     * Busca último atendimento de um vendedor
     */
    public function getUltimoAtendimento($vendedorId) {
        $stmt = $this->db->prepare("
            SELECT * FROM atendimentos 
            WHERE id_vendedor = ? 
            ORDER BY data_atendimento DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$vendedorId]);
        return $stmt->fetch();
    }
}
?>

