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
            <path d="M32 10C24 4 12 4 4 8v34c8-4 20-4 28 2z" fill="#4b2483"/>
            <path d="M32 10c8-6 20-6 28-2v34c-8-4-20-4-28 2z" fill="#e2401c"/>
            <path d="M32 10v34" stroke="#fff" stroke-width="2"/>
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
