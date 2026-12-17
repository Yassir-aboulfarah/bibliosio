<?php
// =====================================================================
//  fonctions.php : les petites fonctions utilisées partout
// =====================================================================

/**
 * Tu protèges tout texte affiché dans la page (faille XSS) :
 * les caractères < > " ' & deviennent inoffensifs.
 */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/** Tu envoies le visiteur vers une autre page et tu arrêtes le script. */
function rediriger(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------
//  Messages "flash" : un message affiché une seule fois après une action
// ---------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function afficher_flashs(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        echo '<div class="alerte alerte-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
}

// ---------------------------------------------------------------------
//  Jeton CSRF : il prouve que le formulaire vient bien de BiblioSio
// ---------------------------------------------------------------------
function csrf_jeton(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_jeton()) . '">';
}

function csrf_verifier(): void
{
    $recu = $_POST['csrf'] ?? '';
    if (!is_string($recu) || !hash_equals(csrf_jeton(), $recu)) {
        http_response_code(400);
        exit('Requête refusée : le formulaire a expiré. Recharge la page et recommence.');
    }
}

// ---------------------------------------------------------------------
//  Espace maîtresse
// ---------------------------------------------------------------------
function est_connectee(): bool
{
    return !empty($_SESSION['maitresse_id']);
}

/** Tu places cet appel en haut de chaque page réservée à la maîtresse. */
function exiger_connexion(): void
{
    if (!est_connectee()) {
        flash('info', 'Connecte-toi pour accéder à l\'espace maîtresse.');
        rediriger('connexion.php');
    }
}

// ---------------------------------------------------------------------
//  Espace élève
// ---------------------------------------------------------------------
function est_eleve_connecte(): bool
{
    return !empty($_SESSION['eleve_id']);
}

/** Tu places cet appel en haut de chaque page réservée à un élève. */
function exiger_eleve(): void
{
    if (!est_eleve_connecte()) {
        flash('info', 'Connecte-toi avec ton compte élève.');
        rediriger('connexion_eleve.php');
    }
}

/** Fabrique un identifiant libre du type « aude.a » (puis « aude.a2 », « aude.a3 »...). */
function generer_login_eleve(PDO $bdd, string $prenom, string $nom): string
{
    $accents = ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
                'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u',
                'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae'];
    $nettoyer = fn(string $t) => preg_replace('/[^a-z0-9]/', '', strtr(mb_strtolower($t), $accents));
    $base = substr($nettoyer($prenom) . '.' . $nettoyer($nom), 0, 40);
    $req = $bdd->prepare('SELECT COUNT(*) FROM ELEVE WHERE LoginEleve = :login');
    $login = $base;
    for ($n = 2; ; $n++) {
        $req->execute(['login' => $login]);
        if ((int) $req->fetchColumn() === 0) {
            return $login;
        }
        $login = $base . $n;
    }
}

/** Un mot de passe facile à lire pour un enfant : deux mots + trois chiffres (ex. « lune-chat-482 »). */
function generer_mdp_eleve(): string
{
    $mots = ['lune', 'chat', 'pomme', 'velo', 'nuage', 'tigre', 'livre', 'ocean', 'fleur', 'robot',
             'piano', 'zebre', 'cerise', 'etoile', 'sapin', 'canard', 'fusee', 'koala', 'citron', 'dragon',
             'plume', 'lapin', 'soleil', 'tortue', 'bateau', 'renard', 'olive', 'castor', 'neige', 'hibou',
             'mangue', 'orage'];
    return $mots[random_int(0, count($mots) - 1)] . '-' . $mots[random_int(0, count($mots) - 1)]
         . '-' . random_int(100, 999);
}

// ---------------------------------------------------------------------
//  Accès aux données
// ---------------------------------------------------------------------
function liste_etats(PDO $bdd): array
{
    return $bdd->query('SELECT CdETAT, LibEtat FROM ETAT ORDER BY CdETAT')->fetchAll();
}

