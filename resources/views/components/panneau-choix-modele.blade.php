@props([
    'contact',
    'destinataire',
    'modeles',
])

{{--
    « Envoyer un email » — le choix du point de départ (maquette 2).

    Ses modèles personnels, puis l'option d'écrire librement. L'ordre compte :
    partir d'un modèle est le cas fréquent (c'est l'irritant que la phase règle :
    réécrire ses mails de suivi le soir), écrire à la main reste toujours
    possible et ferme la marche plutôt que d'ouvrir sur une page blanche.

    L'aperçu de chaque modèle montre les variables NON RÉSOLUES : à ce stade on
    reconnaît un texte, on ne le lit pas. Elles seront remplies à l'écran
    suivant.

    Le panneau est rendu OUVERT : c'est l'écran lui-même, pas une couche
    facultative — d'où l'absence d'état Alpine ici.
--}}
<div class="fixed inset-0 z-40 flex items-end bg-navy/45">
    <div class="max-h-[88%] w-full overflow-y-auto rounded-t-[20px] bg-creme px-4 pb-5 pt-2">
        <div class="mx-auto mb-4 mt-1.5 h-[5px] w-11 rounded-full bg-bord" aria-hidden="true"></div>

        <h3 class="font-title text-[21px] font-bold">Envoyer un email</h3>
        <p class="mb-[18px] mt-1 text-sm text-taupe">
            À {{ $destinataire->nom }} · <span class="font-mono">{{ $destinataire->email }}</span>
        </p>

        @foreach ($modeles as $modele)
            <a href="{{ route('emails.ecrire', ['contact' => $contact, 'interlocuteur' => $destinataire, 'modele' => $modele]) }}"
               class="mb-2.5 block w-full rounded-md border border-bord bg-white px-4 py-3.5 text-left">
                <p class="text-base font-semibold">{{ $modele->nom }}</p>
                <p class="mt-0.5 line-clamp-2 text-[13px] leading-relaxed text-taupe">{{ $modele->corps }}</p>
            </a>
        @endforeach

        <a href="{{ route('emails.ecrire', ['contact' => $contact, 'interlocuteur' => $destinataire]) }}"
           class="flex min-h-tactile w-full items-center gap-2.5 rounded-md border border-dashed border-bord bg-white px-4 py-3.5 text-left">
            <x-icone-email name="enveloppe" class="h-5 w-5 text-navy" />
            <span class="text-base font-semibold">Écrire sans modèle</span>
        </a>

        @if ($modeles->isEmpty())
            {{-- Premier usage : aucun modèle encore écrit. On ne montre pas un
                 état vide décoré — on dit où ils naîtront, c'est-à-dire à
                 l'écran suivant, en cochant une case (§3.4). --}}
            <p class="mt-3.5 px-1 text-[13px] leading-relaxed text-taupe">
                Vous n'avez pas encore de modèle. Écrivez ce message, puis cochez
                « Enregistrer ce texte comme modèle » pour le réutiliser.
            </p>
        @endif
    </div>
</div>
