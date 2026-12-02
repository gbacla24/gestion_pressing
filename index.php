<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion de Pressing</title>
</head>
<body>
    <header>
        <h1>Gestion de Pressing</h1>
        <nav>
            <ul>
                <li><a href="#ajouter-client">Ajouter Client</a></li>
                <li><a href="#liste-commandes">Liste des Commandes</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <!-- Formulaire d'ajout de client -->
        <section id="ajouter-client">
            <h2>Ajouter un Client</h2>
            <form action="ajouter_client.php" method="POST">
                <label for="nom">Nom :</label><br />
                <input type="text" id="nom" name="nom" required /><br /><br />

                <label for="telephone">Téléphone :</label><br />
                <input type="tel" id="telephone" name="telephone" required /><br /><br />

                <label for="email">Email :</label><br />
                <input type="email" id="email" name="email" /><br /><br />

                <button type="submit">Ajouter Client</button>
            </form>
        </section>

        <!-- Liste des commandes -->
        <section id="liste-commandes">
            <h2>Liste des Commandes</h2>
            <table border="1" cellpadding="5" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID Commande</th>
                        <th>Client</th>
                        <th>Type de Vêtement</th>
                        <th>Date Dépôt</th>
                        <th>Date Livraison</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Exemple de ligne, remplacée dynamiquement avec PHP -->
                    <tr>
                        <td>001</td>
                        <td>Jean Dupont</td>
                        <td>Costume</td>
                        <td>2026-12-01</td>
                        <td>2026-12-05</td>
                        <td>En cours</td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 Pressing Inc. Tous droits réservés.</p>
    </footer>
</body>
</html>
