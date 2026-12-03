<?php
// Lancer :  php tests/test.php
// Les tests "logique" utilisent un dossier temporaire : ils ne touchent PAS à data/.
declare(strict_types=1);
define('DATA_DIR', sys_get_temp_dir() . '/pressing_test_' . uniqid());
$racine = dirname(__DIR__);
require_once $racine . '/php/fonctions.php';

$ok = 0; $ko = 0; $avert = 0;
function verifier(string $nom, bool $condition): void
{
    global $ok, $ko;
    if ($condition) { $ok++; echo "  OK      $nom\n"; } else { $ko++; echo "  ECHEC   $nom\n"; }
}
function avertir(string $nom): void
{
    global $avert;
    $avert++;
    echo "  ABSENT  $nom (fourni par un autre membre de l'équipe ?)\n";
}

echo "== 1. Présence des fichiers ==\n";
$obligatoires = ['run.php', 'tests/test.php', 'data/clients.json', 'data/commandes.json',
    'php/config.php', 'php/fonctions.php', 'php/clients.php', 'php/ajouter_client.php', 'php/modifier_client.php',
    'php/supprimer_client.php', 'php/commandes.php', 'php/ajouter_commande.php', 'php/modifier_commande.php',
    'php/supprimer_commande.php', 'php/changer_statut.php'];
foreach ($obligatoires as $f) {
    verifier("fichier $f", file_exists("$racine/$f"));
}
foreach (['index.html', 'clients.html', 'commandes.html', 'css/style.css', 'js/app.js'] as $f) {
    if (file_exists("$racine/$f")) { verifier("fichier $f", true); } else { avertir($f); }
}

echo "== 2. Syntaxe PHP ==\n";
foreach (array_merge(glob("$racine/php/*.php"), glob("$racine/tests/*.php"), glob("$racine/*.php")) as $f) {
    try {
        token_get_all((string)file_get_contents($f), TOKEN_PARSE);
        verifier('syntaxe ' . basename($f), true);
    } catch (ParseError $e) {
        verifier('syntaxe ' . basename($f) . ' (ligne ' . $e->getLine() . ' : ' . $e->getMessage() . ')', false);
    }
}

echo "== 3. Clients ==\n";
$r = client_ajouter(['nom' => 'Kouassi', 'prenom' => 'Awa', 'telephone' => '+225 07 12 34 56 78', 'email' => 'awa@mail.ci']);
verifier('ajout client valide (201)', $r['succes'] && $r['code'] === 201);
$c1 = $r['data']['id'];
verifier('id auto-incrémenté', $c1 === 1);
verifier('client sans nom refusé', !client_ajouter(['prenom' => 'X', 'telephone' => '0712345678'])['succes']);
verifier('téléphone invalide refusé', isset(client_ajouter(['nom' => 'A', 'prenom' => 'B', 'telephone' => '12'])['erreurs']['telephone']));
verifier('email invalide refusé', isset(client_ajouter(['nom' => 'A', 'prenom' => 'B', 'telephone' => '0102030405', 'email' => 'nope'])['erreurs']['email']));
verifier('doublon téléphone refusé (409)', client_ajouter(['nom' => 'Z', 'prenom' => 'Z', 'telephone' => '+225 07 12 34 56 78'])['code'] === 409);
$c2 = client_ajouter(['nom' => 'Traoré', 'prenom' => 'Ibrahim', 'telephone' => '0102030405'])['data']['id'];
verifier('recherche par nom', count(client_lister(['q' => 'traoré'])['data']) === 1);
verifier('liste complète (2 clients)', count(client_lister()['data']) === 2);
verifier('modification client', client_modifier(['id' => $c1, 'adresse' => 'Cocody'])['data']['adresse'] === 'Cocody');
verifier('modification garde les autres champs', client_trouver($c1)['data']['nom'] === 'Kouassi');
verifier('modification client inexistant (404)', client_modifier(['id' => 99, 'nom' => 'X'])['code'] === 404);
verifier('trouver client inexistant (404)', client_trouver(99)['code'] === 404);

echo "== 4. Commandes ==\n";
$articles = [['type' => 'chemise', 'quantite' => 3, 'prix_unitaire' => 500], ['type' => 'pantalon', 'quantite' => 2, 'prix_unitaire' => 750]];
$r = commande_ajouter(['client_id' => $c1, 'articles' => $articles, 'service' => 'lavage_repassage']);
verifier('ajout commande (201)', $r['succes'] && $r['code'] === 201);
$cm1 = $r['data']['id'];
verifier('montant calculé = 3000', $r['data']['montant'] === 3000.0);
verifier('statut initial = en_attente', $r['data']['statut'] === 'en_attente');
verifier('articles en chaîne JSON acceptés', commande_ajouter(['client_id' => $c2, 'articles' => json_encode($articles)])['succes']);
verifier('client inexistant refusé', isset(commande_ajouter(['client_id' => 99, 'articles' => $articles])['erreurs']['client_id']));
verifier('sans article refusé', isset(commande_ajouter(['client_id' => $c1])['erreurs']['articles']));
verifier('quantité invalide refusée', !commande_ajouter(['client_id' => $c1, 'articles' => [['type' => 'robe', 'quantite' => 0, 'prix_unitaire' => 100]]])['succes']);
verifier('service invalide refusé', isset(commande_ajouter(['client_id' => $c1, 'articles' => $articles, 'service' => 'magie'])['erreurs']['service']));
verifier('date passée refusée', isset(commande_ajouter(['client_id' => $c1, 'articles' => $articles, 'date_retrait_prevue' => '2020-01-01'])['erreurs']['date_retrait_prevue']));
verifier('filtre par client', count(commande_lister(['client_id' => $c1])['data']) === 1);
verifier('commande enrichie du nom client', commande_trouver($cm1)['data']['client_nom'] === 'Awa Kouassi');
$r = commande_modifier(['id' => $cm1, 'articles' => [['type' => 'costume', 'quantite' => 1, 'prix_unitaire' => 2500]], 'notes' => 'Fragile']);
verifier('modification commande + montant recalculé', $r['succes'] && $r['data']['montant'] === 2500.0 && $r['data']['notes'] === 'Fragile');

