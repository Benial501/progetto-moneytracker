<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$username = (string) $_SESSION['username'];
$ruolo = (string) ($_SESSION['ruolo'] ?? 'user');

$flashError = '';
$flashOk = '';

/** Elimina una spesa (solo se appartiene all'utente corrente). */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_expense_id'])) {
    $expenseId = (int) $_POST['delete_expense_id'];
    $stmt = $pdo->prepare('DELETE FROM spese WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $expenseId, ':uid' => $userId]);
    if ($stmt->rowCount() > 0) {
        $flashOk = 'Spesa eliminata.';
    } else {
        $flashError = 'Impossibile eliminare la spesa selezionata.';
    }
}

/** Aggiorna obiettivo di risparmio. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['goal_amount'])) {
    $rawGoal = str_replace(',', '.', (string) $_POST['goal_amount']);
    $goal = (float) $rawGoal;
    if ($goal <= 0) {
        $flashError = 'Inserisci un obiettivo maggiore di zero.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO obiettivi (importo_target, user_id)
             VALUES (:t, :uid)
             ON DUPLICATE KEY UPDATE importo_target = VALUES(importo_target)'
        );
        $stmt->execute([':t' => $goal, ':uid' => $userId]);
        $flashOk = 'Obiettivo di risparmio salvato.';
    }
}

/** Totale speso dall'utente. */
$totalStmt = $pdo->prepare('SELECT COALESCE(SUM(importo), 0) AS tot FROM spese WHERE user_id = :uid');
$totalStmt->execute([':uid' => $userId]);
$totalSpeso = (float) ($totalStmt->fetch()['tot'] ?? 0);

/** Lista spese. */
$listStmt = $pdo->prepare(
    'SELECT id, descrizione, importo, categoria, data
     FROM spese
     WHERE user_id = :uid
     ORDER BY data DESC, id DESC'
);
$listStmt->execute([':uid' => $userId]);
$spese = $listStmt->fetchAll();

/** Obiettivo utente. */
$goalStmt = $pdo->prepare('SELECT importo_target FROM obiettivi WHERE user_id = :uid LIMIT 1');
$goalStmt->execute([':uid' => $userId]);
$goalRow = $goalStmt->fetch();
$target = $goalRow ? (float) $goalRow['importo_target'] : 0.0;

$differenza = max(0, $target - $totalSpeso);
$percentuale = 0.0;
if ($target > 0) {
    $percentuale = min(100.0, ($totalSpeso / $target) * 100.0);
}

$h = static function (?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – MoneyTracker</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="theme-light">
    <header class="navbar">
        <div class="navbar-brand">MoneyTracker</div>
        <nav class="navbar-links">
            <a class="active" href="dashboard.php">Dashboard</a>
            <a href="add_expense.php">Aggiungi Spesa</a>
            <?php if ($ruolo === 'admin'): ?>
                <a href="../admin/admin.php">Admin</a>
            <?php endif; ?>
            <a href="../auth/logout.php" class="logout-link">Logout</a>
            <button type="button" id="theme-toggle" class="btn btn-ghost" aria-label="Cambia tema">
                Tema
            </button>
        </nav>
    </header>

    <main class="page">
        <section class="page-head">
            <h1>Ciao, <?php echo $h($username); ?></h1>
            <p class="muted">Panoramica delle tue spese e del tracker risparmio.</p>
        </section>

        <?php if ($flashError !== ''): ?>
            <p class="alert alert-error"><?php echo $h($flashError); ?></p>
        <?php endif; ?>
        <?php if ($flashOk !== ''): ?>
            <p class="alert alert-success"><?php echo $h($flashOk); ?></p>
        <?php endif; ?>

        <section class="grid-2">
            <article class="card">
                <h2>Tracker risparmio</h2>
                <dl class="stats">
                    <div>
                        <dt>Totale speso</dt>
                        <dd><?php echo number_format($totalSpeso, 2, ',', '.'); ?> €</dd>
                    </div>
                    <div>
                        <dt>Obiettivo</dt>
                        <dd><?php echo $target > 0 ? number_format($target, 2, ',', '.') . ' €' : '—'; ?></dd>
                    </div>
                    <div>
                        <dt>Differenza rimanente</dt>
                        <dd><?php echo $target > 0 ? number_format($differenza, 2, ',', '.') . ' €' : '—'; ?></dd>
                    </div>
                    <div>
                        <dt>Percentuale completamento</dt>
                        <dd><?php echo $target > 0 ? number_format($percentuale, 1, ',', '.') . ' %' : '—'; ?></dd>
                    </div>
                </dl>

                <?php if ($target > 0): ?>
                    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                         aria-valuenow="<?php echo (int) round($percentuale); ?>">
                        <?php $w = min(100, $percentuale); ?>
                        <div class="progress-bar" style="width: <?php echo htmlspecialchars((string) $w, ENT_QUOTES, 'UTF-8'); ?>%;"></div>
                    </div>
                    <p class="muted small">
                        La barra mostra quanta parte dell’obiettivo è stata consumata dalle spese registrate.
                    </p>
                <?php endif; ?>

                <form method="post" action="dashboard.php" class="inline-form stack-form">
                    <label for="goal_amount">Imposta / aggiorna obiettivo di risparmio (€)</label>
                    <div class="inline-row">
                        <input type="number" step="0.01" min="0.01" name="goal_amount" id="goal_amount"
                               value="<?php echo $target > 0 ? $h(number_format($target, 2, '.', '')) : ''; ?>"
                               placeholder="Es. 1000.00" required>
                        <button type="submit" class="btn btn-primary">Salva obiettivo</button>
                    </div>
                </form>
            </article>

            <article class="card">
                <h2>Riepilogo rapido</h2>
                <p class="lead">
                    Spese registrate: <strong><?php echo count($spese); ?></strong>
                </p>
                <p class="muted small">
                    Usa la sezione sotto per visualizzare il dettaglio e gestire le singole voci.
                </p>
            </article>
        </section>

        <section class="card">
            <div class="section-title">
                <h2>Le tue spese</h2>
                <div class="pill">Totale: <?php echo number_format($totalSpeso, 2, ',', '.'); ?> €</div>
            </div>

            <?php if (count($spese) === 0): ?>
                <p class="muted">Non hai ancora registrato spese. Aggiungi la prima dalla pagina dedicata.</p>
            <?php else: ?>
                <div class="expense-grid">
                    <?php foreach ($spese as $s): ?>
                        <article class="expense-card">
                            <header>
                                <h3><?php echo $h($s['descrizione']); ?></h3>
                                <span class="badge"><?php echo $h($s['categoria']); ?></span>
                            </header>
                            <div class="expense-meta">
                                <span class="amount"><?php echo number_format((float) $s['importo'], 2, ',', '.'); ?> €</span>
                                <span class="date"><?php echo $h($s['data']); ?></span>
                            </div>
                            <form method="post" action="dashboard.php" class="delete-form"
                                  onsubmit="return confirm('Eliminare questa spesa?');">
                                <input type="hidden" name="delete_expense_id" value="<?php echo (int) $s['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-small">Elimina</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="../js/script.js" defer></script>
</body>
</html>
