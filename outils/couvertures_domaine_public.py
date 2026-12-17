#!/usr/bin/env python3
"""
couvertures_domaine_public.py
Fabrique les 36 couvertures de BiblioSio (images/livres/LIV1.png ... LIV36.png)
avec des œuvres du DOMAINE PUBLIC trouvées sur Wikimedia Commons,
et ajoute en bas le titre, l'auteur et le nom de l'artiste.

    python3 outils/couvertures_domaine_public.py              # refait les 36 couvertures
    python3 outils/couvertures_domaine_public.py --chercher   # propose d'autres paysages libres

La liste COUVERTURES a été vérifiée image par image (licence + image adaptée
à une classe d'enfants). Pour changer une image : lance --chercher, vérifie
la page Commons proposée, puis modifie la ligne du livre dans COUVERTURES.
Il faut Pillow :  sudo apt install python3-pil   (ou : pip install --user pillow)
Les crédits sont réécrits dans CREDITS_IMAGES.md.
"""
import html
import io
import json
import re
import pathlib
import sys
import urllib.parse
import urllib.request

try:
    from PIL import Image, ImageDraw, ImageFont
except ImportError:
    sys.exit("Il manque Pillow : sudo apt install python3-pil  (ou pip install --user pillow)")

DOSSIER = pathlib.Path(__file__).resolve().parent.parent / "images" / "livres"
LARGEUR, HAUTEUR = 400, 600

