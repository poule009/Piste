{{-- Wordmark Piste : cible + anneau pointillé + point amber, puis le nom.
     Couleurs via classes utilitaires (aucun hex en dur). --}}
<div {{ $attributes->merge(['class' => 'mb-8 flex items-center gap-2.5']) }}>
    <svg width="30" height="30" viewBox="0 0 52 52" fill="none" aria-hidden="true">
        <circle cx="26" cy="26" r="22" class="stroke-navy" stroke-width="3.5" fill="none"/>
        <circle cx="26" cy="26" r="12" class="stroke-navy opacity-45" stroke-width="3.5" stroke-dasharray="4 5" fill="none"/>
        <circle cx="26" cy="26" r="5" class="fill-amber"/>
    </svg>
    <span class="font-title text-[22px] font-bold leading-none">Piste</span>
</div>
