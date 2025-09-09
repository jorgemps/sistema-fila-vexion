# 📋 Instruções de Instalação - Sistema de Fila Vexion
## Hostinger - Guia Passo a Passo

### 🎯 Pré-requisitos
- Conta na Hostinger com plano que suporte PHP e MySQL
- Acesso ao painel de controle (hPanel)
- Domínio configurado (ex: fila.vexion.com.br)

---

## 📁 1. Upload dos Arquivos

### 1.1 Estrutura de Pastas
```
public_html/
├── index.php
├── .htaccess
├── assets/
│   ├── css/
│   └── js/
└── app/
    ├── config/
    ├── models/
    └── views/
```

### 1.2 Upload via File Manager
1. Acesse o **hPanel** da Hostinger
2. Vá em **Arquivos** → **Gerenciador de Arquivos**
3. Navegue até a pasta `public_html`
4. Faça upload de **todos os arquivos** da pasta `public/` para `public_html/`
5. Faça upload da pasta `app/` para `public_html/app/`
6. Faça upload da pasta `assets/` para `public_html/assets/`
7. Faça upload da pasta `sql/` para `public_html/sql/`

---

## 🗄️ 2. Configuração do Banco de Dados

### 2.1 Criar Banco de Dados MySQL
1. No hPanel, vá em **Bancos de Dados** → **MySQL**
2. Clique em **Criar Banco de Dados**
3. Nome sugerido: `vexion_fila`
4. Anote o **nome do banco**, **usuário** e **senha**

### 2.2 Importar Estrutura
1. Vá em **phpMyAdmin**
2. Selecione o banco criado
3. Clique em **Importar**
4. Selecione o arquivo `sql/database.sql`
5. Clique em **Executar**

### 2.3 Configurar Conexão
1. Edite o arquivo `app/config/config.php`
2. Altere as configurações de banco:

```php
// Configurações do banco de dados
define('DB_HOST', 'localhost'); // ou o host fornecido pela Hostinger
define('DB_NAME', 'u123456789_vexion_fila'); // nome do seu banco
define('DB_USER', 'u123456789_user'); // seu usuário
define('DB_PASS', 'SuaSenhaSegura'); // sua senha
define('DB_CHARSET', 'utf8mb4');
```

---

## 🔧 3. Configurações Finais

### 3.1 Configurar URL do Site
No arquivo `app/config/config.php`, altere:
```php
define('SITE_URL', 'https://fila.vexion.com.br');
define('SITE_NAME', 'Sistema de Fila Vexion');
```

### 3.2 Configurar Timezone
```php
define('TIMEZONE', 'America/Sao_Paulo');
```

### 3.3 Configurar Salt de Segurança
```php
define('HASH_SALT', 'seu_salt_unico_aqui_123456');
```

---

## 👤 4. Criar Usuário Administrador

### 4.1 Via phpMyAdmin
1. Acesse **phpMyAdmin**
2. Selecione a tabela `usuarios`
3. Clique em **Inserir**
4. Preencha os dados:
   - **nome**: Administrador
   - **email**: seu@email.com
   - **senha**: (use o hash gerado abaixo)
   - **perfil**: admin
   - **ativo**: 1

### 4.2 Gerar Hash da Senha
Use este código PHP para gerar o hash:
```php
<?php
echo password_hash('sua_senha_aqui', PASSWORD_DEFAULT);
?>
```

---

## 🏪 5. Configurar Primeira Loja

### 5.1 Configuração da API ALMODE
1. Faça login no sistema como administrador
2. Vá em **Administração**
3. Configure as credenciais da API ALMODE:
   - **CNPJ**: 12.345.678/0001-99
   - **Domínio**: https://franquias.amctextil.com.br/api
   - **Usuário**: teste1
   - **Senha**: teste123

### 5.2 Criar Loja
1. No painel administrativo
2. Cadastre uma nova loja
3. Associe à configuração da API criada

### 5.3 Criar Usuário Gerente
1. Cadastre um usuário com perfil "gerente"
2. Associe à loja criada

---

## ✅ 6. Testes Finais

### 6.1 Verificar Funcionalidades
- [ ] Login de usuários
- [ ] Dashboard com estatísticas
- [ ] Fila de atendimento
- [ ] Cadastro de vendedores
- [ ] Sincronização com API ALMODE
- [ ] Registro de atendimentos

### 6.2 Verificar Responsividade
- [ ] Desktop
- [ ] Tablet
- [ ] Mobile

---

## 🔒 7. Configurações de Segurança

### 7.1 Permissões de Arquivos
```bash
# Pastas: 755
chmod 755 app/
chmod 755 assets/
chmod 755 sql/

# Arquivos PHP: 644
chmod 644 *.php
chmod 644 app/**/*.php

# Arquivo de configuração: 600 (mais restritivo)
chmod 600 app/config/config.php
```

### 7.2 SSL/HTTPS
1. No hPanel, vá em **SSL**
2. Ative o **SSL gratuito** para seu domínio
3. Force redirecionamento HTTPS

---

## 🆘 8. Solução de Problemas

### 8.1 Erro "Internal Server Error"
- Verifique o arquivo `.htaccess`
- Verifique permissões dos arquivos
- Consulte os logs de erro no hPanel

### 8.2 Erro de Conexão com Banco
- Verifique as credenciais em `config.php`
- Confirme se o banco foi criado corretamente
- Teste a conexão via phpMyAdmin

### 8.3 Problemas com API ALMODE
- Verifique as credenciais da API
- Teste a conectividade com o servidor da ALMODE
- Consulte os logs do sistema

---

## 📞 9. Suporte

### 9.1 Logs do Sistema
Os logs ficam em: `app/logs/` (se configurado)

### 9.2 Contato
- **Desenvolvedor**: Sistema Vexion
- **Versão**: 1.0
- **Data**: Setembro 2025

---

## 📝 10. Credenciais de Teste

### 10.1 API ALMODE (Teste)
- **Domínio**: https://franquias.amctextil.com.br/api
- **Usuário**: teste1
- **Senha**: teste123
- **ID da Loja**: 34f660f4-39e4-40e8-92bd-8a2f274a1efe

### 10.2 Sistema (Após Instalação)
- **Admin**: admin@vexion.com.br / admin123
- **Gerente**: gerente@vexion.com.br / gerente123

---

**✨ Instalação concluída! O Sistema de Fila Vexion está pronto para uso.**