# IdLIVRE : (titre, auteur, fichier sur Wikimedia Commons, crédit sur la couverture, crédit complet)
# Liste vérifiée à la main (licence + image adaptée à des enfants) le 17/12/2026.
COUVERTURES = {
    1: ("L'Étranger", 'Albert Camus',
        'Caspar David Friedrich - Landschaft auf Rügen mit Regenbogen.jpg',
        'Peinture : Caspar David Friedrich', 'Paysage de Rügen avec arc-en-ciel, Caspar David Friedrich'),
    2: ('La Peste', 'Albert Camus',
        '32185-Staatliche Kunstsammlungen-1998-C.D. Friedrich "Abend am Ostseestrand"-Brück & Sohn Kunstverlag.jpg',
        'Peinture : Caspar David Friedrich', 'Abend am Ostseestrand, Caspar David Friedrich'),
    3: ('Le Mythe de Sisyphe', 'Albert Camus',
        'A Moonlit Landscape.jpg',
        "Peinture : James Arthur O'Connor", "A Moonlit Landscape, James Arthur O'Connor"),
    4: ('La Métamorphose', 'Franz Kafka',
        '13755 Un día soleado en el bosque.jpg',
        'Peinture : Jozef Israëls', 'Un día soleado en el bosque, Jozef Israëls'),
    5: ('Le Procès', 'Franz Kafka',
        'De Nieuwe Amsterdammer no 261 p 4 Vincent van Gogh, Huizen in Auvers s Oise.jpg',
        'Peinture : Vincent van Gogh/Paul Cézanne', 'Maisons à Auvers-sur-Oise (reproduction, De Nieuwe Amsterdammer n° 261), Vincent van Gogh/Paul Cézanne'),
    6: ('Le Château', 'Franz Kafka',
        'CD Friedrich Morgen 02.jpg',
        'Peinture : Caspar David Friedrich', 'Morning (Boats leave), Caspar David Friedrich'),
    7: ('Les Misérables', 'Victor Hugo',
        'Ebcosette.jpg',
        "Ill. d'après Émile Bayard, 1862", "Ill. d'après Émile Bayard, 1862"),
    8: ('Notre-Dame de Paris', 'Victor Hugo',
        'Abels, Jacob - Maanlandschap - Teylers Museum.jpeg',
        'Peinture : Jacob Abels', 'Moonlit landscape, Jacob Abels'),
    9: ('Le Petit Prince', 'Antoine de Saint-Exupéry',
        '1860. Лясны пажар.jpg',
        'Peinture : Wincenty Dmochowski', 'Incendie de forêt (Лясны пажар), Wincenty Dmochowski'),
    10: ('Madame Bovary', 'Gustave Flaubert',
        'Landscape with Trees (1883) van Gogh.jpg',
        'Peinture : Vincent van Gogh', 'Landscape with Trees, Vincent van Gogh'),
    11: ('Germinal', 'Émile Zola',
        'Caspar David Friedrich - Abend.jpg',
        'Peinture : Caspar David Friedrich', 'Evening, Caspar David Friedrich'),
    12: ('Candide', 'Voltaire',
        'Adam Gorczyński - Pejzaż alpejski z kościółkiem.jpg',
        'Peinture : Adam Gorczyński', 'Pejzaż alpejski z kościółkiem, Adam Gorczyński'),
    13: ('Le Comte de Monte-Cristo', 'Alexandre Dumas',
        '1882, flix-vallotton-la-foret.jpg',
        'Peinture : Félix Vallotton', 'La Forêt (1882), Félix Vallotton'),
    14: ('Les Trois Mousquetaires', 'Alexandre Dumas',
        "Maurice Leloir - D'Artagnan et Constance Bonacieux.jpg",
        'Ill. Maurice Leloir, 1894', 'Ill. Maurice Leloir, 1894'),
    15: ('Vingt mille lieues sous les mers', 'Jules Verne',
        'Nautilus Neuville.JPG',
        'Ill. Alphonse de Neuville, 1869', 'Ill. Alphonse de Neuville, 1869'),
    16: ('Le Tour du monde en quatre-vingts jours', 'Jules Verne',
        "'Around the World in Eighty Days' by Neuville and Benett 04.jpg",
        'Ill. A. de Neuville / L. Benett, 1873', 'Ill. A. de Neuville / L. Benett, 1873'),
    17: ('Le Rouge et le Noir', 'Stendhal',
        'Caspar David Friedrich - Sonnenblick im Riesengebirge (1835).jpg',
        'Peinture : Caspar David Friedrich', 'Éclaircie dans le Riesengebirge, Caspar David Friedrich'),
    18: ('Le Père Goriot', 'Honoré de Balzac',
        'Caspar David Friedrich - Küstenlandschaft im Abendlicht.jpg',
        'Peinture : Caspar David Friedrich', 'Paysage côtier au crépuscule, Caspar David Friedrich'),
    19: ('Bel-Ami', 'Guy de Maupassant',
        'Adam Gorczyński - Ruiny zamku w Odrzykoniu.jpg',
        'Peinture : Adam Gorczyński', 'Ruiny zamku w Odrzykoniu, Adam Gorczyński'),
    20: ('Les Fleurs du mal', 'Charles Baudelaire',
        '1902 Pissarro, Camille Sous-bois à Moret Tel Aviv Museum of Art anagoria.jpg',
        'Peinture : Camille Pissarro', 'Brushwood at Moret, Camille Pissarro'),
    21: ('1984', 'George Orwell',
        'Van Gogh - Paisaje en Drenthe, 1883.jpg',
        'Peinture : Vincent van Gogh', 'Peat Bog / Peatery in Drenthe, Vincent van Gogh'),
    22: ('La Ferme des animaux', 'George Orwell',
        'Caspar David Friedrich - Berggipfel mit ziehenden Wolken (1835).jpg',
        'Peinture : Caspar David Friedrich', 'Berggipfel mit ziehenden Wolken (1835), Caspar David Friedrich'),
    23: ('Crime et Châtiment', 'Fiodor Dostoïevski',
        'Adolf Stäbli Birken.jpg',
        'Peinture : Adolf Stäbli', 'Birken, Adolf Stäbli'),
    24: ('Don Quichotte', 'Miguel de Cervantès',
        'Don Quijote and Sancho Panza.jpg',
        'Ill. Gustave Doré, 1863', 'Ill. Gustave Doré, 1863'),
    25: ('Le Vieil Homme et la Mer', 'Ernest Hemingway',
        '1903, flix-vallotton-sous-bois.jpg',
        'Peinture : Félix Vallotton', 'Sous-bois (1903), Félix Vallotton'),
    26: ('Cent ans de solitude', 'Gabriel García Márquez',
        'Van Gogh 1881-04--1881-05, Etten - Landscape F 874v JH 3.jpg',
        'Peinture : Vincent van Gogh', 'Landscape with Pollard Willows, Vincent van Gogh'),
    27: ("L'Alchimiste", 'Paulo Coelho',
        'Caspar David Friedrich - Blick von Warmbrunn auf die Kleine Sturmhaube.jpg',
        'Peinture : Caspar David Friedrich', 'Blick von Warmbrunn auf die Kleine Sturmhaube, Caspar David Friedrich'),
    28: ('Orgueil et Préjugés', 'Jane Austen',
        'Benethom.gif',
        'Ill. Hugh Thomson, 1894', 'Ill. Hugh Thomson, 1894'),
    29: ('Frankenstein', 'Mary Shelley',
        'Friedrich, Caspar David - Eismeer.jpg',
        'Peinture : Caspar David Friedrich', 'La Mer de glace (Das Eismeer), Caspar David Friedrich'),
    30: ('Le Hobbit', 'J.R.R. Tolkien',
        'Adrien Dauzats 001.jpg',
        'Peinture : Adrien Dauzats', 'Le Passage de Portes de fer en Algérie, Adrien Dauzats'),
    31: ("L'Enfant noir", 'Camara Laye',
        '1912, flix-vallotton-honfleur-le-bois-du-breuil.jpg',
        'Peinture : Félix Vallotton', 'Honfleur, le bois du Breuil (1912), Félix Vallotton'),
    32: ('La Boîte à merveilles', 'Ahmed Sefrioui',
        'Van gogh landscape in drenthe jh add21.jpg',
        'Peinture : Vincent van Gogh', 'Paysage de la Drenthe, Vincent van Gogh'),
    33: ("L'Enfant de sable", 'Tahar Ben Jelloun',
        'Caspar David Friedrich - Böhmische Landschaft, ca.1808.jpg',
        'Peinture : Caspar David Friedrich', 'Böhmische Landschaft (Paysage de Bohême), Caspar David Friedrich'),
    34: ('Les Mille et Une Nuits', 'Anonyme',
        'Aivazovsky - Gulf of Naples 1845.jpg',
        'Peinture : Ivan Aivazovsky', 'Naples with a poet amongst fishermen, Ivan Aivazovsky'),
    35: ('Le Petit Nicolas', 'René Goscinny',
        '1912, flix-vallotton-le-bois-du-breuil-a-honfleur.jpg',
        'Peinture : Félix Vallotton', 'Le Bois du Breuil à Honfleur (1912), Félix Vallotton'),
    36: ("Harry Potter à l'école des sorciers", 'J.K. Rowling',
        'Van-gogh-olivette.jpg',
        'Peinture : Vincent van Gogh', 'Olivette, Vincent van Gogh'),
}

