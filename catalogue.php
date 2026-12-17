<?php
// =====================================================================
//  catalogue.php : la liste des livres, avec recherche, filtre par état
//  et pagination.
// =====================================================================
require_once __DIR__ . '/inc/init.php';

// 1. Tu lis les filtres envoyés dans l'adresse (méthode GET).
$q     = trim((string) ($_GET['q'] ?? ''));
$etat  = filter_input(INPUT_GET, 'etat', FILTER_VALIDATE_INT) ?: null;
$page  = max(1, (int) (filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));

$etats = liste_etats($bdd);
$libellesEtats = array_column($etats, 'LibEtat', 'CdETAT');
if ($etat !== null && !isset($libellesEtats[$etat])) {
    $etat = null;   // tu ignores un état qui n'existe pas
}

// 2. Tu construis la clause WHERE pièce par pièce.
//    Les valeurs passent toujours par des paramètres (:q, :etat) :
//    jamais de concaténation de ce que tape le visiteur (injection SQL).
$conditions = [];
$parametres = [];
if ($q !== '') {
    $conditions[] = 'L.TitreLivre LIKE :q';
    // Tu échappes % et _ pour qu'ils soient cherchés comme de vrais caractères.
    $parametres['q'] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($etat !== null) {
    $conditions[] = 'L.CdETAT = :etat';
    $parametres['etat'] = $etat;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

// 3. Tu comptes les résultats pour calculer le nombre de pages.
$req = $bdd->prepare("SELECT COUNT(*) FROM LIVRE L $where");
$req->execute($parametres);
$nbResultats = (int) $req->fetchColumn();
$nbPages = max(1, (int) ceil($nbResultats / LIVRES_PAR_PAGE));
$page = min($page, $nbPages);

// 4. Tu récupères seulement les livres de la page demandée.
$req = $bdd->prepare(
    "SELECT L.IdLIVRE, L.TitreLivre, L.CdETAT, L.ImageLivre, E.LibEtat
     FROM LIVRE L JOIN ETAT E ON E.CdETAT = L.CdETAT
     $where
     ORDER BY L.TitreLivre
     LIMIT :limite OFFSET :decalage"
);
foreach ($parametres as $cle => $valeur) {
    $req->bindValue($cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$req->bindValue('limite', LIVRES_PAR_PAGE, PDO::PARAM_INT);
$req->bindValue('decalage', ($page - 1) * LIVRES_PAR_PAGE, PDO::PARAM_INT);
$req->execute();
$livres = $req->fetchAll();

/** Tu fabriques l'adresse d'une page en gardant les filtres. */
function url_page(int $numero, string $q, ?int $etat): string
{
    $p = array_filter(['q' => $q, 'etat' => $etat, 'page' => $numero > 1 ? $numero : null],
        fn($v) => $v !== null && $v !== '');
    return 'catalogue.php' . ($p ? '?' . http_build_query($p) : '');
}

$titrePage  = $etat === ETAT_DISPONIBLE && $q === '' ? 'Livres disponibles' : 'Catalogue';
$pageActive = $etat === ETAT_DISPONIBLE && $q === '' ? 'dispo' : 'catalogue';
$iconePage  = $pageActive === 'dispo' ? 'dispo' : 'catalogue';
require __DIR__ . '/inc/entete.php';
?>

<form class="filtres" action="catalogue.php" method="get" role="search">
    <div class="filtre">
        <label for="q">Titre</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Tape un titre…">
    </div>
    <div class="filtre">
        <label for="etat">État</label>
        <select id="etat" name="etat">
            <option value="">Tous les états</option>
            <?php foreach ($etats as $et): ?>
                <option value="<?= (int) $et['CdETAT'] ?>"<?= $etat === (int) $et['CdETAT'] ? ' selected' : '' ?>>
                    <?= e($et['LibEtat']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="bouton"><?= icone('recherche') ?> Filtrer</button>
    <?php if ($q !== '' || $etat !== null): ?>
        <a class="lien-discret" href="catalogue.php">Effacer les filtres</a>
    <?php endif; ?>
</form>

<p class="nb-resultats" role="status">
    <?= $nbResultats ?> livre<?= $nbResultats > 1 ? 's' : '' ?>
    <?php if ($q !== ''): ?> pour « <?= e($q) ?> »<?php endif; ?>
    <?php if ($etat !== null): ?> · <?= e($libellesEtats[$etat]) ?><?php endif; ?>
</p>

<?php if ($livres): ?>
    <ul class="grille-livres">
        <?php foreach ($livres as $livre): ?>
            <li><?php require __DIR__ . '/inc/carte_livre.php'; ?></li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="vide">Aucun livre ne correspond à ta recherche. Essaie un autre mot !</p>
<?php endif; ?>

<?php if ($nbPages > 1): ?>
    <nav class="pagination" aria-label="Pages du catalogue">
        <ul>
            <?php for ($i = 1; $i <= $nbPages; $i++): ?>
                <li>
                    <?php if ($i === $page): ?>
                        <span aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= e(url_page($i, $q, $etat)) ?>"><?= $i ?></a>
                    <?php endif; ?>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php require __DIR__ . '/inc/pied.php'; ?>
