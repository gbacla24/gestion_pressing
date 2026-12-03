<?php
// POST : client_id, articles[{type,quantite,prix_unitaire}], service, date_retrait_prevue, notes
require_once __DIR__ . '/fonctions.php';
exiger_methode('POST');
$in = lire_entree();
repondre(commande_ajouter($in), $in);
