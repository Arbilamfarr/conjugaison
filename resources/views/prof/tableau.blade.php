@extends('base')
@section('titre', 'Suivi')
@section('classe', 'prof')
@section('contenu')
<h1>{{ $classe?->nom ?? 'Toutes les classes' }}</h1>
<p class="ligne">
    <a href="{{ route('prof.tableau') }}" @if(! $classe) aria-current="page" @endif>Toutes</a>
    @foreach ($classes as $c)<a href="{{ route('prof.tableau', ['classe' => $c->id]) }}" @if($classe?->id === $c->id) aria-current="page" @endif>{{ $c->nom }}</a>@endforeach
</p>
@if ($attente)<p class="avis"><a href="{{ route('prof.contenus') }}">{{ $attente }} lot(s) d’exercices attendent ta validation.</a></p>@endif
<div class="defile">
<table class="liste">
    <thead><tr><th>Élève</th><th>Classe</th><th>Parcours</th><th>Étapes faites</th><th>Dernier résultat</th><th>Points</th><th>Alerte</th></tr></thead>
    <tbody>
    @forelse ($eleves as $e)
        @php $d = $e->tentatives->last(); @endphp
        <tr>
            <td><a href="{{ route('prof.eleve', $e) }}">{{ $e->name }}</a></td>
            <td>{{ $e->classe?->nom ?? '—' }}</td>
            <td>{{ $e->parcours ?? 'à évaluer' }}</td>
            <td>{{ $e->tentatives->pluck('module')->unique()->count() }}</td>
            <td>{{ $d ? config("parcours.{$d->module}.titre").' : '.$d->pourcentage.' %' : '—' }}</td>
            <td>{{ $e->points }}</td>
            <td>@if ($d && $d->pourcentage < 50)<span class="drapeau">En difficulté</span>@endif</td>
        </tr>
    @empty
        <tr><td colspan="7">Aucun élève ici. Créez un compte dans « Élèves et classes ».</td></tr>
    @endforelse
    </tbody>
</table>
</div>

<h2>Erreurs de la classe et groupes d’atelier</h2>
<div class="defile">
<table class="liste">
    <thead><tr><th>Type d’erreur</th><th>Erreurs</th><th>Élèves à réunir</th><th>Recommandation</th></tr></thead>
    <tbody>
    @foreach ($ateliers as $a)
        <tr><td>{{ $a['titre'] }}</td><td>{{ $a['total'] }}</td><td>{{ $a['eleves']->implode(', ') ?: '—' }}</td><td>{{ $a['conseil'] }}</td></tr>
    @endforeach
    </tbody>
</table>
</div>

@if ($frequentes->isNotEmpty())
<h2>Questions les plus souvent ratées</h2>
<ol>
    @foreach ($frequentes as $f)
        <li>{{ $f->exercice->donnees['question'] ?? $f->exercice->consigne }} <span class="pale">({{ config("parcours.{$f->exercice->module}.titre") }}, {{ $f->n }} erreur(s))</span></li>
    @endforeach
</ol>
@endif

<p><a class="bouton" href="{{ route('prof.eleves') }}">Gérer les élèves et les classes</a></p>
@endsection
@section('scripts')
<script>
// Suivi en direct : la page se rafraîchit toutes les 30 s, sauf si un formulaire est en cours de saisie.
setInterval(() => {
    if (!document.hidden && ![...document.querySelectorAll('main input:not([type=hidden])')].some(i => i.value)) location.reload();
}, 30000);
</script>
@endsection
