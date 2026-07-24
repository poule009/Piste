@props([
    'name' => 'mode_travail',
    'selected' => 'mixte',   // valeur cochée par défaut
    'question' => 'Comment travaillez-vous ?',
    'hint' => null,
])

@php
    $choisi = old($name, $selected);
    $choisi = $choisi instanceof \App\Enums\ModeTravail ? $choisi->value : (string) $choisi;
@endphp

<fieldset {{ $attributes->merge(['class' => '']) }}>
    @if (trim($question) !== '')
        <legend class="mb-1 text-base font-semibold">{{ $question }}</legend>
    @endif
    @if ($hint)
        <p class="mb-4 text-sm text-taupe">{{ $hint }}</p>
    @endif

    <div class="flex flex-col gap-2.5">
        @foreach (\App\Enums\ModeTravail::options() as $option)
            @php $actif = $choisi === $option['valeur']; @endphp
            <label @class([
                'flex min-h-tactile items-center gap-3 rounded-md px-4 text-[15px] cursor-pointer',
                'border-2 border-navy bg-navy/[.04] font-semibold' => $actif,
                'border border-bord' => ! $actif,
            ])>
                <input type="radio" name="{{ $name }}" value="{{ $option['valeur'] }}"
                       @checked($actif) class="h-5 w-5 accent-navy">
                {{ $option['libelle'] }}
            </label>
        @endforeach
    </div>

    @error($name)
        <p class="mt-2 text-sm font-medium text-rouge">{{ $message }}</p>
    @enderror
</fieldset>
