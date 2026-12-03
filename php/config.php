<?php
declare(strict_types=1);

// Dossier de stockage (peut être redéfini avant l'inclusion, ex. dans les tests)
if (!defined('DATA_DIR')) {
    define('DATA_DIR', __DIR__ . '/../data');
}
define('FICHIER_CLIENTS', DATA_DIR . '/clients.json');
define('FICHIER_COMMANDES', DATA_DIR . '/commandes.json');

date_default_timezone_set('Africa/Abidjan');

// Les 4 statuts d'une commande (valeur technique => texte affiché)
const LIBELLES = [
    'en_attente'    => 'En attente',
    'en_traitement' => 'En traitement',
    'terminee'      => 'Terminée',
    'recuperee'     => 'Récupérée',
];
const STATUTS = ['en_attente', 'en_traitement', 'terminee', 'recuperee'];

// Transitions autorisées : statut actuel => statut suivant possible (on avance, on ne recule pas)
const TRANSITIONS = [
    'en_attente'    => ['en_traitement'],
    'en_traitement' => ['terminee'],
    'terminee'      => ['recuperee'],
    'recuperee'     => [],
];

const SERVICES = ['lavage', 'repassage', 'lavage_repassage', 'nettoyage_sec'];
