@props(['contact'])

{{--
    Les DEUX gestes de suivi, côte à côte en tête de fiche (maquette 1).

    Le compte-rendu reste l'action principale — c'est le geste central du produit
    (Phase 4 §3.1) — d'où le fond navy ; l'email est son voisin de même taille,
    en contour. Ils sont mis à hauteur l'un de l'autre parce qu'ils répondent à
    la même question (« je viens de passer, et maintenant ? ») par deux canaux.

    L'email N'EST PAS un type de compte-rendu (§3.1) : c'est bien un bouton
    distinct, et le sélecteur visite/appel de la Phase 4 n'est pas touché.

    `data-modale` n'est lu QUE par le panneau de détail du maître-détail
    (Phase 12 §2.5) : il y ouvre le compte-rendu en modale au lieu de quitter
    l'écran. Sur téléphone et sur la fiche pleine page, l'attribut est inerte —
    le lien mène au même formulaire, à la même adresse, comme avant.
--}}
<div class="mt-3.5 flex gap-2.5">
    <a href="{{ route('comptes-rendus.create', $contact) }}" data-modale="compte-rendu"
       class="flex min-h-tactile flex-1 items-center justify-center gap-1.5 rounded-md border border-navy bg-navy px-3 text-[15px] font-semibold text-white">
        <x-icone-relance name="mot" class="h-[18px] w-[18px]" />
        Compte-rendu
    </a>

    <a href="{{ route('emails.choix', $contact) }}"
       class="flex min-h-tactile flex-1 items-center justify-center gap-1.5 rounded-md border border-bord bg-white px-3 text-[15px] font-semibold text-navy">
        <x-icone-email name="enveloppe" class="h-[18px] w-[18px]" />
        Email
    </a>
</div>
