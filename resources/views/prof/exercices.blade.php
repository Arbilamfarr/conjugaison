@extends('base')
@section('titre', 'Exercices')
@section('classe', 'prof')
@section('contenu')
<h1>Exercices</h1>
<p>Adaptez la plateforme à votre classe : ajoutez, modifiez ou retirez des exercices dans chaque partie.</p>
<p class="ligne">@foreach (config('parcours') as $cle => $e)<a href="{{ route('prof.exercices', ['module' => $cle]) }}" @if($cle === $module) aria-current="page" @endif>{{ $cle === $module ? '▸ ' : '' }}{{ $e['titre'] }}</a>@endforeach</p>
<details class="feuille" @if($errors->has('exercice') && old('type')) open @endif>
    <summary>Ajouter un exercice dans « {{ config("parcours.$module.titre") }} »</summary>
    <form method="post" action="{{ route('prof.exercice.ajouter') }}" class="ajout">
        @csrf
        <input type="hidden" name="module" value="{{ $module }}">
        <label>Type d’exercice
            <select name="type">@foreach (\App\Support\FormExercice::CREABLES as $cle => $nom)<option value="{{ $cle }}" @selected(old('type') === $cle)>{{ $nom }}</option>@endforeach</select>
        </label>
        <label>Consigne <input name="consigne" value="{{ old('consigne') }}" required></label>
        <div data-types="qcm saisie explique"><label>Question <input name="question" value="{{ old('question') }}"></label></div>
        <div data-types="qcm"><label>Bonne réponse <input name="reponse" value="{{ old('reponse') }}"></label>
            <label>Mauvaises réponses (une par ligne) <textarea name="autres" rows="3">{{ old('autres') }}</textarea></label></div>
        <div data-types="saisie"><label>Réponses acceptées (une par ligne) <textarea name="reponses" rows="2">{{ old('reponses') }}</textarea></label></div>
        <div data-types="dictee"><label>Phrase dictée <input name="phrase" value="{{ old('phrase') }}"></label></div>
        <div data-types="explique"><label>Exemple de bonne réponse <textarea name="modele" rows="2">{{ old('modele') }}</textarea></label></div>
        <div data-types="paires classement"><label>Une ligne par élément : « élément = réponse » (exemple : nous = chantons)
            <textarea name="lignes" rows="4">{{ old('lignes') }}</textarea></label></div>
        <label>Explication affichée après la réponse <textarea name="explication" rows="2">{{ old('explication') }}</textarea></label>
        <label>Erreur travaillée (pour les révisions)
            <select name="erreur"><option value="">Aucune</option>@foreach (\App\Http\Controllers\ProfController::ERREURS as $cle => [$nom])<option value="{{ $cle }}" @selected(old('erreur') === $cle)>{{ $nom }}</option>@endforeach</select>
        </label>
        <button class="bouton">Ajouter</button>
    </form>
</details>
@foreach ($exercices as $e)
    <article class="feuille">
        <p><strong>{{ $e->donnees['question'] ?? $e->consigne }}</strong></p>
        <p>Réponse : {{ \App\Services\Correcteur::solution($e) }}</p>
        @include('prof.editer', ['resume' => 'Modifier'])
        <form method="post" action="{{ route('prof.exercice.retirer', $e) }}">@csrf @method('DELETE')<button class="lien">Retirer cet exercice</button></form>
    </article>
@endforeach
@endsection
@section('scripts')
<script>
// N'afficher que les champs du type d'exercice choisi.
const type = document.querySelector('.ajout select[name=type]');
const montrer = () => document.querySelectorAll('.ajout [data-types]').forEach(b => b.hidden = !b.dataset.types.split(' ').includes(type.value));
type.addEventListener('change', montrer);
montrer();
</script>
@endsection
