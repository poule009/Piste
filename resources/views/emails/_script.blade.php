{{--
    L'écran d'écriture (§3.4, §3.6).

    Deux comportements, et rien d'autre :

    1. RECALCUL DU `mailto:` à chaque frappe. Le serveur a rendu le lien de
       départ dans le href ; sans ce recalcul, retoucher le sujet ou le message
       n'aurait aucun effet sur ce qui s'ouvre. encodeURIComponent applique la
       même règle que le rawurlencode du service : les sauts de ligne passent en
       %0A et les accents en UTF-8 percent-encodé.

    2. ENREGISTREMENT DU MODÈLE en arrière-plan quand la case est cochée. Cocher
       ne doit pas quitter l'écran — le mail n'est pas encore parti. Le nom est
       repris du sujet, tronqué à la longueur que la validation accepte ; le
       texte part TEL QU'ÉCRIT, sans tentative de re-généraliser « Fatou Ndiaye »
       en {interlocuteur} (choix documenté, §3.4).

    L'échec n'est pas silencieux ici, contrairement à la vérification de doublon :
    croire qu'un modèle est enregistré alors qu'il ne l'est pas, c'est le
    retrouver perdu le soir venu. La case est donc décochée et l'erreur affichée.
--}}
<script>
    document.addEventListener('alpine:init', function () {
        Alpine.data('ecritureEmail', function (config) {
            return {
                sujet: config.sujet,
                corps: config.corps,
                consigne: false,
                modeleEnregistre: false,
                erreurModele: '',

                get mailto() {
                    return 'mailto:' + config.destinataire
                        + '?subject=' + encodeURIComponent(this.sujet)
                        + '&body=' + encodeURIComponent(this.corps);
                },

                enregistrerModele(evenement) {
                    if (!evenement.target.checked) {
                        return;
                    }

                    this.erreurModele = '';

                    fetch(config.urlModeles, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            nom: this.sujet.slice(0, 120),
                            sujet: this.sujet,
                            corps: this.corps,
                        }),
                    })
                        .then((r) => (r.ok ? r.json() : Promise.reject(r)))
                        .then(() => { this.modeleEnregistre = true; })
                        .catch(() => {
                            evenement.target.checked = false;
                            this.erreurModele = 'Le modèle n\'a pas pu être enregistré. Complétez le sujet et le message, puis réessayez.';
                        });
                },
            };
        });
    });
</script>
