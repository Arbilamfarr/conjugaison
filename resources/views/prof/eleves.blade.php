@extends('base')
@section('titre', 'Élèves et classes')
@section('classe', 'prof')
@section('contenu')
<h1>Élèves et classes</h1>

<h2>Classes</h2>
@foreach ($classes as $c)
    <article class="feuille">
        <p><strong><a href="{{ route('prof.tableau', ['classe' => $c->id]) }}">{{ $c->nom }}</a></strong> <span class="pale">{{ $c->eleves_count }} élève(s)</span></p>
        <details>
            <summary>Renommer ou supprimer</summary>
            <form method="post" action="{{ route('prof.classes.modifier', $c) }}" class="ligne">
                @csrf @method('PUT')
                <label>Nom <input name="nom" value="{{ $c->nom }}" required></label>
                <button class="bouton discret">Renommer</button>
            </form>
            <form method="post" action="{{ route('prof.classes.supprimer', $c) }}" onsubmit="return confirm('Supprimer cette classe ?')">@csrf @method('DELETE')<button class="lien">Supprimer la classe</button></form>
        </details>
    </article>
@endforeach
<form method="post" action="{{ route('prof.classes.ajouter') }}" class="ligne">
    @csrf
    <label>Nouvelle classe <input name="nom" required></label>
    <button class="bouton">Créer la classe</button>
</form>

<h2>Ajouter un élève</h2>
@if ($classes->isEmpty())
    <p>Créez d’abord une classe.</p>
@else
    <form method="post" action="{{ route('prof.eleves.ajouter') }}" class="ligne">
        @csrf
        <label>Prénom <input name="name" required></label>
        <label>Identifiant <input name="identifiant" required></label>
        <label>Mot de passe <input name="password" minlength="6" autocomplete="off" required></label>
        <label>Classe <select name="classe_id">@foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></label>
        <button class="bouton">Créer le compte</button>
    </form>
@endif

@foreach ($eleves->groupBy(fn ($e) => $e->classe?->nom ?? 'Sans classe')->sortKeys() as $nom => $groupe)
    <h2>{{ $nom }}</h2>
    @foreach ($groupe as $e)
        <article class="feuille">
            <p><strong><a href="{{ route('prof.eleve', $e) }}">{{ $e->name }}</a></strong> <span class="pale">identifiant : {{ $e->identifiant }}</span></p>
            <details>
                <summary>Modifier ou supprimer</summary>
                <form method="post" action="{{ route('prof.eleves.modifier', $e) }}">
                    @csrf @method('PUT')
                    <label>Prénom <input name="name" value="{{ $e->name }}" required></label>
                    <label>Identifiant <input name="identifiant" value="{{ $e->identifiant }}" required></label>
                    <label>Nouveau mot de passe (laisser vide pour ne pas changer) <input name="password" minlength="6" autocomplete="off"></label>
                    <label>Classe <select name="classe_id">@foreach ($classes as $c)<option value="{{ $c->id }}" @selected($e->classe_id === $c->id)>{{ $c->nom }}</option>@endforeach</select></label>
                    <button class="bouton discret">Enregistrer</button>
                </form>
                <form method="post" action="{{ route('prof.eleves.supprimer', $e) }}" onsubmit="return confirm('Supprimer cet élève et tous ses résultats ?')">@csrf @method('DELETE')<button class="lien">Supprimer l’élève</button></form>
            </details>
        </article>
    @endforeach
@endforeach
@endsection
