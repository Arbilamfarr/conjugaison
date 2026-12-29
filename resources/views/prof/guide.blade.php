@extends('base')
@section('titre', 'Guide de l’enseignant')
@section('classe', 'prof')
@section('contenu')
<h1>Guide de l’enseignant</h1>
<h2>Matériel et modalités</h2>
<p>Ordinateur, tablette ou smartphone avec connexion ; haut-parleur ou casque. Micro facultatif. En classe avec l’enseignant ou à la maison.</p>
<h2>Durées indicatives</h2>
<p>Prétest et test d’entrée : 10 à 15 minutes. Unités 1 à 3 : environ 45 minutes. Unité 4 : 35 à 40 minutes. Test final : environ 20 minutes.</p>
<h2>Différenciation</h2>
<ul>
    <li><strong>Soutien</strong> (moins de 50 % au test d’entrée) : rappels sur le verbe et le sujet, capsules, travail en petit groupe.</li>
    <li><strong>Standard</strong> (50 à 80 %) : les unités dans l’ordre conseillé. Toutes les étapes restent ouvertes.</li>
    <li><strong>Avancé</strong> (plus de 80 %) : proposer la roue et la rédaction.</li>
    <li>Ateliers : voir les groupes proposés sur la page « Ma classe ».</li>
</ul>
<h2>Licence</h2>
<p>Contenus sous CC BY-NC-SA 4.0 : réutilisation et adaptation autorisées hors commerce, avec mention de la source et sous la même licence.</p>
<h2>Consignes et corrigés</h2>
@foreach (config('parcours') as $cle => $etape)
    @continue(! isset($parModule[$cle]))
    <h3>{{ $etape['titre'] }}</h3>
    <ol>
        @foreach ($parModule[$cle] as $e)
            <li>{{ $e->consigne }} {{ $e->donnees['question'] ?? '' }}<br><span class="pale">Corrigé : {{ \App\Services\Correcteur::solution($e) }}</span></li>
        @endforeach
    </ol>
@endforeach
@endsection