# Catégories de Wikimedia Commons où --chercher pioche des paysages (peintures du XIXe siècle)
CATEGORIES_PAYSAGES = [
    "Landscape paintings by Vincent van Gogh",
    "Landscape paintings by Caspar David Friedrich",
    "Romantic landscape paintings",
    "Paintings of forests",
]
API = "https://commons.wikimedia.org/w/api.php"
ENTETES = {"User-Agent": "BiblioSio/1.0 (projet etudiant BTS SIO; https://github.com/Yassir-aboulfarah/bibliosio)"}

POLICES = ["/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
           "/usr/share/fonts/TTF/DejaVuSans-Bold.ttf"]
POLICES_NORMALES = ["/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
                    "/usr/share/fonts/TTF/DejaVuSans.ttf"]


def police(taille, grasse=True):
    for chemin in (POLICES if grasse else POLICES_NORMALES):
        if pathlib.Path(chemin).is_file():
            return ImageFont.truetype(chemin, taille)
    return ImageFont.load_default(size=taille)


def telecharger(fichier):
    """Télécharge l'image depuis Wikimedia Commons (version de 800 px de large)."""
    url = ("https://commons.wikimedia.org/wiki/Special:FilePath/"
           + urllib.parse.quote(fichier.replace(" ", "_")) + "?width=800")
    return ouvrir_image(url)


