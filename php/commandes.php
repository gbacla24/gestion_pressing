<?php
// GET : liste (?client_id=1&statut=en_cours) ou une commande (?id=1)
require_once __DIR__ . '/fonctions.php';
exiger_methode('GET');
$in = lire_entree();
$res = isset($in['id']) ? commande_trouver((int)$in['id']) : commande_lister($in);
$res['meta'] = ['statuts' => STATUTS, 'libelles' => LIBELLES, 'services' => SERVICES, 'transitions' => TRANSITIONS];
repondre($res, $in);
