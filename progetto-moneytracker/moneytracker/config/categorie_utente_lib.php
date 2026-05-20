<?php
declare(strict_types=1);

/**
 * Categorie aggiunte dall'utente (tabella categorie_utente).
 * Se la tabella non esiste ancora, le funzioni degradano senza errori fatali.
 */

function mt_table_categorie_utente_exists(PDO $pdo): bool
{
    try {
        $pdo->query('SELECT 1 FROM categorie_utente LIMIT 1');

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * @return array<int, string>
 */
function mt_fetch_extra_categorie(PDO $pdo, int $userId): array
{
    if (!mt_table_categorie_utente_exists($pdo)) {
        return [];
    }
    $st = $pdo->prepare('SELECT nome FROM categorie_utente WHERE user_id = :u ORDER BY nome ASC');
    $st->execute([':u' => $userId]);
    $out = [];
    while ($row = $st->fetch()) {
        $out[] = (string) $row['nome'];
    }

    return $out;
}

/**
 * Default (file) prima, poi categorie extra utente senza duplicati (case-insensitive).
 *
 * @param array<int, string> $defaults
 * @return array<int, string>
 */
function mt_merged_categories(PDO $pdo, int $userId, array $defaults): array
{
    $extras = mt_fetch_extra_categorie($pdo, $userId);
    $seen = [];
    $out = [];

    foreach ($defaults as $d) {
        $d = trim((string) $d);
        if ($d === '') {
            continue;
        }
        $seen[strtolower($d)] = true;
        $out[] = $d;
    }

    foreach ($extras as $e) {
        $e = trim((string) $e);
        if ($e === '') {
            continue;
        }
        $k = strtolower($e);
        if (!isset($seen[$k])) {
            $seen[$k] = true;
            $out[] = $e;
        }
    }

    return $out;
}

/**
 * @param array<int, string> $defaults
 * @return array{ok: bool, msg?: string}
 */
function mt_add_user_category(PDO $pdo, int $userId, string $nome, array $defaults): array
{
    $nome = trim($nome);
    if ($nome === '') {
        return ['ok' => false, 'msg' => 'Inserisci un nome per la categoria.'];
    }

    $lenFn = function_exists('mb_strlen') ? 'mb_strlen' : 'strlen';
    if ($lenFn($nome) > 80) {
        return ['ok' => false, 'msg' => 'Nome troppo lungo (massimo 80 caratteri).'];
    }

    if (!mt_table_categorie_utente_exists($pdo)) {
        return ['ok' => false, 'msg' => 'Aggiorna il database: importa la tabella categorie_utente (vedi migrate_categorie_utente.sql).'];
    }

    $merged = mt_merged_categories($pdo, $userId, $defaults);
    foreach ($merged as $ex) {
        if (strcasecmp($ex, $nome) === 0) {
            return ['ok' => false, 'msg' => 'Questa categoria esiste già.'];
        }
    }

    try {
        $ins = $pdo->prepare('INSERT INTO categorie_utente (user_id, nome) VALUES (:u, :n)');
        $ins->execute([':u' => $userId, ':n' => $nome]);

        return ['ok' => true];
    } catch (\PDOException $e) {
        $msg = $e->getMessage();
        if ($e->getCode() === '23000' || str_contains($msg, 'Duplicate')) {
            return ['ok' => false, 'msg' => 'Questa categoria esiste già.'];
        }

        return ['ok' => false, 'msg' => 'Errore nel salvataggio della categoria.'];
    }
}
