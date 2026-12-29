@extends('base')
@section('titre', $etape['titre'])
@section('contenu')
<h1>{{ $etape['titre'] }}</h1>
@include('eleve.capsule')
<article class="feuille lecon">
    @switch($module)
        @case('remediation_entree')
            <p>Le <strong>verbe</strong> dit ce que l’on fait. Pour trouver le <strong>sujet</strong>, demande « qui est-ce qui… ? ».</p>
            <p class="exemple">Le chat <mark>mange</mark> une souris. Qui est-ce qui mange ? <u>Le chat</u>.</p>
            @break
        @case('unite1')
            <p>L’<strong>infinitif</strong> est la forme de base du verbe. On le coupe en deux : le <strong>radical</strong>, qui porte le sens, et la <strong>terminaison</strong>.</p>
            <p class="exemple">chant<mark>er</mark> &nbsp; fin<mark>ir</mark></p>
            <p><strong>1er groupe :</strong> les verbes en <strong>-er</strong> : parler, manger, jouer…</p>
            <p class="alerte">⚠ « aller » est une exception : il n’est pas du 1er groupe.</p>
            <p><strong>2e groupe :</strong> les verbes en <strong>-ir</strong> qui font <strong>-issant</strong> : finir → finissant.</p>
            <p class="alerte">⚠ « partir » n’est pas du 2e groupe : on ne dit pas « partissant ».</p>
            @break
        @case('unite2')
            <p>On prend le radical (l’infinitif sans <strong>-er</strong>) et on ajoute la terminaison.</p>
            @include('eleve.tableau', ['verbe' => 'chanter'])
            <p class="alerte">⚠ Avec « nous » : -cer prend une cédille (nous lan<mark>ç</mark>ons) et -ger garde un « e » (nous mang<mark>e</mark>ons).</p>
            @break
        @case('unite3')
            <p>Au pluriel, on ajoute <strong>-iss-</strong> entre le radical et la fin du verbe.</p>
            @include('eleve.tableau', ['verbe' => 'finir'])
            <p class="exemple">Je choisis un livre. Nous grandissons vite. Ils réussissent leur examen.</p>
            @break
        @case('unite4')
        @case('remediation')
            <p>Avant de commencer, relis les deux modèles.</p>
            <div class="deux">
                @include('eleve.tableau', ['verbe' => 'chanter'])
                @include('eleve.tableau', ['verbe' => 'finir'])
            </div>
            <p class="alerte">⚠ nous mangeons, nous lançons.</p>
            @break
        @default
            <p>C’est un test : réponds de ton mieux. Tu n’as qu’un essai par question et la correction n’apparaît qu’à la fin.</p>
    @endswitch
</article>
<form method="post" action="{{ route('commencer', $module) }}">@csrf<button class="bouton">C’est parti</button></form>
@endsection
@section('scripts')<script src="{{ asset('js/voix.js') }}"></script><script src="{{ asset('js/capsule.js') }}"></script>@endsection
