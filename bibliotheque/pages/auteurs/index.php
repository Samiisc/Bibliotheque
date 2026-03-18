<?php
// pages/auteurs/index.php
require_once '../../config/database.php';

//importation de style css et js
echo '<link rel="stylesheet" href="assets/css/style.css">';
echo '<script src="assets/js/script.js"></script>';

$db  = getDB();
$msg = '';

// ── Suppression ───────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Règle : impossible si livres associés
    $nb = $db->prepare("SELECT COUNT(*) FROM LIVRE WHERE id_auteur = ?");
    $nb->execute([$id]);
    if ($nb->fetchColumn() > 0) {
        $msg = ['type' => 'error', 'text' => '❌ Impossible : cet auteur possède des livres associés.'];
    } else {
        $db->prepare("DELETE FROM AUTEUR WHERE id_auteur = ?")->execute([$id]);
        $msg = ['type' => 'success', 'text' => '✅ Auteur supprimé avec succès.'];
    }
}

// ── Ajout / Modification ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom   = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $nat   = trim($_POST['nationalite'] ?? '');
    $id    = (int)($_POST['id_auteur'] ?? 0);

    if ($nom && $prenom && $nat) {
        if ($id > 0) {
            $sql = "UPDATE AUTEUR SET nom=?, prenom=?, nationalite=? WHERE id_auteur=?";
            $db->prepare($sql)->execute([$nom, $prenom, $nat, $id]);
            $msg = ['type' => 'success', 'text' => '✅ Auteur modifié avec succès.'];
        } else {
            $sql = "INSERT INTO AUTEUR (nom, prenom, nationalite) VALUES (?, ?, ?)";
            $db->prepare($sql)->execute([$nom, $prenom, $nat]);
            $msg = ['type' => 'success', 'text' => '✅ Auteur ajouté avec succès.'];
        }
    } else {
        $msg = ['type' => 'error', 'text' => '❌ Tous les champs sont obligatoires.'];
    }
}

// ── Pré-remplissage formulaire pour édition ───
$edit = null;
if (isset($_GET['edit'])) {
    $st = $db->prepare("SELECT * FROM AUTEUR WHERE id_auteur = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}

// ── Liste ─────────────────────────────────────
$auteurs = $db->query("
    SELECT a.*, COUNT(l.id_livre) AS nb_livres
    FROM AUTEUR a
    LEFT JOIN LIVRE l ON l.id_auteur = a.id_auteur
    GROUP BY a.id_auteur
    ORDER BY a.nom, a.prenom
")->fetchAll();

$pageTitle = 'Auteurs';
require_once '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endif; ?>

<!-- Formulaire -->
<div class="form-card">
    <div class="form-title"><?= $edit ? '✏️ Modifier l\'auteur' : '➕ Ajouter un auteur' ?></div>
    <form method="POST">
        <?php if ($edit): ?>
        <input type="hidden" name="id_auteur" value="<?= $edit['id_auteur'] ?>">
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" required placeholder="Dupont"
                       value="<?= htmlspecialchars($edit['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" required placeholder="Jean"
                       value="<?= htmlspecialchars($edit['prenom'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Nationalité</label>
            <input type="text" name="nationalite" required placeholder="Française"
                   value="<?= htmlspecialchars($edit['nationalite'] ?? '') ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <?= $edit ? '💾 Enregistrer' : '➕ Ajouter' ?>
            </button>
            <?php if ($edit): ?>
            <a href="index.php" class="btn btn-ghost">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tableau -->
<div class="table-wrapper">
    <div class="table-header">
        <span class="table-title">Liste des auteurs (<?= count($auteurs) ?>)</span>
        <div class="search-bar">
            <input type="text" id="table-search" placeholder="Rechercher…">
        </div>
    </div>
    <?php if ($auteurs): ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Nationalité</th>
                <th>Livres</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($auteurs as $a): ?>
            <tr>
                <td><?= $a['id_auteur'] ?></td>
                <td><?= htmlspecialchars($a['nom']) ?></td>
                <td><?= htmlspecialchars($a['prenom']) ?></td>
                <td><?= htmlspecialchars($a['nationalite']) ?></td>
                <td>
                    <span class="badge <?= $a['nb_livres'] > 0 ? 'badge-blue' : 'badge-gold' ?>">
                        <?= $a['nb_livres'] ?> livre(s)
                    </span>
                </td>
                <td style="display:flex;gap:6px;">
                    <a href="?edit=<?= $a['id_auteur'] ?>" class="btn btn-ghost btn-sm">✏️</a>
                    <a href="?delete=<?= $a['id_auteur'] ?>" class="btn btn-danger btn-sm"
                       data-confirm="Supprimer <?= htmlspecialchars($a['prenom'].' '.$a['nom']) ?> ?">🗑️</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">✍️</div>
        <div class="empty-state-text">Aucun auteur enregistré.</div>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
