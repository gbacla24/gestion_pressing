<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/* =====================  Stockage JSON  ===================== */

function lire_json(string $fichier): array
{
    if (!file_exists($fichier)) {
        ecrire_json($fichier, []);
        return [];
    }
    $contenu = file_get_contents($fichier);
    $data = json_decode($contenu === false ? '' : $contenu, true);
    return is_array($data) ? $data : [];
}

function ecrire_json(string $fichier, array $data): bool
{
    $dossier = dirname($fichier);
    if (!is_dir($dossier)) {
        mkdir($dossier, 0775, true);
    }
    $json = json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return file_put_contents($fichier, $json, LOCK_EX) !== false;
}

function prochain_id(array $liste): int
{
    $max = 0;
    foreach ($liste as $e) {
        $max = max($max, (int)($e['id'] ?? 0));
    }
    return $max + 1;
}

function trouver_index(array $liste, int $id): ?int
{
    foreach ($liste as $i => $e) {
        if ((int)$e['id'] === $id) {
            return $i;
        }
    }
    return null;
}

/* =====================  Résultats & utilitaires  ===================== */

function res_ok(string $message, $data = null, int $code = 200): array
{
    return ['succes' => true, 'message' => $message, 'data' => $data, 'erreurs' => [], 'code' => $code];
}

function res_erreur(string $message, int $code = 400, array $erreurs = []): array
{
    return ['succes' => false, 'message' => $message, 'data' => null, 'erreurs' => $erreurs, 'code' => $code];
}

function nettoyer($valeur): string
{
    return is_scalar($valeur) ? trim(strip_tags((string)$valeur)) : '';
}

function maintenant(): string
{
    return date('Y-m-d H:i:s');
}

/* =====================  Entrées / sorties HTTP  ===================== */

// Fusionne GET, POST et corps JSON (fetch avec Content-Type: application/json)
function lire_entree(): array
{
    $in = $_POST;
    $brut = file_get_contents('php://input');
    if ($brut !== false && $brut !== '' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $json = json_decode($brut, true);
        if (is_array($json)) {
            $in = array_merge($in, $json);
        }
    }
    return array_merge($_GET, $in);
}

function exiger_methode(string $methode): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $methode) {
        header('Allow: ' . $methode);
        repondre(res_erreur("Méthode non autorisée (utiliser $methode).", 405));
    }
}

function redirection_sure(string $url): bool
{
    return (bool)preg_match('#^(?!//)[\w./-]+(\?[\w=&%.-]*)?$#', $url);
}

