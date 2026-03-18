<?php
// pages/emprunts/index.php
require_once '../../config/database.php';

//importation de style css et js
echo '<link rel="stylesheet" href="assets/css/style.css">';
echo '<script src="assets/js/script.js"></script>'; 

$db  = getDB();
$msg = '';

// ── Enregistrer un retour ─────────────────────
if (isset($_GET['retour'])) {
    $id = (int)$_GET['retour'];
    $db->prepare("UPDATE EMPRUNT SET date_retour = CURRENT_DATE WHERE id_emprunt = ? AND date_retour IS NULL")
       ->execute([$id]);
    $msg = ['type'=>'success','text'=>'✅ Retour enregistré avec succès.'];
}

// ── Nouvel emprunt ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_livre  = (int)($_POST['id_livre']  ?? 0);
    $id_abonne = (int)($_POST['id_abonne'] ?? 0);
    $date      = trim($_POST['date_emprunt'] ?? date('Y-m-d'));

    if ($id_livre && $id_abonne) {
        try {
            $db->prepare("INSERT INTO EMPRUNT (id_livre, id_abonne, date_emprunt) VALUES (?,?,?)")
               ->execute([$id_livre, $id_abonne, $date]);
            $msg = ['type'=>'success','text'=>'✅ Emprunt enregistré.'];
        } catch (PDOException $e) {
            // Trigger ou contrainte
            $msg = ['type'=>'error','text'=>'❌ ' . $e->getMessage()];
        }
    } else {
        $msg = ['type'=>'error','text'=>'❌ Veuillez sélectionner un livre et un abonné.'];
    }
}

// ── Données pour le formulaire ────────────────
$livresDispo = $db->query("
    SELECT id_livre, titre FROM VUE_LIVRES_DISPONIBILITE
    WHERE statut = 'Disponible' ORDER BY titre
")->fetchAll(); 

$abonnes = $db->query("
    SELECT id_abonne, CONCAT(prenom,' ',nom) AS nom_complet FROM ABONNE ORDER BY nom
")->fetchAll();

// ── Emprunts actifs ───────────────────────────
$actifs = $db->query("SELECT * FROM VUE_EMPRUNTS_ACTIFS")->fetchAll();

// ── Historique (retournés) ────────────────────
$historique = $db->query("
    SELECT * FROM VUE_HISTORIQUE_EMPRUNTS WHERE statut = 'Rendu' ORDER BY date_retour DESC LIMIT 30
")->fetchAll();

$pageTitle = 'Emprunts';
require_once '../../includes/header.php';
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
<?php endif; ?>

<!-- Formulaire nouvel emprunt -->
<div class="form-card">
    <div class="form-title">➕ Enregistrer un emprunt</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Livre disponible</label>
                <select name="id_livre" required>
                    <option value="">— Choisir un livre —</option>
                    <?php foreach ($livresDispo as $l): ?>
                    <option value="<?= $l['id_livre'] ?>"><?= htmlspecialchars($l['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Abonné</label>
                <select name="id_abonne" required>
                    <option value="">— Choisir un abonné —</option>
                    <?php foreach ($abonnes as $a): ?>
                    <option value="<?= $a['id_abonne'] ?>"><?= htmlspecialchars($a['nom_complet']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Date d'emprunt</label>
            <input type="date" name="date_emprunt" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">📤 Enregistrer l'emprunt</button>
        </div>
    </form>
</div>

<!-- Emprunts actifs -->
<div class="table-wrapper">
    <div class="table-header">
        <span class="table-title">🔄 Emprunts actifs (<?= count($actifs) ?>)</span>
    </div>
    <?php if ($actifs): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Livre</th><th>Abonné</th><th>Email</th><th>Date emprunt</th><th>Durée</th><th>Retour</th></tr>
        </thead>
        <tbody>
        <?php foreach ($actifs as $e): ?>
        <tr>
            <td><?= $e['id_emprunt'] ?></td>
            <td><?= htmlspecialchars($e['titre']) ?></td>
            <td><?= htmlspecialchars($e['abonne']) ?></td>
            <td style="font-size:0.8rem;color:var(--text-muted)"><?= htmlspecialchars($e['email']) ?></td>
            <td><?= $e['date_emprunt'] ?></td>
            <td>
                <span class="badge <?= $e['jours_en_cours'] > 14 ? 'badge-red' : 'badge-blue' ?>">
                    <?= $e['jours_en_cours'] ?> j
                </span>
            </td>
            <td>
                <a href="?retour=<?= $e['id_emprunt'] ?>" class="btn btn-success btn-sm"
                   data-confirm="Confirmer le retour de ce livre ?">📥 Retour</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><div class="empty-state-icon">✅</div><div class="empty-state-text">Aucun emprunt actif.</div></div>
    <?php endif; ?>
</div>

<!-- Historique -->
<div class="table-wrapper" style="margin-top:24px">
    <div class="table-header">
        <span class="table-title">📋 Historique des retours (30 derniers)</span>
    </div>
    <?php if ($historique): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Livre</th><th>Abonné</th><th>Emprunté le</th><th>Rendu le</th><th>Durée</th></tr>
        </thead>
        <tbody>
        <?php foreach ($historique as $e): ?>
        <tr>
            <td><?= $e['id_emprunt'] ?></td>
            <td><?= htmlspecialchars($e['titre']) ?></td>
            <td><?= htmlspecialchars($e['abonne']) ?></td>
            <td><?= $e['date_emprunt'] ?></td>
            <td><?= $e['date_retour'] ?></td>
            <td><span class="badge badge-gold"><?= $e['duree_jours'] ?> j</span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><div class="empty-state-icon">📋</div><div class="empty-state-text">Aucun historique.</div></div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
