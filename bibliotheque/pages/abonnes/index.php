<?php
// pages/abonnes/index.php
require_once '../../config/database.php';
//importation de style css et js
echo '<link rel="stylesheet" href="assets/css/style.css">';
echo '<script src="assets/js/script.js"></script>';

$db  = getDB();
$msg = '';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $nb = $db->prepare("SELECT COUNT(*) FROM EMPRUNT WHERE id_abonne=?");
    $nb->execute([$id]);
    if ($nb->fetchColumn() > 0) {
        $msg = ['type'=>'error','text'=>'❌ Impossible : cet abonné possède des emprunts.'];
    } else {
        $db->prepare("DELETE FROM ABONNE WHERE id_abonne=?")->execute([$id]);
        $msg = ['type'=>'success','text'=>'✅ Abonné supprimé.'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $id     = (int)($_POST['id_abonne'] ?? 0);

    if ($nom && $prenom && $email) {
        try {
            if ($id > 0) {
                $db->prepare("UPDATE ABONNE SET nom=?,prenom=?,email=? WHERE id_abonne=?")
                   ->execute([$nom,$prenom,$email,$id]);
                $msg = ['type'=>'success','text'=>'✅ Abonné modifié.'];
            } else {
                $db->prepare("INSERT INTO ABONNE (nom,prenom,email) VALUES (?,?,?)")
                   ->execute([$nom,$prenom,$email]);
                $msg = ['type'=>'success','text'=>'✅ Abonné ajouté.'];
            }
        } catch (PDOException $e) {
            $msg = ['type'=>'error','text'=>'❌ Cet email est déjà utilisé.'];
        }
    } else {
        $msg = ['type'=>'error','text'=>'❌ Tous les champs sont obligatoires.'];
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $db->prepare("SELECT * FROM ABONNE WHERE id_abonne=?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}

$abonnes = $db->query("
    SELECT a.*, COUNT(e.id_emprunt) AS nb_emprunts,
           SUM(e.date_retour IS NULL) AS actifs
    FROM ABONNE a
    LEFT JOIN EMPRUNT e ON e.id_abonne = a.id_abonne
    GROUP BY a.id_abonne
    ORDER BY a.nom
")->fetchAll();

$pageTitle = 'Abonnés';
require_once '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endif; ?>

<div class="form-card">
    <div class="form-title"><?= $edit ? '✏️ Modifier l\'abonné' : '➕ Ajouter un abonné' ?></div>
    <form method="POST">
        <?php if ($edit): ?><input type="hidden" name="id_abonne" value="<?= $edit['id_abonne'] ?>"><?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" required value="<?= htmlspecialchars($edit['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" required value="<?= htmlspecialchars($edit['prenom'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required placeholder="etudiant@univ.sn"
                   value="<?= htmlspecialchars($edit['email'] ?? '') ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $edit ? '💾 Enregistrer' : '➕ Ajouter' ?></button>
            <?php if ($edit): ?><a href="index.php" class="btn btn-ghost">Annuler</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <span class="table-title">Abonnés (<?= count($abonnes) ?>)</span>
        <div class="search-bar"><input type="text" id="table-search" placeholder="Rechercher…"></div>
    </div>
    <?php if ($abonnes): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Emprunts</th><th>Actifs</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($abonnes as $a): ?>
        <tr>
            <td><?= $a['id_abonne'] ?></td>
            <td><?= htmlspecialchars($a['nom']) ?></td>
            <td><?= htmlspecialchars($a['prenom']) ?></td>
            <td><?= htmlspecialchars($a['email']) ?></td>
            <td><span class="badge badge-blue"><?= $a['nb_emprunts'] ?></span></td>
            <td>
                <?php if ($a['actifs'] > 0): ?>
                <span class="badge badge-red"><?= $a['actifs'] ?> actif(s)</span>
                <?php else: ?>
                <span class="badge badge-green">Libre</span>
                <?php endif; ?>
            </td>
            <td style="display:flex;gap:6px;">
                <a href="?edit=<?= $a['id_abonne'] ?>" class="btn btn-ghost btn-sm">✏️</a>
                <a href="?delete=<?= $a['id_abonne'] ?>" class="btn btn-danger btn-sm"
                   data-confirm="Supprimer cet abonné ?">🗑️</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><div class="empty-state-icon">👤</div><div class="empty-state-text">Aucun abonné.</div></div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