// Répond en JSON, ou redirige si le formulaire HTML a envoyé un champ "redirect"
function repondre(array $res, array $in = []): void
{
    $redir = $in['redirect'] ?? null;
    if (is_string($redir) && redirection_sure($redir)) {
        $sep = strpos($redir, '?') === false ? '?' : '&';
        $cle = $res['succes'] ? 'succes' : 'erreur';
        header('Location: ' . $redir . $sep . $cle . '=' . rawurlencode($res['message']));
        exit;
    }
    $code = $res['code'];
    unset($res['code']);
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =====================  CLIENTS  ===================== */

function chiffres_telephone(string $tel): string
{
    return preg_replace('/\D/', '', $tel) ?? '';
}

function client_valider(array $in, array $existant = []): array
{
    $c = $existant;
    foreach (['nom', 'prenom', 'telephone', 'adresse', 'email'] as $champ) {
        if (array_key_exists($champ, $in)) {
            $c[$champ] = nettoyer($in[$champ]);
        } elseif (!isset($c[$champ])) {
            $c[$champ] = '';
        }
    }
    $erreurs = [];
    if ($c['nom'] === '') {
        $erreurs['nom'] = 'Le nom est obligatoire.';
    }
    if ($c['prenom'] === '') {
        $erreurs['prenom'] = 'Le prénom est obligatoire.';
    }
    $n = strlen(chiffres_telephone($c['telephone']));
    if ($c['telephone'] === '') {
        $erreurs['telephone'] = 'Le téléphone est obligatoire.';
    } elseif (!preg_match('/^[0-9 +().-]+$/', $c['telephone']) || $n < 8 || $n > 15) {
        $erreurs['telephone'] = 'Numéro de téléphone invalide (8 à 15 chiffres).';
    }
    if ($c['email'] !== '' && !filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse email invalide.';
    }
    return [$c, $erreurs];
}

function client_telephone_existe(array $clients, string $tel, ?int $ignorerId = null): bool
{
    $cible = chiffres_telephone($tel);
    foreach ($clients as $cl) {
        if ($ignorerId !== null && (int)$cl['id'] === $ignorerId) {
            continue;
        }
        if (chiffres_telephone($cl['telephone']) === $cible) {
            return true;
        }
    }
    return false;
}

function client_lister(array $filtres = []): array
{
    $clients = lire_json(FICHIER_CLIENTS);
    $q = mb_strtolower(nettoyer($filtres['q'] ?? ''));
    if ($q !== '') {
        $clients = array_values(array_filter($clients, function ($c) use ($q) {
            $texte = mb_strtolower($c['nom'] . ' ' . $c['prenom'] . ' ' . $c['telephone'] . ' ' . $c['email']);
            return strpos($texte, $q) !== false;
        }));
    }
    return res_ok(count($clients) . ' client(s) trouvé(s).', $clients);
}

function client_trouver(int $id): array
{
    $clients = lire_json(FICHIER_CLIENTS);
    $i = trouver_index($clients, $id);
    return $i === null ? res_erreur('Client introuvable.', 404) : res_ok('Client trouvé.', $clients[$i]);
}

function client_ajouter(array $in): array
{
    [$c, $erreurs] = client_valider($in);
    if ($erreurs) {
        return res_erreur('Données invalides.', 422, $erreurs);
    }
    $clients = lire_json(FICHIER_CLIENTS);
    if (client_telephone_existe($clients, $c['telephone'])) {
        return res_erreur('Un client avec ce téléphone existe déjà.', 409, ['telephone' => 'Déjà utilisé.']);
    }
    $c['id'] = prochain_id($clients);
    $c['date_creation'] = maintenant();
    $clients[] = $c;
    if (!ecrire_json(FICHIER_CLIENTS, $clients)) {
        return res_erreur("Échec de l'enregistrement.", 500);
    }
    return res_ok('Client ajouté.', $c, 201);
}

function client_modifier(array $in): array
{
    $id = (int)($in['id'] ?? 0);
    $clients = lire_json(FICHIER_CLIENTS);
    $i = trouver_index($clients, $id);
    if ($i === null) {
        return res_erreur('Client introuvable.', 404);
    }
    [$c, $erreurs] = client_valider($in, $clients[$i]);
    if ($erreurs) {
        return res_erreur('Données invalides.', 422, $erreurs);
    }
    if (client_telephone_existe($clients, $c['telephone'], $id)) {
        return res_erreur('Un autre client a déjà ce téléphone.', 409, ['telephone' => 'Déjà utilisé.']);
    }
    $c['date_modification'] = maintenant();
    $clients[$i] = $c;
    if (!ecrire_json(FICHIER_CLIENTS, $clients)) {
        return res_erreur("Échec de l'enregistrement.", 500);
    }
    return res_ok('Client modifié.', $c);
}

function client_supprimer(array $in): array
{
    $id = (int)($in['id'] ?? 0);
    $clients = lire_json(FICHIER_CLIENTS);
    $i = trouver_index($clients, $id);
    if ($i === null) {
        return res_erreur('Client introuvable.', 404);
    }
    foreach (lire_json(FICHIER_COMMANDES) as $cmd) {
        if ((int)$cmd['client_id'] === $id && $cmd['statut'] !== 'recuperee') {
            return res_erreur('Suppression impossible : ce client a des commandes en cours.', 409);
        }
    }
    $supprime = $clients[$i];
    array_splice($clients, $i, 1);
    if (!ecrire_json(FICHIER_CLIENTS, $clients)) {
        return res_erreur('Échec de la suppression.', 500);
    }
    return res_ok('Client supprimé.', $supprime);
}

/* =====================  COMMANDES  ===================== */

function articles_valider($articles, array &$erreurs): array
{
    if (is_string($articles)) {            // articles envoyés en chaîne JSON
        $articles = json_decode($articles, true);
    }
    if (!is_array($articles) || count($articles) === 0) {
        $erreurs['articles'] = 'Au moins un article est requis.';
        return [];
    }
    $propres = [];
    foreach (array_values($articles) as $i => $a) {
        $n = $i + 1;
        if (!is_array($a)) {
            $erreurs["article_$n"] = 'Article invalide.';
            continue;
        }
        $type = nettoyer($a['type'] ?? '');
        $qte = filter_var($a['quantite'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $prix = $a['prix_unitaire'] ?? null;
        if ($type === '') {
            $erreurs["article_$n"] = "Article $n : type obligatoire.";
        } elseif ($qte === false) {
            $erreurs["article_$n"] = "Article $n : quantité invalide (entier ≥ 1).";
        } elseif (!is_numeric($prix) || (float)$prix < 0) {
            $erreurs["article_$n"] = "Article $n : prix unitaire invalide.";
        } else {
            $propres[] = ['type' => $type, 'quantite' => $qte, 'prix_unitaire' => round((float)$prix, 2)];
        }
    }
    return $propres;
}

function montant_total(array $articles): float
{
    $total = 0.0;
    foreach ($articles as $a) {
        $total += $a['quantite'] * $a['prix_unitaire'];
    }
    return round($total, 2);
}

function date_valide(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function commande_enrichir(array $cmd, array $clients): array
{
    $i = trouver_index($clients, (int)$cmd['client_id']);
    if ($i !== null) {
        $cmd['client_nom'] = $clients[$i]['prenom'] . ' ' . $clients[$i]['nom'];
    }
    return $cmd;
}

function commande_lister(array $filtres = []): array
{
    $commandes = lire_json(FICHIER_COMMANDES);
    $clients = lire_json(FICHIER_CLIENTS);
    $clientId = (int)($filtres['client_id'] ?? 0);
    $statut = nettoyer($filtres['statut'] ?? '');
    $liste = [];
    foreach ($commandes as $cmd) {
        if ($clientId && (int)$cmd['client_id'] !== $clientId) {
            continue;
        }
        if ($statut !== '' && $cmd['statut'] !== $statut) {
            continue;
        }
        $liste[] = commande_enrichir($cmd, $clients);
    }
    return res_ok(count($liste) . ' commande(s) trouvée(s).', $liste);
}

function commande_trouver(int $id): array
{
    $commandes = lire_json(FICHIER_COMMANDES);
    $i = trouver_index($commandes, $id);
    if ($i === null) {
        return res_erreur('Commande introuvable.', 404);
    }
    return res_ok('Commande trouvée.', commande_enrichir($commandes[$i], lire_json(FICHIER_CLIENTS)));
}

function commande_ajouter(array $in): array
{
    $erreurs = [];
    $clientId = (int)($in['client_id'] ?? 0);
    $clients = lire_json(FICHIER_CLIENTS);
    $ic = trouver_index($clients, $clientId);
    if ($ic === null) {
        $erreurs['client_id'] = 'Client introuvable.';
    }
    $articles = articles_valider($in['articles'] ?? null, $erreurs);

    $service = nettoyer($in['service'] ?? 'lavage') ?: 'lavage';
    if (!in_array($service, SERVICES, true)) {
        $erreurs['service'] = 'Service invalide (' . implode(', ', SERVICES) . ').';
    }
    $retrait = nettoyer($in['date_retrait_prevue'] ?? '');
    if ($retrait !== '' && (!date_valide($retrait) || $retrait < date('Y-m-d'))) {
        $erreurs['date_retrait_prevue'] = 'Date invalide ou dans le passé (format AAAA-MM-JJ).';
    }
    if ($erreurs) {
        return res_erreur('Données invalides.', 422, $erreurs);
    }

    $commandes = lire_json(FICHIER_COMMANDES);
    $now = maintenant();
    $cmd = [
        'id'                  => prochain_id($commandes),
        'client_id'           => $clientId,
        'client_nom'          => $clients[$ic]['prenom'] . ' ' . $clients[$ic]['nom'],
        'service'             => $service,
        'articles'            => $articles,
        'montant'             => montant_total($articles),
        'statut'              => 'en_attente',
        'date_depot'          => $now,
        'date_retrait_prevue' => $retrait,
        'notes'               => nettoyer($in['notes'] ?? ''),
        'historique'          => [['statut' => 'en_attente', 'date' => $now]],
    ];
    $commandes[] = $cmd;
    if (!ecrire_json(FICHIER_COMMANDES, $commandes)) {
        return res_erreur("Échec de l'enregistrement.", 500);
    }
    return res_ok('Commande ajoutée.', $cmd, 201);
}

function commande_modifier(array $in): array
{
    $id = (int)($in['id'] ?? 0);
    $commandes = lire_json(FICHIER_COMMANDES);
    $i = trouver_index($commandes, $id);
    if ($i === null) {
        return res_erreur('Commande introuvable.', 404);
    }
    $cmd = $commandes[$i];
    if ($cmd['statut'] === 'recuperee') {
        return res_erreur('Une commande déjà récupérée ne peut plus être modifiée.', 409);
    }

    $erreurs = [];
    if (isset($in['client_id']) && (int)$in['client_id'] !== (int)$cmd['client_id']) {
        $clients = lire_json(FICHIER_CLIENTS);
        $ic = trouver_index($clients, (int)$in['client_id']);
        if ($ic === null) {
            $erreurs['client_id'] = 'Client introuvable.';
        } else {
            $cmd['client_id'] = (int)$in['client_id'];
            $cmd['client_nom'] = $clients[$ic]['prenom'] . ' ' . $clients[$ic]['nom'];
        }
    }
    if (array_key_exists('articles', $in)) {
        $articles = articles_valider($in['articles'], $erreurs);
        if (!$erreurs) {
            $cmd['articles'] = $articles;
            $cmd['montant'] = montant_total($articles);
        }
    }
    if (isset($in['service'])) {
        $s = nettoyer($in['service']);
        if (!in_array($s, SERVICES, true)) {
            $erreurs['service'] = 'Service invalide (' . implode(', ', SERVICES) . ').';
        } else {
            $cmd['service'] = $s;
        }
    }
    if (array_key_exists('date_retrait_prevue', $in)) {
        $d = nettoyer($in['date_retrait_prevue']);
        if ($d !== '' && !date_valide($d)) {
            $erreurs['date_retrait_prevue'] = 'Date invalide (format AAAA-MM-JJ).';
        } else {
            $cmd['date_retrait_prevue'] = $d;
        }
    }
    if (array_key_exists('notes', $in)) {
        $cmd['notes'] = nettoyer($in['notes']);
    }
    if ($erreurs) {
        return res_erreur('Données invalides.', 422, $erreurs);
    }

    $cmd['date_modification'] = maintenant();
    $commandes[$i] = $cmd;
    if (!ecrire_json(FICHIER_COMMANDES, $commandes)) {
        return res_erreur("Échec de l'enregistrement.", 500);
    }
    return res_ok('Commande modifiée.', $cmd);
}

function commande_changer_statut(array $in): array
{
    $id = (int)($in['id'] ?? 0);
    $nouveau = nettoyer($in['statut'] ?? '');
    if (!in_array($nouveau, STATUTS, true)) {
        return res_erreur('Statut invalide (' . implode(', ', STATUTS) . ').', 422, ['statut' => 'Invalide.']);
    }
    $commandes = lire_json(FICHIER_COMMANDES);
    $i = trouver_index($commandes, $id);
    if ($i === null) {
        return res_erreur('Commande introuvable.', 404);
    }
    $actuel = $commandes[$i]['statut'];
    if (!in_array($nouveau, TRANSITIONS[$actuel], true)) {
        $permis = TRANSITIONS[$actuel] ? implode(', ', array_map(fn($x) => LIBELLES[$x], TRANSITIONS[$actuel])) : 'aucun';
        return res_erreur('Passage de « ' . LIBELLES[$actuel] . ' » à « ' . LIBELLES[$nouveau] . " » impossible (autorisé : $permis).", 409);
    }
    $now = maintenant();
    $commandes[$i]['statut'] = $nouveau;
    $commandes[$i]['historique'][] = ['statut' => $nouveau, 'date' => $now];
    if ($nouveau === 'recuperee') {
        $commandes[$i]['date_recuperation'] = $now;
    }
    if (!ecrire_json(FICHIER_COMMANDES, $commandes)) {
        return res_erreur("Échec de l'enregistrement.", 500);
    }
    return res_ok('Statut mis à jour.', $commandes[$i]);
}

function commande_supprimer(array $in): array
{
    $id = (int)($in['id'] ?? 0);
    $commandes = lire_json(FICHIER_COMMANDES);
    $i = trouver_index($commandes, $id);
    if ($i === null) {
        return res_erreur('Commande introuvable.', 404);
    }
    $supprimee = $commandes[$i];
    array_splice($commandes, $i, 1);
    if (!ecrire_json(FICHIER_COMMANDES, $commandes)) {
        return res_erreur('Échec de la suppression.', 500);
    }
    return res_ok('Commande supprimée.', $supprimee);
}
