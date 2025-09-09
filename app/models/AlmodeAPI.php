<?php
/**
 * Classe para Integração com API ALMODE
 * 
 * Esta classe gerencia toda a comunicação com a API da ALMODE,
 * incluindo autenticação, busca de vendedores e consulta de vendas.
 */

class AlmodeAPI {
    private $db;
    private $apiConfig;
    
    public function __construct($cnpj = null) {
        $this->db = Database::getInstance()->getConnection();
        
        if ($cnpj) {
            $this->loadApiConfig($cnpj);
        }
    }
    
    /**
     * Carrega a configuração da API para um CNPJ específico
     */
    private function loadApiConfig($cnpj) {
        $stmt = $this->db->prepare("SELECT * FROM api_config WHERE cnpj = ?");
        $stmt->execute([$cnpj]);
        $this->apiConfig = $stmt->fetch();
        
        if (!$this->apiConfig) {
            throw new Exception("Configuração da API não encontrada para o CNPJ: $cnpj");
        }
    }
    
    /**
     * Autentica na API ALMODE e obtém o token de acesso
     */
    public function authenticate() {
        if (!$this->apiConfig) {
            throw new Exception("Configuração da API não carregada");
        }
        
        $url = rtrim($this->apiConfig['api_url_base'], '/') . '/auth';
        
        $data = [
            'login' => $this->apiConfig['api_login'],
            'senha' => $this->apiConfig['api_senha'],
            'subdominio' => $this->extractSubdomain($this->apiConfig['api_url_base'])
        ];
        
        $response = $this->makeRequest($url, 'POST', $data);
        
        if (isset($response['token'])) {
            // Salvar o token no banco de dados
            $stmt = $this->db->prepare("
                UPDATE api_config 
                SET api_access_token = ?, 
                    api_token_expira_em = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                WHERE id = ?
            ");
            $stmt->execute([$response['token'], $this->apiConfig['id']]);
            
            $this->apiConfig['api_access_token'] = $response['token'];
            
            return $response;
        } else {
            throw new Exception("Falha na autenticação: " . json_encode($response));
        }
    }
    
    /**
     * Extrai o subdomínio da URL base
     */
    private function extractSubdomain($url) {
        $parsed = parse_url($url);
        $host = $parsed['host'];
        
        // Se for algo como franquias.amctextil.com.br, pega "franquias"
        $parts = explode('.', $host);
        return $parts[0];
    }
    
    /**
     * Verifica se o token ainda é válido
     */
    private function isTokenValid() {
        if (!$this->apiConfig['api_access_token']) {
            return false;
        }
        
        if ($this->apiConfig['api_token_expira_em'] && 
            strtotime($this->apiConfig['api_token_expira_em']) <= time()) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Obtém um token válido (autentica se necessário)
     */
    private function getValidToken() {
        if (!$this->isTokenValid()) {
            $this->authenticate();
        }
        
        return $this->apiConfig['api_access_token'];
    }
    
    /**
     * Busca vendedores de uma loja específica
     */
    public function getVendedores($lojaId) {
        $token = $this->getValidToken();
        $url = rtrim($this->apiConfig['api_url_base'], '/') . "/public/vendedores/$lojaId";
        
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ];
        
        $response = $this->makeRequest($url, 'GET', null, $headers);
        
        return $response;
    }
    
    /**
     * Busca vendas por CPF do cliente
     */
    public function getVendasPorCPF($cpf, $vendedorId = null) {
        $token = $this->getValidToken();
        $url = rtrim($this->apiConfig['api_url_base'], '/') . '/vendas';
        
        $params = ['cliente_cpf' => $cpf];
        if ($vendedorId) {
            $params['vendedor_id'] = $vendedorId;
        }
        
        $url .= '?' . http_build_query($params);
        
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ];
        
        $response = $this->makeRequest($url, 'GET', null, $headers);
        
        return $response;
    }
    
    /**
     * Faz uma requisição HTTP
     */
    private function makeRequest($url, $method = 'GET', $data = null, $headers = []) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => array_merge([
                'Content-Type: application/json',
                'Accept: application/json'
            ], $headers),
            CURLOPT_SSL_VERIFYPEER => false, // Para testes - remover em produção
        ]);
        
        if ($data && ($method === 'POST' || $method === 'PUT')) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erro cURL: $error");
        }
        
        $decodedResponse = json_decode($response, true);
        
        if ($httpCode >= 400) {
            $errorMsg = isset($decodedResponse['message']) ? 
                       $decodedResponse['message'] : 
                       "Erro HTTP $httpCode";
            throw new Exception("Erro na API: $errorMsg");
        }
        
        return $decodedResponse;
    }
    
    /**
     * Testa a conexão com a API
     */
    public function testarConexao() {
        try {
            $response = $this->authenticate();
            return [
                'sucesso' => true,
                'mensagem' => 'Conexão estabelecida com sucesso!',
                'dados' => $response
            ];
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'mensagem' => $e->getMessage(),
                'dados' => null
            ];
        }
    }
    
    /**
     * Sincroniza vendedores de uma loja com a API
     */
    public function sincronizarVendedores($lojaId, $lojaIdLocal) {
        try {
            $vendedores = $this->getVendedores($lojaId);
            $sincronizados = 0;
            $novos = 0;
            $atualizados = 0;
            
            if (isset($vendedores['data']) && is_array($vendedores['data'])) {
                foreach ($vendedores['data'] as $vendedor) {
                    $resultado = $this->salvarVendedor($vendedor, $lojaIdLocal);
                    
                    if ($resultado === 'novo') {
                        $novos++;
                    } elseif ($resultado === 'atualizado') {
                        $atualizados++;
                    }
                    
                    $sincronizados++;
                }
            }
            
            return [
                'sucesso' => true,
                'mensagem' => "Sincronização concluída: $sincronizados vendedores processados ($novos novos, $atualizados atualizados)",
                'dados' => [
                    'total' => $sincronizados,
                    'novos' => $novos,
                    'atualizados' => $atualizados
                ]
            ];
            
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'mensagem' => 'Erro na sincronização: ' . $e->getMessage(),
                'dados' => null
            ];
        }
    }
    
    /**
     * Salva ou atualiza um vendedor no banco local
     */
    private function salvarVendedor($vendedorAPI, $lojaIdLocal) {
        // Verificar se o vendedor já existe
        $stmt = $this->db->prepare("
            SELECT id FROM vendedores 
            WHERE id_loja = ? AND id_vendedor_almode = ?
        ");
        $stmt->execute([$lojaIdLocal, $vendedorAPI['id']]);
        $vendedorExistente = $stmt->fetch();
        
        if ($vendedorExistente) {
            // Atualizar vendedor existente
            $stmt = $this->db->prepare("
                UPDATE vendedores 
                SET nome = ?, cpf = ?, login_almode = ?, data_atualizacao = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $vendedorAPI['nome'] ?? '',
                $vendedorAPI['cpf'] ?? null,
                $vendedorAPI['login'] ?? null,
                $vendedorExistente['id']
            ]);
            
            return 'atualizado';
        } else {
            // Inserir novo vendedor
            $stmt = $this->db->prepare("
                INSERT INTO vendedores 
                (origem, id_vendedor_almode, id_loja, nome, cpf, login_almode, ativo) 
                VALUES ('api', ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([
                $vendedorAPI['id'],
                $lojaIdLocal,
                $vendedorAPI['nome'] ?? '',
                $vendedorAPI['cpf'] ?? null,
                $vendedorAPI['login'] ?? null
            ]);
            
            return 'novo';
        }
    }
}
?>

