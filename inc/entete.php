<?php
// =====================================================================
//  entete.php : le haut de chaque page.
//  Avant de l'inclure, la page définit :
//    $titrePage  : le titre (onglet + grand titre)
//    $pageActive : accueil | catalogue | dispo | maitresse | connexion
//    $iconePage  : l'icône affichée devant le grand titre
//    $filAriane  : (facultatif) tableau [libellé => lien] avant la page courante
// =====================================================================
$titrePage  = $titrePage  ?? APP_NOM;
$pageActive = $pageActive ?? '';
$iconePage  = $iconePage  ?? 'catalogue';
$filAriane  = $filAriane  ?? [];

$menu = [
    'accueil'   => ['Accueil', 'index.php', 'accueil'],
    'catalogue' => ['Catalogue', 'catalogue.php', 'catalogue'],
    'dispo'     => ['Disponibles', 'catalogue.php?etat=' . ETAT_DISPONIBLE, 'dispo'],
    'maitresse' => ['Espace maîtresse', 'maitresse.php', 'maitresse'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titrePage) ?> | <?= e(APP_NOM) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Dosis:wght@400;500;600;700&display=swap">
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="css/style.css">
    <script src="js/bibliosio.js" defer></script>
</head>
<body>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>

<div class="barre-outils">
    <button type="button" class="pilule" id="bouton-texte" aria-pressed="false">
        <?= icone('texte') ?> Agrandir le texte
    </button>
</div>

<header class="entete">
    <a class="logo" href="index.php" aria-label="<?= e(APP_NOM) ?> - retour à l'accueil">
        <svg class="logo-livre" viewBox="0 0 64 48" aria-hidden="true">
            <!-- Le hibou qui lit : la mascotte de BiblioSio -->
            <path d="M20 30C18 18 22 8 26 6l2 5c2-1 6-1 8 0l2-5c4 2 8 12 6 24z" fill="#4b2483"/>
            <ellipse cx="32" cy="27" rx="8" ry="7" fill="#7a4fb8"/>
            <circle cx="27" cy="18" r="5.2" fill="#fff"/><circle cx="37" cy="18" r="5.2" fill="#fff"/>
            <circle cx="27.6" cy="18.4" r="2.4" fill="#351760"/><circle cx="36.4" cy="18.4" r="2.4" fill="#351760"/>
            <circle cx="28.3" cy="17.6" r=".8" fill="#fff"/><circle cx="37.1" cy="17.6" r=".8" fill="#fff"/>
            <path d="M30.2 22.5 32 25.5l1.8-3z" fill="#f2a81d"/>
            <path d="M32 33c-7-4-19-4-27-1v14c8-3 20-3 27 1z" fill="#e2401c"/>
            <path d="M32 33c7-4 19-4 27-1v14c-8-3-20-3-27 1z" fill="#b8300f"/>
            <path d="M32 33v14" stroke="#fff" stroke-width="1.6"/>
            <path d="M54 6l1.3 3.7L59 11l-3.7 1.3L54 16l-1.3-3.7L49 11l3.7-1.3z" fill="#f2a81d"/>
        </svg>
        <span class="logo-texte">
            <span class="logo-nom">Biblio<strong>Sio</strong></span>
            <span class="logo-slogan">La bibliothèque de la classe</span>
        </span>
    </a>

    <button type="button" class="bouton-menu" id="bouton-menu" aria-expanded="false" aria-controls="menu-principal">
        <?= icone('menu') ?> Menu
    </button>

    <nav class="menu-principal" id="menu-principal" aria-label="Menu principal">
        <ul>
            <?php foreach ($menu as $cle => [$libelle, $lien, $ico]): ?>
                <li>
                    <a href="<?= e($lien) ?>"<?= $cle === $pageActive ? ' class="actif" aria-current="page"' : '' ?>>
                        <?= icone($ico) ?>
                        <span><?= e($libelle) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>

<div class="bandeau" aria-hidden="true">
    <svg class="pile-livres" viewBox="0 0 160 110">
        <rect x="18" y="86" width="124" height="18" rx="3" fill="#4b2483"/>
        <rect x="26" y="66" width="108" height="18" rx="3" fill="#e2401c"/>
        <rect x="14" y="46" width="118" height="18" rx="3" fill="#7a4fb8"/>
        <rect x="34" y="26" width="96" height="18" rx="3" fill="#f2a541"/>
        <path d="M60 22c10-14 30-14 40 0" stroke="#4b2483" stroke-width="4" fill="none" stroke-linecap="round"/>
        <rect x="22" y="90" width="6" height="10" fill="#fff" opacity=".5"/>
        <rect x="30" y="70" width="6" height="10" fill="#fff" opacity=".5"/>
    </svg>
</div>

<div class="mise-en-page">
    <main id="contenu" class="carte-principale">
        <nav class="fil-ariane" aria-label="Fil d'Ariane">
            <ol>
                <?php if ($pageActive !== 'accueil'): ?>
                    <li><a href="index.php">Accueil</a></li>
                    <?php foreach ($filAriane as $libelle => $lien): ?>
                        <li><a href="<?= e($lien) ?>"><?= e($libelle) ?></a></li>
                    <?php endforeach; ?>
                <?php endif; ?>
                <li aria-current="page"><?= e($titrePage) ?></li>
            </ol>
        </nav>

        <div class="titre-page">
            <?= icone($iconePage) ?>
            <h1><?= e($titrePage) ?></h1>
        </div>

        <div class="contenu">
            <?php afficher_flashs(); ?>
