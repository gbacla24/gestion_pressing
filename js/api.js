// Petit "pont" entre les pages (JavaScript) et les fichiers PHP.
// Usage dans app.js :  const res = await Api.clients.ajouter({nom:'Kouassi', prenom:'Awa', telephone:'0712345678'});
//                      if (res.succes) {...} else { alert(res.message); console.log(res.erreurs); }
const Api = (() => {
  const BASE = 'php/';

  async function requete(fichier, { methode = 'GET', donnees = null } = {}) {
    let url = BASE + fichier;
    const options = { method: methode, headers: {} };
    if (methode === 'GET' && donnees) {
      url += '?' + new URLSearchParams(donnees).toString();
    } else if (methode === 'POST') {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(donnees || {});
    }
    try {
      const reponse = await fetch(url, options);
      return await reponse.json();           // { succes, message, data, erreurs }
    } catch (e) {
      return { succes: false, message: 'Serveur injoignable ou réponse invalide.', data: null, erreurs: {} };
    }
  }
  const get = (f, d) => requete(f, { methode: 'GET', donnees: d });
  const post = (f, d) => requete(f, { methode: 'POST', donnees: d });

  return {
    LIBELLES: { en_attente: 'En attente', en_traitement: 'En traitement', terminee: 'Terminée', recuperee: 'Récupérée' },
    clients: {
      lister: (q) => get('clients.php', q ? { q } : null),
      trouver: (id) => get('clients.php', { id }),
      ajouter: (c) => post('ajouter_client.php', c),
      modifier: (c) => post('modifier_client.php', c),        // c doit contenir id
      supprimer: (id) => post('supprimer_client.php', { id }),
    },
    commandes: {
      lister: (filtres) => get('commandes.php', filtres || null),   // ex. {client_id:1, statut:'en_attente'}
      trouver: (id) => get('commandes.php', { id }),
      ajouter: (c) => post('ajouter_commande.php', c),
      modifier: (c) => post('modifier_commande.php', c),
      supprimer: (id) => post('supprimer_commande.php', { id }),
      changerStatut: (id, statut) => post('changer_statut.php', { id, statut }),
    },
  };
})();
