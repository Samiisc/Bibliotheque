<?php
// index.php  — Tableau de bord
require_once 'config/database.php';

//importation de style css et js
echo '<link rel="stylesheet" href="assets/css/style.css">';
echo '<script src="assets/js/script.js"></script>';


$db = getDB();
$stats = [
    'auteurs' => $db->query("SELECT COUNT(*) FROM AUTEUR")->fetchColumn(),
    'livres'  => $db->query("SELECT COUNT(*) FROM LIVRE")->fetchColumn(),
    'abonnes' => $db->query("SELECT COUNT(*) FROM ABONNE")->fetchColumn(),
    'actifs'  => $db->query("SELECT COUNT(*) FROM EMPRUNT WHERE date_retour IS NULL")->fetchColumn(),
];

$empruntsActifs = $db->query("SELECT * FROM VUE_EMPRUNTS_ACTIFS LIMIT 5")->fetchAll();

$pageTitle = 'Tableau de bord';
require_once 'includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">✍️</div>
        <div class="stat-value"><?= $stats['auteurs'] ?></div>
        <div class="stat-label">Auteurs</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📚</div>
        <div class="stat-value"><?= $stats['livres'] ?></div>
        <div class="stat-label">Livres</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">👤</div>
        <div class="stat-value"><?= $stats['abonnes'] ?></div>
        <div class="stat-label">Abonnés</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🔄</div>
        <div class="stat-value"><?= $stats['actifs'] ?></div>
        <div class="stat-label">Emprunts actifs</div>
    </div>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <span class="table-title">Emprunts actifs récents</span>
        <a href="pages/emprunts/index.php" class="btn btn-ghost btn-sm">Voir tout →</a>
    </div>
    <?php if ($empruntsActifs): ?>
    <table>
        <thead>
            <tr>
                <th>Livre</th>
                <th>Abonné</th>
                <th>Depuis</th>
                <th>Jours</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($empruntsActifs as $e): ?>
            <tr>
                <td><?= htmlspecialchars($e['titre']) ?></td>
                <td><?= htmlspecialchars($e['abonne']) ?></td>
                <td><?= $e['date_emprunt'] ?></td>
                <td>
                    <span class="badge <?= $e['jours_en_cours'] > 14 ? 'badge-red' : 'badge-blue' ?>">
                        <?= $e['jours_en_cours'] ?> j
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">✅</div>
        <div class="empty-state-text">Aucun emprunt actif en ce moment.</div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
