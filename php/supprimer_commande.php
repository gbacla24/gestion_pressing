<?php
// POST : champ id
require_once __DIR__ . '/fonctions.php';
exiger_methode('POST');
$in = lire_entree();
repondre(commande_supprimer($in), $in);
