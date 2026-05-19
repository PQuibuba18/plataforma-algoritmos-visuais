# Plataforma de Algoritmos Visuais

Aplicação web completa para criar, visualizar e executar algoritmos por meio de blocos conectáveis (estilo fluxograma).

## Tecnologias

- **Frontend:** HTML5, CSS3, JavaScript puro (sem frameworks)
- **Backend:** PHP 8+ procedural/OOP (sem frameworks)
- **Banco de dados:** MySQL / MariaDB
- **Ambiente recomendado:** XAMPP, WAMP, Laragon ou similar

---

## Instalação

### 1. Copiar para o servidor local

Copie toda a pasta `/project` para o diretório raiz do seu servidor web:

- **XAMPP (Windows):** `C:\xampp\htdocs\project`
- **XAMPP (Linux/Mac):** `/opt/lampp/htdocs/project`
- **Laragon:** `C:\laragon\www\project`

### 2. Criar o banco de dados

1. Abra o **phpMyAdmin** (geralmente em `http://localhost/phpmyadmin`)
2. Crie um banco chamado `visual_algorithms`
3. Importe o arquivo `database.sql` contido na raiz do projeto

Ou execute via terminal MySQL:
```sql
mysql -u root -p < database.sql
```

### 3. Configurar o banco de dados

Edite o arquivo `config/database.php` e ajuste as credenciais:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'visual_algorithms');
define('DB_USER', 'root');
define('DB_PASS', '');   // sua senha MySQL
```

### 4. Verificar a URL base

No arquivo `config/app.php`, confirme a constante `APP_URL`:

```php
define('APP_URL', 'http://localhost/project');
```

Ajuste se necessário (ex: porta diferente, subpasta diferente).

### 5. Acessar a aplicação

Abra o navegador em: `http://localhost/project/index.php`

---

## Estrutura de Pastas

```
/project
├── config/
│   ├── app.php           # Configurações gerais, helpers, CSRF
│   └── database.php      # Conexão PDO com MySQL
├── controllers/
│   ├── AuthController.php
│   ├── DashboardController.php
│   └── AlgorithmController.php  # Inclui API AJAX
├── models/
│   ├── UserModel.php
│   └── AlgorithmModel.php
├── views/
│   ├── auth/
│   │   ├── login.php
│   │   └── register.php
│   ├── dashboard/
│   │   ├── index.php
│   │   └── create.php
│   └── editor/
│       └── index.php
├── assets/
│   ├── css/
│   │   ├── main.css      # Tema escuro geral
│   │   └── editor.css    # Estilos do editor canvas
│   └── js/
│       └── editor.js     # Motor do editor visual
├── middlewares/
│   └── auth.php          # Middleware de sessão
├── services/
│   └── Interpreter.php   # Motor de execução + exportação
├── database.sql           # Script SQL
├── .htaccess
└── index.php             # Roteador principal
```

---

## Funcionalidades

### Autenticação
- Cadastro com validação, email único, senha bcrypt
- Login com `password_verify`
- Proteção CSRF em todos os formulários
- Controle de sessão, proteção de rotas

### Dashboard
- Listagem paginada dos seus algoritmos
- Busca por nome
- Criar, abrir editor, excluir algoritmos

### Editor Visual
- **8 tipos de blocos:** Início, Fim, Variável, Operação, Condição, Loop, Saída, Entrada
- **Drag & Drop** para adicionar blocos
- **Arrastar blocos** livremente no canvas
- **Conexões visuais** com linhas Bezier e setas SVG
- **Condições e Loops** com caminhos TRUE/FALSE
- **Painel de propriedades** para editar cada bloco
- **Zoom** com scroll do mouse (30% a 200%)

### Execução
- Interpretador PHP completo com suporte a variáveis, operações, condições e loops
- Execução **passo a passo** com animação visual
- Velocidade configurável (100ms a 2000ms por passo)
- Log detalhado de cada passo
- Tabela de variáveis em tempo real
- Limite de segurança: 1000 iterações

### Exportação
- **JSON** (formato nativo)
- **Pseudocódigo** (português)
- **PHP** equivalente
- **JavaScript** equivalente

### Versões
- Cada salvamento cria uma nova versão
- Histórico visível na barra lateral
- Restaurar versões anteriores com um clique

---

## Segurança

- Prepared Statements em todas as queries (PDO)
- `htmlspecialchars()` em todas as saídas (XSS)
- Tokens CSRF em formulários e requisições AJAX
- `password_hash()` / `password_verify()` para senhas
- Sessão com `session_regenerate_id()` no login
- Verificação de ownership em todas as operações

---

## Requisitos

- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Extensões PHP: `pdo`, `pdo_mysql`
- Servidor web com mod_rewrite (Apache)
