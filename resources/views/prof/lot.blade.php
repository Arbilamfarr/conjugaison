@extends('base')
@section('titre', $lot->titre)
@section('classe', 'prof')
@section('contenu')
<h1>{{ $lot->titre }}</h1>
<p>Relis chaque exercice, corrige-le ou retire-le, puis publie le lot.</p>
@foreach ($lot->exercices as $e)
    <article @class(['feuille', 'retire' => $e->statut === 'rejete'])>
        <p><strong>{{ $e->donnees['question'] ?? $e->consigne }}</strong></p>
        <p>Réponse : {{ \App\Services\Correcteur::solution($e) }}@isset($e->donnees['choix']) <span class="pale">· choix : {{ implode(', ', $e->donnees['choix']) }}</span>@endisset</p>
        <p class="pale">{{ $e->explication }}</p>
        @if ($lot->statut === 'en_attente' && $e->statut !== 'rejete')
            @include('prof.editer', ['resume' => 'Corriger'])
            <form method="post" action="{{ route('prof.exercice.retirer', $e) }}">@csrf @method('DELETE')<button class="lien">Retirer cet exercice</button></form>
        @elseif ($e->statut === 'rejete')
            <p class="pale">Retiré.</p>
        @endif
    </article>
@endforeach

<h2>Publier le lot</h2>
<p>Après relecture, publiez le lot : les élèves verront ces exercices dans « {{ config("parcours.{$lot->module}.titre") }} ».</p>
<form method="post" action="{{ route('prof.evaluer', $lot) }}">
    @csrf
    @if ($lot->statut === 'en_attente')
        <p class="ligne">
            <button class="bouton" name="action" value="valider">Publier le lot</button>
            <button class="bouton discret" name="action" value="rejeter">Rejeter le lot</button>
        </p>
    @endif
    <details @if($lot->notes) open @endif>
        <summary>Grille d’évaluation (facultative)</summary>
        <p>0 = absent, 1 = insuffisant, 2 = satisfaisant, 3 = très bien. Le score est calculé si tous les critères sont notés.
            Repère conseillé : {{ config('grille.seuil') }} %, sans 0 aux critères {{ implode(', ', config('grille.eliminatoires')) }}.</p>
    @foreach (config('grille.dimensions') as $i => $dim)
        <h3>{{ $i + 1 }}. {{ $dim['titre'] }} <span class="pale">poids : {{ $dim['poids'] }} %</span></h3>
        <div class="defile"><table class="liste grille">
            <thead><tr><th>N°</th><th>Critère</th><th>Indicateurs observables</th><th>Note (0–3)</th></tr></thead>
            <tbody>
            @foreach ($dim['criteres'] as $num => [$nom, $indicateur])
                @php $champ = str_replace('.', '_', $num); $valeur = old("notes.$champ", $lot->notes[$num] ?? null); @endphp
                <tr>
                    <td>{{ $num }}</td><td>{{ $nom }}</td><td>{{ $indicateur }}</td>
                    <td><select name="notes[{{ $champ }}]" aria-label="Note {{ $num }}" @disabled($lot->statut !== 'en_attente')>
                        <option value="">–</option>
                        @for ($n = 0; $n <= 3; $n++)<option value="{{ $n }}" @selected($valeur !== null && (int) $valeur === $n)>{{ $n }}</option>@endfor
                    </select></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endforeach
    </details>
</form>
@endsection
