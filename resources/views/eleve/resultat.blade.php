@extends('base')
@section('titre', 'Résultat')
@php
    $pct = $t->pourcentage;
    $ok = $pct >= $etape['seuil'];
    $parcours = auth()->user()->parcours;
    $message = match (true) {
        $t->module === 'pretest' => $ok ? 'Tu maîtrises déjà ces notions. Tu peux passer directement au test final.' : 'Continue avec le test d’entrée.',
        $t->module === 'entree' => ['soutien' => 'On commence par quelques rappels sur le verbe et le sujet.', 'standard' => 'Tu suis le parcours standard, unité après unité.', 'avance' => 'Parcours avancé : toutes les unités sont ouvertes.'][$parcours] ?? '',
        $t->module === 'posttest' => \App\Services\Progression::niveau($pct).'.'.($ok ? '' : ' Tes révisions sont prêtes, choisies d’après tes erreurs.'),
        $ok => 'Bravo, étape réussie ! La suite est ouverte.',
        $pct >= 50 => 'Tu as de bonnes bases. Relis la règle et refais l’étape pour la réussir.',
        default => 'Ne te décourage pas ! Retourne voir la leçon, puis réessaie.',
    };
@endphp
@section('contenu')
<h1>{{ $etape['titre'] }}</h1>
<p @class(['resultat', 'ok' => $ok])>{{ $pct }} %</p>
<p class="message">{{ $message }}</p>
@if (! $ok && config("capsules.{$t->module}"))
    <section class="feuille">
        <h2>{{ $pct >= 50 ? 'Module flash' : 'Soutien : revoyons la leçon' }}</h2>
        @include('eleve.capsule', ['module' => $t->module])
        @if ($pct < 50)<p>Regarde la capsule deux fois, puis relis la leçon avec ton enseignant avant de réessayer.</p>@endif
        <p><a class="bouton" href="{{ route('lecon', $t->module) }}">Revoir la leçon et réessayer</a></p>
    </section>
@endif
@if ($erreurs->isNotEmpty())
    <h2>À revoir</h2>
    <ul class="revoir">
        @foreach ($erreurs as $r)
            <li>
                <p>{{ $r->exercice->donnees['question'] ?? $r->exercice->consigne }}</p>
                <p><strong>{{ \App\Services\Correcteur::solution($r->exercice) }}</strong></p>
                @if ($r->exercice->explication)<p>{{ $r->exercice->explication }}</p>@endif
            </li>
        @endforeach
    </ul>
@endif
<p><a class="bouton" href="{{ route('accueil') }}">Voir mon parcours</a></p>
@endsection
@section('scripts')<script src="{{ asset('js/voix.js') }}"></script><script src="{{ asset('js/capsule.js') }}"></script>@endsection