def ouvrir_image(url):
    requete = urllib.request.Request(url, headers=ENTETES)
    with urllib.request.urlopen(requete, timeout=30) as reponse:
        return Image.open(io.BytesIO(reponse.read())).convert("RGB")


def texte_simple(valeur, longueur=45):
    """Enlève le HTML des métadonnées de Commons (ex. le nom du peintre)."""
    texte = html.unescape(re.sub(r"<[^>]+>", " ", valeur or ""))
    texte = re.sub(r"\s+", " ", texte).strip()
    texte = re.split(r"\s+(?:label|title)\s+QS:", texte)[0]          # restes de Wikidata
    texte = re.sub(r"^[A-Z][a-z]+:\s+", "", texte).strip(" .")         # « German: », « Spanish: »...
    return texte if len(texte) <= longueur else texte[:longueur - 1].rstrip() + "…"


def paysages_de_la_categorie(categorie):
    """Les images du domaine public d'une catégorie Commons (dans l'ordre de la catégorie)."""
    parametres = {
        "action": "query", "format": "json", "formatversion": "2",
        "generator": "categorymembers", "gcmtitle": "Category:" + categorie,
        "gcmtype": "file", "gcmlimit": "60",
        "prop": "imageinfo", "iiprop": "url|mime|extmetadata", "iiurlwidth": "800",
        "iiextmetadatafilter": "LicenseShortName|Artist|ObjectName",
    }
    requete = urllib.request.Request(API + "?" + urllib.parse.urlencode(parametres), headers=ENTETES)
    with urllib.request.urlopen(requete, timeout=30) as reponse:
        donnees = json.load(reponse)
    resultats = []
    for page in sorted(donnees.get("query", {}).get("pages", []), key=lambda p: p.get("title", "")):
        info = (page.get("imageinfo") or [{}])[0]
        meta = info.get("extmetadata", {})
        licence = meta.get("LicenseShortName", {}).get("value", "")
        if "public domain" not in licence.lower() or info.get("mime") not in ("image/jpeg", "image/png"):
            continue   # on ne garde que le domaine public
        resultats.append({
            "fichier": page["title"].removeprefix("File:"),
            "page": info.get("descriptionurl", ""),
            "image": info.get("thumburl") or info.get("url"),
            "peintre": texte_simple(meta.get("Artist", {}).get("value", "")) or "artiste inconnu",
            "oeuvre": texte_simple(meta.get("ObjectName", {}).get("value", ""), 60),
        })
    return resultats


def choisir_paysages(nombre):
    """Prend les paysages à tour de rôle dans chaque catégorie, sans doublon."""
    listes = []
    for categorie in CATEGORIES_PAYSAGES:
        try:
            listes.append(paysages_de_la_categorie(categorie))
        except Exception as erreur:
            print(f"Catégorie ignorée ({categorie}) : {erreur}")
    choisis, deja = [], set()
    for rang in range(max((len(l) for l in listes), default=0)):
        for liste in listes:
            if rang < len(liste) and liste[rang]["fichier"] not in deja:
                deja.add(liste[rang]["fichier"])
                choisis.append(liste[rang])
    return choisis[:nombre]


def remplir(image):
    """Recadre l'image au centre pour remplir 400 x 600 (format 2/3 d'une couverture)."""
    rapport = max(LARGEUR / image.width, HAUTEUR / image.height)
    image = image.resize((round(image.width * rapport), round(image.height * rapport)), Image.LANCZOS)
    gauche = (image.width - LARGEUR) // 2
    haut = (image.height - HAUTEUR) // 2
    return image.crop((gauche, haut, gauche + LARGEUR, haut + HAUTEUR))


