<?php
// POST : champs id + (nom, prenom, telephone, adresse, email)
require_once __DIR__ . '/fonctions.php';
exiger_methode('POST');
$in = lire_entree();
repondre(client_modifier($in), $in);
