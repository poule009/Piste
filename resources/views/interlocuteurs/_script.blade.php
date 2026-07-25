{{--
    Vérification de l'email d'un interlocuteur à la sortie du champ (§3.2).
    AVERTISSEMENT seul : l'email n'empêche jamais l'enregistrement — la même
    personne gère parfois plusieurs officines. Échec réseau silencieux.
--}}
<script>
    document.addEventListener('alpine:init', function () {
        Alpine.data('interlocuteurEmail', function (config) {
            return {
                existe: false,

                verifierEmail(valeur) {
                    if (!valeur || !valeur.trim()) {
                        this.existe = false;
                        return;
                    }
                    fetch(config.urlVerif, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': config.csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            champ: 'email',
                            valeur: valeur,
                            interlocuteur_id: config.interlocuteurId || null,
                        }),
                    })
                        .then((r) => (r.ok ? r.json() : Promise.reject()))
                        .then((data) => { this.existe = !!data.existe; })
                        .catch(() => { /* échec silencieux : n'empêche jamais l'enregistrement */ });
                },
            };
        });
    });
</script>
