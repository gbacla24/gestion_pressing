<?php
// GET : liste (?q=recherche) ou un client (?id=1)
require_once __DIR__ . '/fonctions.php';
exiger_methode('GET');
$in = lire_entree();
repondre(isset($in['id']) ? client_trouver((int)$in['id']) : client_lister($in), $in);
