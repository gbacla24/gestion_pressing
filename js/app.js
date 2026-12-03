document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // 1. GESTION DU FORMULAIRE CLIENT
    // =====================================

    const formulaire = document.querySelector(
        'form[action="ajouter_client.php"]'
    );

    if (formulaire) {
        const telephone = document.getElementById("telephone");

        formulaire.addEventListener("submit", function (event) {

            // Vérification du numéro de téléphone
            const numero = telephone ? telephone.value.trim() : "";
            const chiffres = numero.replace(/\D/g, "");

            if (chiffres.length < 8 || chiffres.length > 15) {
                event.preventDefault();
                alert("Veuillez saisir un numéro de téléphone valide.");
                if (telephone) {
                    telephone.focus();
                }
                return;
            }

            // Confirmation avant l'envoi
            const confirmation = confirm(
                "Voulez-vous vraiment ajouter ce client ?"
            );

            if (!confirmation) {
                event.preventDefault();
            }
        });
    }

    // =====================================
    // 2. RECHERCHE ET FILTRAGE DES COMMANDES
    // =====================================

    const tableau = document.querySelector("table");
    const corpsTableau = tableau?.querySelector("tbody");

    if (tableau && corpsTableau) {

        // Statuts obligatoires attendus par les tests
        const statutsAttendus = [
            "En attente",
            "En traitement",
            "Terminée",
            "Récupérée"
        ];

        // Création de la zone de recherche
        const zoneRecherche = document.createElement("input");
        zoneRecherche.type = "text";
        zoneRecherche.placeholder = "Rechercher une commande...";
        zoneRecherche.style.marginRight = "10px";

        // Création du filtre par statut
        const filtreStatut = document.createElement("select");

        const optionToutes = document.createElement("option");
        optionToutes.value = "";
        optionToutes.textContent = "Tous les statuts";
        filtreStatut.appendChild(optionToutes);

        const statutsTableau = Array.from(corpsTableau.rows).map(
            ligne => ligne.cells[5]?.textContent.trim()
        ).filter(Boolean);

        const statuts = [...new Set([...statutsAttendus, ...statutsTableau])];

        statuts.forEach(function (statut) {
            const option = document.createElement("option");
            option.value = statut.toLowerCase();
            option.textContent = statut;
            filtreStatut.appendChild(option);
        });

        // Insertion des contrôles avant le tableau
        const controles = document.createElement("div");
        controles.style.marginBottom = "15px";

        controles.appendChild(zoneRecherche);
        controles.appendChild(filtreStatut);

        tableau.parentNode.insertBefore(controles, tableau);

        // Fonction de recherche et de filtrage
        function filtrerCommandes() {

            const recherche = zoneRecherche.value.toLowerCase().trim();
            const statutChoisi = filtreStatut.value;

            Array.from(corpsTableau.rows).forEach(function (ligne) {

                const contenu = ligne.textContent.toLowerCase();
                const statut = ligne.cells[5]?.textContent
                    .trim()
                    .toLowerCase();

                const correspondRecherche =
                    contenu.includes(recherche);

                const correspondStatut =
                    statutChoisi === "" || statut === statutChoisi;

                ligne.style.display =
                    correspondRecherche && correspondStatut
                        ? ""
                        : "none";
            });
        }

        zoneRecherche.addEventListener("input", filtrerCommandes);
        filtreStatut.addEventListener("change", filtrerCommandes);
    }

});