<?php
/**
 * ============================================================
 * CONFIGURAÇÃO DE CONEXÃO À BASE DE DADOS
 * ISPCAALA - Mural de Avisos Digital
 * ============================================================
 *
 * REQUISITO DA PROVA: Conexão segura com PDO (PHP Data Objects)
 * Em vez de mysqli, usamos PDO porque permite Prepared Statements
 * de forma mais limpa, troca de driver fácil, e tratamento de
 * erros via exceções (mais seguro e profissional).
 * ============================================================
 */

// --- Dados de acesso à base de dados ---
// Ajusta estes valores conforme o teu servidor (XAMPP, WAMP, hospedagem, etc.)
$host   = 'localhost';
$dbname = 'ispcaala_mural';
$user   = 'root';
$senha  = ''; // no XAMPP por defeito a senha do root é vazia

// DSN = Data Source Name, diz ao PDO como e onde ligar
$dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

// Opções do PDO:
// - ERRMODE_EXCEPTION: se algo falhar, lança uma exceção (mais seguro que ficar em silêncio)
// - FETCH_ASSOC: os resultados vêm como array associativo (ex: $linha['titulo'])
// - EMULATE_PREPARES => false: usa Prepared Statements REAIS do MySQL (mais seguro contra SQL Injection)
$opcoes = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // REQUISITO DA PROVA: Conexão segura via PDO
    $pdo = new PDO($dsn, $user, $senha, $opcoes);
} catch (PDOException $e) {
    // Nunca mostrar o erro completo da BD ao utilizador final (risco de segurança)
    // Em produção, isto deveria ir para um ficheiro de log
    die('Erro de conexão com a base de dados. Por favor, contacte o administrador do sistema.');
}
