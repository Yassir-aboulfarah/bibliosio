#!/usr/bin/env python3
"""
couvertures_domaine_public.py
Fabrique les couvertures des 36 livres avec des images du DOMAINE PUBLIC
(Wikimedia Commons), avec le titre et l'auteur en bas :
  - 7 classiques : une illustration de l'édition d'époque ;
  - les 29 autres : une peinture de paysage ancienne (Van Gogh, Friedrich...).

Utilisation (depuis le dossier du projet) :
    python3 outils/couvertures_domaine_public.py
Il faut Pillow :  sudo apt install python3-pil   (ou : pip install --user pillow)

Le script écrit images/livres/LIVn.png (même nom qu'avant : rien à changer dans la base).
Les crédits de toutes les images sont écrits dans CREDITS_IMAGES.md.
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

# IdLIVRE : (titre, auteur, fichier sur Wikimedia Commons, crédit court)
CLASSIQUES = {
    7:  ("Les Misérables", "Victor Hugo", "Ebcosette.jpg",
         "Ill. d'après Émile Bayard, 1862"),
    14: ("Les Trois Mousquetaires", "Alexandre Dumas", "Maurice Leloir - D'Artagnan et Constance Bonacieux.jpg",
         "Ill. Maurice Leloir, 1894"),
    15: ("Vingt mille lieues sous les mers", "Jules Verne", "Nautilus Neuville.JPG",
         "Ill. Alphonse de Neuville, 1869"),
    16: ("Le Tour du monde en quatre-vingts jours", "Jules Verne",
         "'Around the World in Eighty Days' by Neuville and Benett 04.jpg",
         "Ill. A. de Neuville / L. Benett, 1873"),
    24: ("Don Quichotte", "Miguel de Cervantès", "Don Quijote and Sancho Panza.jpg",
         "Ill. Gustave Doré, 1863"),
    28: ("Orgueil et Préjugés", "Jane Austen", "Benethom.gif",
         "Ill. Hugh Thomson, 1894"),
    29: ("Frankenstein", "Mary Shelley", "Frontispiece to Frankenstein 1831.jpg",
         "Ill. Theodor von Holst, 1831"),
}

# Les 29 autres livres : une peinture de paysage du domaine public
AUTRES = {
    1: ("L'Étranger", "Albert Camus"), 2: ("La Peste", "Albert Camus"),
    3: ("Le Mythe de Sisyphe", "Albert Camus"), 4: ("La Métamorphose", "Franz Kafka"),
    5: ("Le Procès", "Franz Kafka"), 6: ("Le Château", "Franz Kafka"),
    8: ("Notre-Dame de Paris", "Victor Hugo"), 9: ("Le Petit Prince", "Antoine de Saint-Exupéry"),
    10: ("Madame Bovary", "Gustave Flaubert"), 11: ("Germinal", "Émile Zola"),
    12: ("Candide", "Voltaire"), 13: ("Le Comte de Monte-Cristo", "Alexandre Dumas"),
    17: ("Le Rouge et le Noir", "Stendhal"), 18: ("Le Père Goriot", "Honoré de Balzac"),
    19: ("Bel-Ami", "Guy de Maupassant"), 20: ("Les Fleurs du mal", "Charles Baudelaire"),
    21: ("1984", "George Orwell"), 22: ("La Ferme des animaux", "George Orwell"),
    23: ("Crime et Châtiment", "Fiodor Dostoïevski"), 25: ("Le Vieil Homme et la Mer", "Ernest Hemingway"),
    26: ("Cent ans de solitude", "Gabriel García Márquez"), 27: ("L'Alchimiste", "Paulo Coelho"),
    30: ("Le Hobbit", "J.R.R. Tolkien"), 31: ("L'Enfant noir", "Camara Laye"),
    32: ("La Boîte à merveilles", "Ahmed Sefrioui"), 33: ("L'Enfant de sable", "Tahar Ben Jelloun"),
    34: ("Les Mille et Une Nuits", "Anonyme"), 35: ("Le Petit Nicolas", "René Goscinny"),
    36: ("Harry Potter à l'école des sorciers", "J.K. Rowling"),
}

# Catégories de Wikimedia Commons où l'on pioche les paysages (peintures du XIXe siècle)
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


def main():
    DOSSIER.mkdir(parents=True, exist_ok=True)
    credits = ["# Crédits des images de BiblioSio", "",
               "Toutes les couvertures utilisent des œuvres du **domaine public** trouvées sur Wikimedia Commons.",
               "Le titre et l'auteur du livre sont ajoutés en bas par `outils/couvertures_domaine_public.py`.", "",
               "| Livre | Image | Fichier Wikimedia Commons |", "|---|---|---|"]
    faites, erreurs = 0, 0

    for id_livre, (titre, auteur, fichier, credit) in CLASSIQUES.items():
        try:
            image = telecharger(fichier)
            couverture(image, titre, auteur, credit).save(DOSSIER / f"LIV{id_livre}.png", optimize=True)
            credits.append(f"| {titre} | {credit} | [{fichier}](https://commons.wikimedia.org/wiki/File:"
                           f"{urllib.parse.quote(fichier.replace(' ', '_'))}) |")
            faites += 1
            print(f"OK   LIV{id_livre}.png  {titre}")
        except Exception as erreur:   # on garde l'ancienne couverture si une image manque
            erreurs += 1
            print(f"ÉCHEC LIV{id_livre}.png  {titre} : {erreur}")

    paysages = choisir_paysages(len(AUTRES))
    print(f"{len(paysages)} paysages du domaine public trouvés pour {len(AUTRES)} livres.")
    for (id_livre, (titre, auteur)), paysage in zip(AUTRES.items(), paysages):
        credit = "Peinture : " + paysage["peintre"]
        try:
            image = ouvrir_image(paysage["image"])
            couverture(image, titre, auteur, credit).save(DOSSIER / f"LIV{id_livre}.png", optimize=True)
            nom = (paysage["oeuvre"] + ", " if paysage["oeuvre"] else "") + paysage["peintre"]
            credits.append(f"| {titre} | {nom} | [{paysage['fichier']}]({paysage['page']}) |")
            faites += 1
            print(f"OK   LIV{id_livre}.png  {titre}  ({paysage['peintre']})")
        except Exception as erreur:
            erreurs += 1
            print(f"ÉCHEC LIV{id_livre}.png  {titre} : {erreur}")

    (DOSSIER.parent.parent / "CREDITS_IMAGES.md").write_text("\n".join(credits) + "\n", encoding="utf-8")
    print(f"Terminé : {faites} couvertures créées, {erreurs} échec(s). Crédits écrits dans CREDITS_IMAGES.md.")


if __name__ == "__main__":
    main()
