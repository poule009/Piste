{{--
    Panneau « Relance faite » — les DEUX issues du geste (§3.4).

    Attend, dans la portée Alpine de l'écran hôte, une variable `fait` :
    null quand le panneau est fermé, sinon l'objet émis par la carte
    (nom, libelle, urlMot, action).

      - « Fait, avec un mot » ouvre le compte-rendu de la Phase 4, pré-rempli.
        La relance n'est close qu'à l'ENREGISTREMENT de ce compte-rendu : s'il est
        abandonné, elle reste ouverte et réapparaît demain.
      - « Fait, rien à noter » la clôt tout de suite, sans compte-rendu.

    Un seul panneau pour tout l'écran : il se remplit à l'ouverture, plutôt que
    d'être répété sous chaque carte.
--}}
<x-panneau x-show="fait" x-transition.opacity x-on:click.self="fait = null" style="display:none">
    <h3 class="font-title text-[21px] font-bold">Relance faite</h3>
    <p class="mb-[18px] mt-1 text-sm text-taupe" x-text="fait ? fait.nom + ' — ' + fait.libelle : ''"></p>

    <a x-bind:href="fait?.urlMot"
       class="mb-2.5 flex min-h-[60px] w-full items-center gap-3.5 rounded-md border border-bord bg-white px-[18px] py-3 text-left">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-vert-doux text-vert">
            <x-icone-relance name="mot" class="h-5 w-5" />
        </span>
        <span>
            <span class="block text-base font-semibold">Fait, avec un mot</span>
            <span class="mt-px block text-[13px] text-taupe">Noter ce qui s'est dit, ajuster le statut, reprogrammer</span>
        </span>
    </a>

    <form method="POST" x-bind:action="fait?.action">
        @csrf
        <button type="submit"
                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-md border border-bord bg-white px-[18px] py-3 text-left">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-creme-fonce text-taupe">
                <x-icone-relance name="fait" class="h-5 w-5" />
            </span>
            <span>
                <span class="block text-base font-semibold">Fait, rien à noter</span>
                <span class="mt-px block text-[13px] text-taupe">Clôt la relance, sans compte-rendu</span>
            </span>
        </button>
    </form>
</x-panneau>
