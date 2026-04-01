<?php
/**
 * db.php — Conexão PDO com o banco barber_pro.
 *
 * SEGURANÇA:
 *  - ATTR_EMULATE_PREPARES desligado: queries reais no servidor, nunca interpoladas.
 *  - ATTR_ERRMODE => EXCEPTION: lança PDOException capturável, sem vazar mensagens brutas.
 *  - Charset utf8mb4: suporte completo a Unicode e emojis.
 *  - Credenciais isoladas neste arquivo: não as exponha em logs ou commits.
 */

declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_NAME', 'barber_pro');
define('DB_USER', 'root');      // Ajuste para produção
define('DB_PASS', '');          // Ajuste para produção
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null; // Singleton: reutiliza a mesma conexão na requisição.

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Prepared statements reais
            ]);
        } catch (PDOException $e) {
            // Loga o erro internamente SEM expor detalhes de conexão ao usuário.
            error_log('[BarberPro] Falha na conexão DB: ' . $e->getMessage());
            http_response_code(503);
            die('Serviço temporariamente indisponível. Tente novamente em instantes.');
        }
    }

    return $pdo;
}