echo "== 5. Statuts ==\n";
verifier('statut inconnu refusé (422)', commande_changer_statut(['id' => $cm1, 'statut' => 'foo'])['code'] === 422);
verifier('saut en_attente → terminee refusé (409)', commande_changer_statut(['id' => $cm1, 'statut' => 'terminee'])['code'] === 409);
verifier('en_attente → en_traitement', commande_changer_statut(['id' => $cm1, 'statut' => 'en_traitement'])['succes']);
verifier('client avec commande non récupérée : suppression refusée', client_supprimer(['id' => $c1])['code'] === 409);
verifier('en_traitement → terminee', commande_changer_statut(['id' => $cm1, 'statut' => 'terminee'])['succes']);
verifier('retour en arrière refusé', commande_changer_statut(['id' => $cm1, 'statut' => 'en_traitement'])['code'] === 409);
$r = commande_changer_statut(['id' => $cm1, 'statut' => 'recuperee']);
verifier('terminee → recuperee + date_recuperation', $r['succes'] && isset($r['data']['date_recuperation']));
verifier('historique complet (4 entrées)', count($r['data']['historique']) === 4);
verifier('commande récupérée non modifiable', commande_modifier(['id' => $cm1, 'notes' => 'x'])['code'] === 409);
verifier('récupérée → en_attente refusé', commande_changer_statut(['id' => $cm1, 'statut' => 'en_attente'])['code'] === 409);

echo "== 6. Suppressions ==\n";
$cm3 = commande_ajouter(['client_id' => $c2, 'articles' => $articles])['data']['id'];
verifier('suppression commande', commande_supprimer(['id' => $cm3])['succes']);
verifier('commande supprimée introuvable (404)', commande_trouver($cm3)['code'] === 404);
verifier('suppression client (commandes toutes récupérées)', client_supprimer(['id' => $c1])['succes']);
verifier('la commande garde le nom du client supprimé', commande_trouver($cm1)['data']['client_nom'] === 'Awa Kouassi');
verifier('client supprimé introuvable (404)', client_trouver($c1)['code'] === 404);

echo "== 7. Persistance (données gardées dans les fichiers) ==\n";
$clientsFichier = json_decode((string)file_get_contents(FICHIER_CLIENTS), true);
$commandesFichier = json_decode((string)file_get_contents(FICHIER_COMMANDES), true);
verifier('clients.json relu = données enregistrées', is_array($clientsFichier) && count($clientsFichier) === 1 && $clientsFichier[0]['nom'] === 'Traoré');
verifier('commandes.json relu = données enregistrées', is_array($commandesFichier) && count($commandesFichier) === 2);
file_put_contents(FICHIER_CLIENTS, '{{corrompu');
verifier('fichier corrompu → liste vide, pas de plantage', client_lister()['data'] === []);

array_map('unlink', glob(DATA_DIR . '/*.json'));
rmdir(DATA_DIR);

echo "== 8. Échanges HTTP (seulement si le serveur tourne : php -S localhost:8000) ==\n";
$base = getenv('PRESSING_URL') ?: 'http://localhost:8000';
$ctx = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);
$rep = @file_get_contents($base . '/php/clients.php', false, $ctx);
if ($rep === false) {
    echo "  IGNORE  serveur non joignable sur $base (lance d'abord : php -S localhost:8000)\n";
} else {
    $j = json_decode($rep, true);
    verifier('GET clients.php renvoie du JSON {succes, data}', is_array($j) && isset($j['succes'], $j['data']));
    $ctxPost = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 2, 'ignore_errors' => true,
        'header' => "Content-Type: application/json\r\n", 'content' => json_encode(['nom' => ''])]]);
    $j2 = json_decode((string)@file_get_contents($base . '/php/ajouter_client.php', false, $ctxPost), true);
    verifier('POST JSON invalide → 422 avec erreurs (rien n\'est écrit)', is_array($j2) && $j2['succes'] === false && isset($j2['erreurs']['nom']));
    @file_get_contents($base . '/php/ajouter_client.php', false, $ctx);
    verifier('GET sur un endpoint POST → 405', isset($http_response_header[0]) && strpos($http_response_header[0], '405') !== false);
}

echo "\nRésultat : $ok réussi(s), $ko échec(s), $avert fichier(s) front absent(s)\n";
exit($ko === 0 ? 0 : 1);
