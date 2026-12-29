@extends('base')
@section('titre', 'Contenus')
@section('classe', 'prof')
@section('contenu')
<h1>Contenus générés</h1>
<p>Rien n’est montré aux élèves avant ta validation avec la grille d’évaluation.</p>
<form method="post" action="{{ route('prof.generer') }}" class="ligne">
    @csrf
    <label>Étape
        <select name="module">@foreach (['unite2', 'unite3', 'unite4', 'remediation'] as $m)<option value="{{ $m }}">{{ config("parcours.$m.titre") }}</option>@endforeach</select>
    </label>
    <label>Groupe (unité 4 et révisions)
        <select name="groupe"><option value="mixte">Les deux</option><option value="1">1er</option><option value="2">2e</option></select>
    </label>
    <label>Nombre <input type="number" name="nombre" value="6" min="2" max="20"></label>
    <label>Source
        <select name="source">
            <option value="generateur">Générateur automatique</option>
            <option value="ia" @disabled(! \App\Services\Generateur::iaDisponible())>IA (Claude){{ \App\Services\Generateur::iaDisponible() ? '' : ' : clé non configurée' }}</option>
        </select>
    </label>
    <button class="bouton">Générer</button>
</form>
<div class="defile"><table class="liste">
    <thead><tr><th>Lot</th><th>Exercices</th><th>État</th><th>Score grille</th></tr></thead>
    <tbody>
    @forelse ($lots as $l)
        <tr>
            <td><a href="{{ route('prof.lot', $l) }}">{{ $l->titre }}</a> <span class="pale">{{ $l->created_at->format('d/m H:i') }}</span></td>
            <td>{{ $l->exercices_count }}</td>
            <td>{{ ['en_attente' => 'À valider', 'valide' => 'Publié', 'rejete' => 'Rejeté'][$l->statut] }}</td>
            <td>{{ $l->score !== null ? $l->score.' %' : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="4">Aucun lot. Génère tes premiers exercices avec le formulaire.</td></tr>
    @endforelse
    </tbody>
</table></div>
@endsection
