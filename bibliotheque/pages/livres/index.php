<?php
// pages/livres/index.php
require_once '../../config/database.php';

//importation de style css et js
echo '<link rel="stylesheet" href="assets/css/style.css">';
echo '<script src="assets/js/script.js"></script>';

$db  = getDB();
$msg = '';

// ── Suppression ───────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $nb = $db->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE id_livre = ?");
    $nb->execute([$id]);
    if ($nb->fetchColumn() > 0) {
        $msg = ['type'=>'error','text'=>'❌ Impossible : ce livre possède des emprunts associés.'];
    } else {
        $db->prepare("DELETE FROM LIVRE WHERE id_livre = ?")->execute([$id]);
        $msg = ['type'=>'success','text'=>'✅ Livre supprimé avec succès.'];
    }
}

// ── Ajout / Modification ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre  = trim($_POST['titre'] ?? '');
    $annee  = (int)($_POST['annee_publication'] ?? 0);
    $auteur = (int)($_POST['id_auteur'] ?? 0);
    $id     = (int)($_POST['id_livre'] ?? 0);

    if ($titre && $annee && $auteur) {
        if ($id > 0) {
            $db->prepare("UPDATE LIVRE SET titre=?,annee_publication=?,id_auteur=? WHERE id_livre=?")
               ->execute([$titre, $annee, $auteur, $id]);
            $msg = ['type'=>'success','text'=>'✅ Livre modifié.'];
        } else {
            $db->prepare("INSERT INTO LIVRE (titre,annee_publication,id_auteur) VALUES (?,?,?)")
               ->execute([$titre, $annee, $auteur]);
            $msg = ['type'=>'success','text'=>'✅ Livre ajouté.'];
        }
    } else {
        $msg = ['type'=>'error','text'=>'❌ Tous les champs sont obligatoires.'];
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $db->prepare("SELECT * FROM LIVRE WHERE id_livre=?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}

$auteurs = $db->query("SELECT id_auteur, CONCAT(prenom,' ',nom) AS nom_complet FROM AUTEUR ORDER BY nom")->fetchAll();
$livres  = $db->query("SELECT * FROM VUE_LIVRES_DISPONIBILITE ORDER BY titre")->fetchAll();

$pageTitle = 'Livres';
require_once '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endif; ?>

<div class="form-card">
    <div class="form-title"><?= $edit ? '✏️ Modifier le livre' : '➕ Ajouter un livre' ?></div>
    <form method="POST">
        <?php if ($edit): ?>
        <input type="hidden" name="id_livre" value="<?= $edit['id_livre'] ?>">
        <?php endif; ?>
        <div class="form-group">
            <label>Titre</label>
            <input type="text" name="titre" required placeholder="Les Misérables"
                   value="<?= htmlspecialchars($edit['titre'] ?? '') ?>">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Année de publication</label>
                <input type="number" name="annee_publication" required min="1000" max="<?= date('Y') ?>"
                       placeholder="1862" value="<?= $edit['annee_publication'] ?? '' ?>">
            </div>
            <div class="form-group">
                <label>Auteur</label>
                <select name="id_auteur" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($auteurs as $a): ?>
                    <option value="<?= $a['id_auteur'] ?>"
                        <?= ($edit && $edit['id_auteur'] == $a['id_auteur']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($a['nom_complet']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $edit ? '💾 Enregistrer' : '➕ Ajouter' ?></button>
            <?php if ($edit): ?><a href="index.php" class="btn btn-ghost">Annuler</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <span class="table-title">Catalogue (<?= count($livres) ?> livres)</span>
        <div class="search-bar"><input type="text" id="table-search" placeholder="Rechercher…"></div>
    </div>
    <?php if ($livres): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Titre</th><th>Auteur</th><th>Année</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($livres as $l): ?>
        <tr>
            <td><?= $l['id_livre'] ?></td>
            <td><?= htmlspecialchars($l['titre']) ?></td>
            <td><?= htmlspecialchars($l['auteur']) ?></td>
            <td><?= $l['annee_publication'] ?></td>
            <td>
                <span class="badge <?= $l['statut'] === 'Disponible' ? 'badge-green' : 'badge-red' ?>">
                    <?= $l['statut'] ?>
                </span>
            </td>
            <td style="display:flex;gap:6px;">
                <a href="?edit=<?= $l['id_livre'] ?>" class="btn btn-ghost btn-sm">✏️</a>
                <a href="?delete=<?= $l['id_livre'] ?>" class="btn btn-danger btn-sm"
                   data-confirm="Supprimer ce livre ?">🗑️</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><div class="empty-state-icon">📚</div><div class="empty-state-text">Aucun livre enregistré.</div></div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
