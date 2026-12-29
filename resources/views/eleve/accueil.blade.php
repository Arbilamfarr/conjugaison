@extends('base')
@section('titre', 'Mon parcours')
@section('contenu')
<h1>Conjugue</h1>
<p class="devise">Je conjugue bien, j’écris mieux</p>
<p>Bonjour {{ auth()->user()->name }} !</p>
@if (auth()->user()->parcours)
    <p>Ton parcours : <strong>{{ ['soutien' => 'Soutien', 'standard' => 'Standard', 'avance' => 'Avancé'][auth()->user()->parcours] }}</strong></p>
@endif
<ol class="chemin">
    @foreach (config('parcours') as $cle => $etape)
        @continue($onglet && ! in_array($cle, config("onglets.$onglet.etapes")))
        <li class="{{ $etats[$cle] }}">
            <div>
                <h2>{{ $etape['titre'] }}</h2>
                <p>{{ $etape['resume'] }}</p>
            </div>
            @isset($scores[$cle])<span class="score">{{ $scores[$cle] }} %</span>@endisset
            <a @class(['bouton', 'discret' => $etats[$cle] === 'fait']) href="{{ route('lecon', $cle) }}">{{ $etats[$cle] === 'fait' ? 'Refaire' : 'Commencer' }}</a>
        </li>
    @endforeach
</ol>
<h2>Mes badges</h2>
<ul class="badges">
    @foreach ($badges as $b)
        <li @class(['gagne' => $b['ok']])><span aria-hidden="true">{{ $b['ok'] ? '★' : '☆' }}</span><strong>{{ $b['nom'] }}</strong><small>{{ $b['ok'] ? 'Gagné' : $b['aide'] }}</small></li>
    @endforeach
</ul>
@endsection
