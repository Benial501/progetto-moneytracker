<?php
/**
 * Connessione PDO al database MySQL (MoneyTracker).
 * Modifica host, nome DB, utente e password secondo il tuo ambiente locale/server.
 */
declare(strict_types=1);

$dbHost = 'localhost';
$dbName = 'moneytracker';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    $dbHost,
    $dbName,
    $dbCharset
);

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$pdo = new PDO($dsn, $dbUser, $dbPass, $options);
