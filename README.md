# Octavio pour Jeedom

Plugin Jeedom (PHP, sans dépendance) pour l'Octavio Bridge et l'Octavio
StreamG2 : commandes par l'API IP locale du produit (port 8091), état relu
chaque seconde par la tâche de fond du plugin, présentée comme son démon.

- Les deux produits : marche/veille, volume (réglage, +, -), muet, lecture,
  pause, suivant, précédent, titre, artiste, album, état du produit.
- Les deux produits, réglages : volume maximum, volume au démarrage.
- Bridge : entrée, preset (avec les noms donnés dans l'app Octavio), mode
  nuit, loudness, mode spatial, calibration acoustique, format de l'entrée
  optique, preset au démarrage et par entrée ; algorithme spatial ajouté dès
  que le produit propose THX.
- Types génériques Jeedom (MEDIA_*, VOLUME, SET_VOLUME) pour les applications
  mobiles et les assistants.

Documentation utilisateur : `docs/fr_FR/index.md`. Basé sur le plugin modèle
officiel de Jeedom (GPL).

Testé avec Jeedom 4.6.2 (image Docker `jeedom/jeedom:4.5-bookworm`) contre un
vrai Bridge : création de l'équipement, toutes les commandes, reprise d'un
changement fait hors de Jeedom.
