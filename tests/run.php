<?php

$pages    = ['index.html', 'clients.html', 'commandes.html'];
$autres   = ['css/style.css', 'js/app.js', 'README.md', 'Dockerfile'];
$statuts  = ['En attente', 'En traitement', 'Terminée', 'Récupérée'];


$racine = dirname(__DIR__);
$total  = 0;
$echecs = 0;

function verifier($nom, $condition)
{
    global $total, $echecs;
    $total++;
    if ($condition) {
        echo "[OK]    $nom\n";
    } else {
        echo "[ECHEC] $nom\n";
        $echecs++;
    }
}

function lireFichier($chemin)
{
    return file_exists($chemin) ? file_get_contents($chemin) : '';
}

function contient($texte, $morceau)
{
    return strpos($texte, $morceau) !== false;
}
 
echo "== Fichiers obligatoires ==\n";
foreach (array_merge($pages, $autres) as $f) {
    verifier("Le fichier $f existe", file_exists($racine . '/' . $f));
}

echo "\n== Liaison CSS / JS ==\n";
foreach ($pages as $page) {
    $html = lireFichier($racine . '/' . $page);
    verifier("$page relie css/style.css", contient($html, 'css/style.css'));
    verifier("$page relie js/app.js", contient($html, 'js/app.js'));
}

echo "\n== Contenu de app.js ==\n";
$js = lireFichier($racine . '/js/app.js');
verifier('app.js écoute les événements (addEventListener)', contient($js, 'addEventListener'));
foreach ($statuts as $statut) {
    verifier("app.js contient le statut « $statut »", contient($js, $statut));
}

echo "\n== Syntaxe PHP ==\n";
$fichiersPhp = array_merge(glob($racine . '/*.php') ?: [], glob($racine . '/tests/*.php') ?: []);
foreach ($fichiersPhp as $fichier) {
    $sortie = [];
    $code   = 0;
    exec('php -l ' . escapeshellarg($fichier) . ' 2>&1', $sortie, $code);
    verifier('Syntaxe valide : ' . basename($fichier), $code === 0);
}

echo "\n$total tests, $echecs échec(s)\n";
exit($echecs > 0 ? 1 : 0);