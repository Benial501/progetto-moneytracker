<?php
/**
 * Esegui UNA VOLTA nel browser per creare la tabella categorie_utente.
 * Es.: http://localhost/progetto-moneytracker/moneytracker/migrate_categorie_utente.php
 * Poi elimina questo file dal server.
 */
declare(strict_types=1);

require __DIR__ . '/config/db.php';

header('Content-Type: text/html; charset=UTF-8');

$sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS categorie_utente (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    nome VARCHAR(80) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cat_user_nome (user_id, nome),
    CONSTRAINT fk_cat_utente FOREIGN KEY (user_id) REFERENCES utenti(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;

try {
    $pdo->exec($sql);
    $check = $pdo->query("SHOW TABLES LIKE 'categorie_utente'");
    $ok = $check && $check->rowCount() > 0;
} catch (PDOException $e) {
    $ok = false;
    $err = $e->getMessage();
}

echo '<!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><title>Migration categorie</title></head><body>';
if ($ok) {
    echo '<p><strong>OK:</strong> tabella <code>categorie_utente</code> presente nel database <code>moneytracker</code>.</p>';
    echo '<p>Puoi aggiungere categorie da <strong>Aggiungi spesa</strong> o <strong>Gestione spese</strong>.</p>';
    echo '<p><strong>Elimina ora</strong> il file <code>migrate_categorie_utente.php</code> dalla cartella del progetto.</p>';
} else {
    echo '<p><strong>Errore:</strong> ' . htmlspecialchars($err ?? 'migration fallita', ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Verifica che MySQL sia avviato in XAMPP e che il database <code>moneytracker</code> esista (importa <code>database.sql</code> se serve).</p>';
}
echo '</body></html>';
