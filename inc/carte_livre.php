<?php
// =====================================================================
//  carte_livre.php : la vignette d'un livre (couverture + titre + état)
//  Tu l'inclus dans une boucle où la variable $livre est définie.
// =====================================================================
?>
<a class="carte-livre" href="livre.php?id=<?= (int) $livre['IdLIVRE'] ?>">
    <?= couverture($livre) ?>
    <span class="carte-livre-titre"><?= e($livre['TitreLivre']) ?></span>
    <?= badge_etat((int) $livre['CdETAT'], $livre['LibEtat']) ?>
</a>
