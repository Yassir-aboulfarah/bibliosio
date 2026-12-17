// =====================================================================
//  bibliosio.js : les petits plus (le site marche aussi sans JavaScript)
// =====================================================================
document.addEventListener('DOMContentLoaded', function () {

    // 1. Menu repliable sur téléphone
    var boutonMenu = document.getElementById('bouton-menu');
    var menu = document.getElementById('menu-principal');
    if (boutonMenu && menu) {
        boutonMenu.addEventListener('click', function () {
            var ouvert = menu.classList.toggle('ouvert');
            boutonMenu.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        });
    }

    // 2. Bouton "Agrandir le texte" (le choix est mémorisé dans le navigateur)
    var boutonTexte = document.getElementById('bouton-texte');
    function appliquer(grand) {
        document.documentElement.classList.toggle('texte-grand', grand);
        if (boutonTexte) {
            boutonTexte.setAttribute('aria-pressed', grand ? 'true' : 'false');
        }
    }
    var memo = false;
    try { memo = localStorage.getItem('bibliosio-texte-grand') === '1'; } catch (e) {}
    appliquer(memo);
    if (boutonTexte) {
        boutonTexte.addEventListener('click', function () {
            var grand = !document.documentElement.classList.contains('texte-grand');
            appliquer(grand);
            try { localStorage.setItem('bibliosio-texte-grand', grand ? '1' : '0'); } catch (e) {}
        });
    }

    // 3. Confirmation avant une suppression
    document.querySelectorAll('form[data-confirmer]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirmer'))) {
                ev.preventDefault();
            }
        });
    });

    // 4. Changement d'état : envoi automatique quand on choisit dans la liste
    document.querySelectorAll('select[data-envoi-auto]').forEach(function (select) {
        var bouton = select.form.querySelector('button');
        if (bouton) { bouton.hidden = true; }
        select.addEventListener('change', function () { select.form.submit(); });
    });
});
