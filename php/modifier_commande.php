<?php
// POST : id + (client_id, articles, service, date_retrait_prevue, notes)
require_once __DIR__ . '/fonctions.php';
exiger_methode('POST');
$in = lire_entree();
repondre(commande_modifier($in), $in);
