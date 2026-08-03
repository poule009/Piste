@props([
    'titre',              // « En retard », « Rendez-vous », « À faire aujourd'hui »
    'relances',           // Collection<Tache>, déjà triée par le contrôleur
    'ton' => 'rappel',    // retard | rdv | rappel
    'cartes' => '',       // classes du conteneur de cartes (grille desktop, §2.3)
])

{{--
    Un groupe de Ma journée : titre, compteur, puis les cartes (§3.1).

    Un groupe VIDE n'affiche rien — ni son titre, ni un « 0 ». Une journée sans
    retard ne doit pas montrer une rubrique « En retard » à zéro : ce serait
    donner à un bon état l'allure d'un manque. Cette règle vaut aussi pour la
    disposition desktop de la Phase 12 : pas de bandeau de retards sans retard,
    pas de colonne vide en face d'une colonne pleine.

    L'écran hôte habille le groupe (bandeau rouge doux, position en grille) par
    les attributs, et dispose ses cartes par `cartes` : le groupe ne sait rien de
    la largeur de la fenêtre, il sait afficher des relances.
--}}
@if ($relances->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'mb-5']) }}>
        <div class="mb-2.5 flex items-center gap-2">
            <h3 class="text-[13px] font-semibold uppercase tracking-[0.05em] {{ $ton === 'retard' ? 'text-rouge' : 'text-taupe' }}">
                {{ $titre }}
            </h3>
            <span class="font-mono text-[13px] text-taupe-clair">{{ $relances->count() }}</span>
        </div>

        <div class="{{ $cartes }}">
            @foreach ($relances as $relance)
                <x-carte-relance :relance="$relance" :ton="$ton" />
            @endforeach
        </div>
    </section>
@endif
