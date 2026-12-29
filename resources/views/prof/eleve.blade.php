@extends('base')
@section('titre', $eleve->name)
@section('classe', 'prof')
@section('contenu')
<h1>{{ $eleve->name }}</h1>
<p>Parcours : <strong>{{ $eleve->parcours ?? 'à évaluer' }}</strong> · {{ $eleve->points }} points</p>
<h2>Résultats</h2>
<div class="defile"><table class="liste">
    <thead><tr><th>Date</th><th>Étape</th><th>Score</th></tr></thead>
    <tbody>
    @forelse ($tentatives as $t)
        <tr><td>{{ $t->terminee_le->format('d/m/Y H:i') }}</td><td>{{ config("parcours.{$t->module}.titre") }}</td><td>{{ $t->pourcentage }} %</td></tr>
    @empty
        <tr><td colspan="3">Cet élève n’a pas encore terminé d’étape.</td></tr>
    @endforelse
    </tbody>
</table></div>
@if ($explications->isNotEmpty())
<h2>Ses explications</h2>
<ul>
    @foreach ($explications as $r)
        <li><strong>{{ $r->exercice->donnees['question'] }}</strong><br>{{ $r->donnee['valeur'] ?? '—' }}</li>
    @endforeach
</ul>
@endif
<h2>Dernières erreurs</h2>
<div class="defile"><table class="liste">
    <thead><tr><th>Question</th><th>Réponse donnée</th><th>Attendu</th><th>Type</th></tr></thead>
    <tbody>
    @forelse ($erreurs as $r)
        <tr>
            <td>{{ $r->exercice->donnees['question'] ?? $r->exercice->consigne }}</td>
            <td>{{ is_string($r->donnee['valeur'] ?? null) && ! in_array($r->exercice->type, ['chasse', 'decoupage']) ? $r->donnee['valeur'] : '—' }}</td>
            <td>{{ \App\Services\Correcteur::solution($r->exercice) }}</td>
            <td>{{ \App\Http\Controllers\ProfController::ERREURS[$r->erreur][0] ?? '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="4">Aucune erreur enregistrée.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
