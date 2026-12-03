<?php
// POST : champs id, statut
require_once __DIR__ . '/fonctions.php';
exiger_methode('POST');
$in = lire_entree();
repondre(commande_changer_statut($in), $in);
