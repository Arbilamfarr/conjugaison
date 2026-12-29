@extends('base')
@section('titre', 'Mes progrès')
@section('contenu')
<h1>Mes progrès</h1>
@if ($avant !== null && $apres !== null)
    <p class="message">Au début : <strong>{{ $avant }} %</strong>. Au test final : <strong>{{ $apres }} %</strong>.</p>
@endif
@forelse ($parModule as $module => $essais)
    <section class="feuille">
        <h2>{{ config("parcours.$module.titre") }}</h2>
        @foreach ($essais as $n => $t)
            <div class="barre">
                <span>Essai {{ $n + 1 }}</span>
                <span class="piste"><i @class(['ok' => $t->pourcentage >= config("parcours.$module.seuil")]) style="width:{{ $t->pourcentage }}%"></i></span>
                <strong>{{ $t->pourcentage }} %</strong>
            </div>
        @endforeach
    </section>
@empty
    <p>Termine une première étape : tes résultats apparaîtront ici.</p>
@endforelse
@endsection
