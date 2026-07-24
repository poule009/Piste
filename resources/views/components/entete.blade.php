@props([
    'titre',
    'retour' => null,   // URL de retour (facultatif) → flèche à gauche
    'petit' => false,   // titre 22px au lieu de 26px
])

{{-- En-tête navy des écrans authentifiés en drill-down (équipe, création,
     mot de passe provisoire). --}}
<div class="flex shrink-0 items-center gap-1 bg-navy px-5 py-4 text-white {{ $retour ? 'pl-2' : '' }}">
    @if ($retour)
        <a href="{{ $retour }}"
           class="flex min-h-tactile w-12 shrink-0 items-center justify-center text-[26px] leading-none"
           aria-label="Retour">&#8249;</a>
    @endif
    <h2 class="truncate font-title font-bold leading-none {{ $petit ? 'text-[22px]' : 'text-[26px]' }}">{{ $titre }}</h2>
</div>
