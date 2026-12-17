#!/usr/bin/env python3
"""
couvertures_domaine_public.py
Remplace la couverture de 7 classiques par une illustration d'époque
du DOMAINE PUBLIC (Wikimedia Commons), avec le titre et l'auteur par-dessus.

Utilisation (depuis le dossier du projet) :
    python3 outils/couvertures_domaine_public.py
Il faut Pillow :  sudo apt install python3-pil   (ou : pip install --user pillow)

Le script écrit images/livres/LIVn.png (même nom qu'avant : rien à changer dans la base).
Les crédits des images sont dans LISEZMOI.md, partie « Crédits des images ».
"""
import io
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
    requete = urllib.request.Request(url, headers={
        "User-Agent": "BiblioSio/1.0 (projet etudiant BTS SIO; https://github.com/Yassir-aboulfarah/bibliosio)"})
    with urllib.request.urlopen(requete, timeout=30) as reponse:
        return Image.open(io.BytesIO(reponse.read())).convert("RGB")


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
    erreurs = 0
    for id_livre, (titre, auteur, fichier, credit) in CLASSIQUES.items():
        try:
            image = telecharger(fichier)
            couverture(image, titre, auteur, credit).save(DOSSIER / f"LIV{id_livre}.png", optimize=True)
            print(f"OK   LIV{id_livre}.png  {titre}")
        except Exception as erreur:   # on garde l'ancienne couverture si une image manque
            erreurs += 1
            print(f"ÉCHEC LIV{id_livre}.png  {titre} : {erreur}")
    print(f"Terminé : {len(CLASSIQUES) - erreurs} couvertures créées, {erreurs} échec(s).")


if __name__ == "__main__":
    main()
