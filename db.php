<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'barber_pro');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        // Conecta primeiro ao MySQL sem banco selecionado
        $dsnWithoutDb = sprintf(
            'mysql:host=%s;charset=%s',
            DB_HOST, DB_CHARSET
        );

        try {
            $tempPdo = new PDO($dsnWithoutDb, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Cria o banco de dados caso não exista
            $tempPdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                DB_NAME
            ));

            // Conecta ao banco de dados específico
            $dsnWithDb = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            
            // Auto-migrate tables
            checkAndMigrateDb($pdo);
            
        } catch (PDOException $e) {
            error_log('[BarberPro] Falha na conexao DB: ' . $e->getMessage());
            http_response_code(503);
            echo "<h2>Erro 503 - Servico Indisponivel</h2><p>Falha ao conectar no banco de dados. Tente novamente mais tarde. Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
            exit;
        }
    }

    return $pdo;
}

/**
 * Cria tabelas usuario e configuracao se nao existirem e insere dados iniciais.
 */
function checkAndMigrateDb(PDO $db): void
{
    try {
        // Verifica se a tabela 'cliente' existe. Se não, o banco está vazio e precisa do schema inicial.
        $stmtCli = $db->query("SHOW TABLES LIKE 'cliente'");
        if (!$stmtCli->fetch()) {
            $sqlPath = __DIR__ . '/sql/barberpro.sql';
            if (file_exists($sqlPath)) {
                $sqlContent = file_get_contents($sqlPath);
                $db->exec($sqlContent);
            }
        }

        // Garante a tabela usuario
        $stmt = $db->query("SHOW TABLES LIKE 'usuario'");
        if (!$stmt->fetch()) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS usuario (
                    id_usuario   INT          NOT NULL AUTO_INCREMENT,
                    nome         VARCHAR(100) NOT NULL,
                    email        VARCHAR(150) NOT NULL,
                    senha        VARCHAR(255) NOT NULL COMMENT 'Senha criptografada com password_hash',
                    nivel        ENUM('Admin','Barbeiro') NOT NULL DEFAULT 'Barbeiro',
                    id_barbeiro  INT          NULL,
                    criado_em    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id_usuario),
                    UNIQUE KEY uq_email (email),
                    CONSTRAINT fk_usr_barbeiro FOREIGN KEY (id_barbeiro) REFERENCES barbeiro(id_barbeiro) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            
            $senhaHash = password_hash('admin123', PASSWORD_DEFAULT);
            $ins = $db->prepare("INSERT INTO usuario (nome, email, senha, nivel) VALUES ('Administrador', 'admin@barberpro.com.br', :senha, 'Admin')");
            $ins->execute([':senha' => $senhaHash]);
        }

        // Garante a tabela configuracao
        $stmt2 = $db->query("SHOW TABLES LIKE 'configuracao'");
        if (!$stmt2->fetch()) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS configuracao (
                    chave        VARCHAR(50)  NOT NULL,
                    valor        TEXT         NOT NULL,
                    PRIMARY KEY (chave)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            $db->exec("
                INSERT INTO configuracao (chave, valor) VALUES
                ('nome_barbearia', 'BarberPro'),
                ('telefone', '(11) 99999-9999'),
                ('endereco', 'Rua das Barbearias, 123'),
                ('inicio_expediente', '08:00'),
                ('fim_expediente', '20:00');
            ");
        }
    } catch (PDOException $e) {
        error_log('[BarberPro] Erro na migracao automatica: ' . $e->getMessage());
    }
}