def couper(texte, fonte, largeur_max):
    lignes, ligne = [], ""
    for mot in texte.split():
        essai = (ligne + " " + mot).strip()
        if fonte.getlength(essai) <= largeur_max:
            ligne = essai
        else:
            lignes.append(ligne)
            ligne = mot
    lignes.append(ligne)
    return lignes


def couverture(image, titre, auteur, credit):
    fond = remplir(image).convert("RGBA")
    # Bandeau violet dégradé en bas, pour que le texte reste lisible
    voile = Image.new("RGBA", (LARGEUR, HAUTEUR), (0, 0, 0, 0))
    dessin = ImageDraw.Draw(voile)
    for y in range(300, HAUTEUR):
        alpha = min(235, int((y - 300) * 1.3))
        dessin.line([(0, y), (LARGEUR, y)], fill=(53, 23, 96, alpha))
    dessin.rectangle([0, 0, 13, HAUTEUR], fill=(0, 0, 0, 60))   # le dos du livre
    fond = Image.alpha_composite(fond, voile)

    dessin = ImageDraw.Draw(fond)
    for taille in (38, 34, 30, 26):
        fonte = police(taille)
        lignes = couper(titre, fonte, LARGEUR - 70)
        if len(lignes) <= 3:
            break
    y = HAUTEUR - 70 - 30 - len(lignes) * int(taille * 1.15)
    for ligne in lignes:
        dessin.text((32, y), ligne, font=fonte, fill="white")
        y += int(taille * 1.15)
    dessin.rectangle([32, y + 6, 112, y + 11], fill=(246, 196, 69))
    dessin.text((32, y + 20), auteur, font=police(22, grasse=False), fill=(246, 196, 69))
    dessin.text((32, HAUTEUR - 26), credit + " · domaine public", font=police(12, grasse=False),
                fill=(255, 255, 255, 210))
    return fond.convert("RGB")


def ecrire_credits():
    lignes = ["# Crédits des images de BiblioSio", "",
              "Toutes les couvertures utilisent des œuvres du **domaine public** trouvées sur Wikimedia Commons",
              "(licence vérifiée image par image). Le titre et l'auteur du livre sont ajoutés en bas",
              "par `outils/couvertures_domaine_public.py`.", "",
              "| Livre | Image | Fichier Wikimedia Commons |", "|---|---|---|"]
    for id_livre, (titre, auteur, fichier, court, complet) in COUVERTURES.items():
        lien = "https://commons.wikimedia.org/wiki/File:" + urllib.parse.quote(fichier.replace(" ", "_"))
        lignes.append(f"| {titre} | {complet} | [{fichier}]({lien}) |")
    (DOSSIER.parent.parent / "CREDITS_IMAGES.md").write_text("\n".join(lignes) + "\n", encoding="utf-8")


def chercher():
    """Affiche d'autres paysages du domaine public, pas encore utilisés."""
    deja = {fichier for (_, _, fichier, _, _) in COUVERTURES.values()}
    for paysage in choisir_paysages(40):
        if paysage["fichier"] not in deja:
            print(f"{paysage['fichier']}\n    {paysage['oeuvre']} — {paysage['peintre']}\n    {paysage['page']}")


def main():
    if "--chercher" in sys.argv:
        return chercher()
    DOSSIER.mkdir(parents=True, exist_ok=True)
    faites, erreurs = 0, 0
    for id_livre, (titre, auteur, fichier, court, complet) in COUVERTURES.items():
        try:
            image = telecharger(fichier)
            couverture(image, titre, auteur, court).save(DOSSIER / f"LIV{id_livre}.png", optimize=True)
            faites += 1
            print(f"OK   LIV{id_livre}.png  {titre}")
        except Exception as erreur:   # on garde l'ancienne couverture si une image manque
            erreurs += 1
            print(f"ÉCHEC LIV{id_livre}.png  {titre} : {erreur}")
    ecrire_credits()
    print(f"Terminé : {faites} couvertures créées, {erreurs} échec(s). Crédits écrits dans CREDITS_IMAGES.md.")


if __name__ == "__main__":
    main()
