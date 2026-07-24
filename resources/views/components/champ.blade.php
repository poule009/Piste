@props([
    'name',                 // nom du champ (obligatoire)
    'label',                // libellé affiché
    'type' => 'text',
    'value' => null,        // valeur par défaut (old() est appliqué automatiquement)
    'hint' => null,         // texte indicatif sous le champ
    'mono' => false,        // police monospace (email, identifiants)
    'inputmode' => null,
    'autocomplete' => null,
    'placeholder' => null,
    'autofocus' => false,
])

@php
    // Erreur repopulée + saisie conservée : aucune saisie n'est jamais perdue.
    $erreur = $errors->first($name);
    $valeur = old($name, $value);
    $champId = 'champ-'.$name;
    $aideId = $champId.'-aide';
    $estPassword = $type === 'password';
    $sansCorrection = $type === 'email' || $mono;

    // Focus = bordure navy 2px, rendue en outline pour éviter tout décalage
    // (jamais de bordure d'accent sur un champ sans focus).
    $classesInput = collect([
        'h-14 w-full rounded-md bg-white px-4 text-base text-navy placeholder:text-taupe-clair',
        'outline-none focus:outline-2 focus:outline-navy focus:-outline-offset-2',
        $mono ? 'font-mono' : null,
        $estPassword ? 'pr-24' : null,          // place pour le bouton « Afficher »
        $erreur ? 'border-2 border-rouge' : 'border border-bord',
    ])->filter()->implode(' ');
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'mb-5']) }}>
    <label for="{{ $champId }}" class="mb-2 block text-sm font-semibold">{{ $label }}</label>

    <div @if ($estPassword) x-data="{ visible: false }" @endif class="relative">
        <input
            id="{{ $champId }}"
            name="{{ $name }}"
            {{-- type="password" statique = sûr avant Alpine / sans JS ; x-bind le surcharge --}}
            @if ($estPassword) type="password" x-bind:type="visible ? 'text' : 'password'" @else type="{{ $type }}" @endif
            @if (! $estPassword) value="{{ $valeur }}" @endif
            @if ($inputmode) inputmode="{{ $inputmode }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autofocus) autofocus @endif
            @if ($sansCorrection) autocapitalize="none" autocorrect="off" spellcheck="false" @endif
            @if ($erreur) aria-invalid="true" @endif
            @if ($erreur || $hint) aria-describedby="{{ $aideId }}" @endif
            {{ $attributes->except('class') }}
            class="{{ $classesInput }}"
        >

        @if ($estPassword)
            {{-- Révélateur : bouton TEXTE « Afficher », jamais d'icône. --}}
            <button type="button" x-on:click="visible = !visible" tabindex="-1"
                    class="absolute right-1.5 top-1/2 flex min-h-tactile -translate-y-1/2 items-center px-3 text-[15px] font-medium text-navy">
                <span x-text="visible ? 'Masquer' : 'Afficher'">Afficher</span>
            </button>
        @endif
    </div>

    @if ($erreur)
        <p id="{{ $aideId }}" class="mt-2 text-sm font-medium text-rouge" role="alert">{{ $erreur }}</p>
    @elseif ($hint)
        <p id="{{ $aideId }}" class="mt-2 text-sm text-taupe">{{ $hint }}</p>
    @endif
</div>