/** Tu renvoies le livre (avec son état) ou null s'il n'existe pas. */
function trouver_livre(PDO $bdd, int $id): ?array
{
    $req = $bdd->prepare(
        'SELECT L.IdLIVRE, L.TitreLivre, L.CdETAT, L.ImageLivre, E.LibEtat
         FROM LIVRE L JOIN ETAT E ON E.CdETAT = L.CdETAT
         WHERE L.IdLIVRE = :id'
    );
    $req->execute(['id' => $id]);
    $livre = $req->fetch();
    return $livre ?: null;
}

// ---------------------------------------------------------------------
//  Affichage
// ---------------------------------------------------------------------

/** Le fichier de couverture s'il existe vraiment dans images/livres, sinon null. */
function fichier_couverture(?string $image): ?string
{
    if ($image === null || $image === '') {
        return null;
    }
    $nom = basename($image);   // tu empêches les chemins du type ../../
    return is_file(DOSSIER_COUVERTURES . $nom) ? $nom : null;
}

/**
 * Tu affiches la couverture du livre (images/livres/LIV1.png... pour le jeu d'essai).
 * Si le fichier n'existe pas, tu fabriques une couverture colorée avec le titre.
 */
function couverture(array $livre, string $classe = ''): string
{
    $fichier = fichier_couverture($livre['ImageLivre'] ?? null);
    if ($fichier !== null) {
        return '<img class="couverture ' . e($classe) . '" src="' . e(URL_COUVERTURES . rawurlencode($fichier))
             . '" alt="Couverture de ' . e($livre['TitreLivre']) . '">';
    }
    $teinte = ((int) $livre['IdLIVRE'] % 6) + 1;   // 6 couleurs de la charte
    return '<div class="couverture couverture-auto teinte-' . $teinte . ' ' . e($classe) . '" aria-hidden="true">'
         . '<span class="couverture-titre">' . e($livre['TitreLivre']) . '</span>'
         . '<span class="couverture-marque">' . e(APP_NOM) . '</span></div>';
}

/** Le badge coloré de l'état du livre. */
function badge_etat(int $cdEtat, string $libelle): string
{
    $classes = [
        ETAT_DISPONIBLE   => 'badge-dispo',
        ETAT_EMPRUNTE     => 'badge-emprunte',
        ETAT_INDISPONIBLE => 'badge-indispo',
    ];
    $classe = $classes[$cdEtat] ?? 'badge-indispo';
    return '<span class="badge ' . $classe . '">' . e($libelle) . '</span>';
}

/** Tu écris une date SQL (2026-12-15) au format français (15/12/2026). */
function date_fr(?string $date): string
{
    if (!$date) {
        return '';
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('d/m/Y') : $date;
}

/** Les icônes au trait, dessinées en SVG (pas de fichier à télécharger). */
function icone(string $nom): string
{
    $traces = [
        'accueil'   => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M10 20v-6h4v6"/>',
        'catalogue' => '<path d="M4 5.5C6.5 4 9.5 4 12 5.5v14c-2.5-1.5-5.5-1.5-8 0z"/><path d="M20 5.5C17.5 4 14.5 4 12 5.5v14c2.5-1.5 5.5-1.5 8 0z"/>',
        'dispo'     => '<path d="M6 3h12v18l-6-4-6 4z"/><path d="m9 10 2 2 4-4"/>',
        'maitresse' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1.5"/>',
        'recherche' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'utilisateur' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.5 18.5c1.2-2.2 3.2-3.5 5.5-3.5s4.3 1.3 5.5 3.5"/>',
        'sortie'    => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
        'plus'      => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'crayon'    => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'poubelle'  => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
        'fleche'    => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'texte'     => '<path d="M4 18 8.5 6h1L14 18"/><path d="M5.5 14h6"/><path d="M16 18l2.5-7h.5l2.5 7"/><path d="M17 15.5h4"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];
    $trace = $traces[$nom] ?? '';
    return '<svg class="icone" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $trace . '</svg>';
}
