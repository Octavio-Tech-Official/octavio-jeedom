# Plugin Octavio

Pilotage local de l'Octavio Bridge et de l'Octavio StreamG2, sans cloud.

## Configuration

1. Donnez une réservation DHCP au produit.
2. Ajoutez un équipement, renseignez l'adresse IP du produit et sauvegardez :
   le plugin reconnaît le modèle et crée les commandes.
3. Mot de passe : seulement s'il a été activé dans l'app Octavio (Réglages
   avancés, Domotique).
4. Vérifiez que le démon du plugin est démarré (page du plugin) : il relit
   l'état de chaque produit toutes les secondes.

## Commandes

- Les deux produits : marche/veille, volume (réglage, +, -), muet, lecture,
  pause, suivant, précédent, titre, artiste, album, état du produit.
- Bridge : entrée, preset (avec les noms donnés dans l'app Octavio), mode
  nuit, loudness, mode spatial.

L'info Entrée affiche le nom de l'entrée (Optique, RCA 1, RCA 2, USB-C,
Streaming). L'info Preset affiche le nom du preset, ou « Réglages modifiés »
quand aucun preset enregistré n'est actif ; les noms sont relus chaque minute.

En veille, le produit refuse le volume, le muet et les réglages sonores ; le
choix d'une entrée ou d'un preset l'allume.
