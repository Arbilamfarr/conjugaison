@extends('base')
@section('titre', 'Mon profil')
@section('classe', 'prof')
@section('contenu')
<h1>Mon profil</h1>
<form method="post" action="{{ route('prof.profil.modifier') }}" class="feuille">
    @csrf @method('PUT')
    <label>Nom <input name="name" value="{{ old('name', auth()->user()->name) }}" required></label>
    <label>Identifiant de connexion <input name="identifiant" value="{{ old('identifiant', auth()->user()->identifiant) }}" required></label>
    <label>Nouveau mot de passe (laisser vide pour ne pas changer) <input type="password" name="password" minlength="6" autocomplete="new-password"></label>
    <label>Confirmer le nouveau mot de passe <input type="password" name="password_confirmation" autocomplete="new-password"></label>
    <label>Mot de passe actuel <input type="password" name="actuel" required autocomplete="current-password"></label>
    <button class="bouton">Enregistrer</button>
</form>
@endsection
