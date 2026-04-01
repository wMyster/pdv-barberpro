# BarberPro 💈

Sistema MVP de gestão de barbearia em PHP + MySQL, rodando sobre XAMPP.

## Stack

- **Backend:** PHP 8 com PDO
- **Banco:** MySQL / MariaDB (`barber_pro`)
- **Frontend:** HTML + CSS (Dark Mode) + JavaScript vanilla
- **Servidor:** XAMPP (Apache)

## Funcionalidades

- ✅ Dashboard com agenda do dia e KPIs (total, confirmados, pendentes, receita)
- ✅ CRUD completo de Agendamentos com listas dinâmicas do banco
- ✅ Confirmação e cancelamento de agendamentos (com PRG pattern)
- ✅ CRUD de Clientes, Barbeiros e Serviços
- ✅ Listagem com JOIN triplo (cliente + barbeiro + serviço)
- ✅ Filtros por data e status
- ✅ CPF mascarado na exibição (LGPD)
- ✅ Proteção CSRF em todos os formulários POST
- ✅ Prepared statements PDO em 100% das queries

## Instalação

### 1. Clone o repositório

```bash
git clone https://github.com/wMyster/pdv-barberpro.git
```

Coloque o conteúdo dentro de `htdocs/barberpro/` no XAMPP.

### 2. Crie o banco de dados

Acesse o **phpMyAdmin** → **Importar** → selecione o arquivo:

```
sql/barberpro.sql
```

### 3. Configure a conexão

Edite `db.php` com suas credenciais:

```php
define('DB_USER', 'root');
define('DB_PASS', '');  // sua senha do MySQL
```

### 4. Acesse

```
http://localhost/barberpro/
```

## Estrutura de Arquivos

```
barberpro/
├── db.php                  # Conexão PDO (singleton)
├── index.php               # Dashboard
├── sql/barberpro.sql       # Schema + dados de exemplo
├── assets/
│   ├── css/style.css       # Design system dark mode
│   └── js/main.js          # Máscaras e interações
├── includes/
│   ├── header.php          # Layout + sidebar
│   └── footer.php
├── agendamentos/           # CRUD + ações (confirmar/cancelar)
├── clientes/               # CRUD de clientes
├── barbeiros/              # CRUD de barbeiros
└── servicos/               # CRUD de serviços
```

## Segurança & LGPD

| Medida | Implementação |
|---|---|
| SQL Injection | PDO prepared statements |
| XSS | `htmlspecialchars()` em todo output |
| CSRF | Token `bin2hex(random_bytes(32))` validado com `hash_equals()` |
| CPF (LGPD) | Armazenado como 11 dígitos, exibido mascarado |
| FK Integrity | `ON DELETE RESTRICT` protege integridade referencial |

## Licença

MIT
