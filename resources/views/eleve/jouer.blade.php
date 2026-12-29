@extends('base')
@section('titre', $etape['titre'])
@section('contenu')
<div class="entete-jeu">
    <h1>{{ $etape['titre'] }}</h1>
    <span id="chrono" aria-label="Temps écoulé">0:00</span>
</div>
<progress id="barre" max="{{ $total }}" value="{{ $total - count($exercices) }}">Avancement</progress>
<section id="jeu" class="feuille" aria-live="polite"></section>
<form id="fin" method="post" action="{{ route('terminer', $tentative) }}">@csrf<noscript><button class="bouton">Terminer</button></noscript></form>
@endsection
@section('scripts')
<script>window.PARTIE = @json(['exercices' => $exercices, 'url' => url('/jouer/'.$tentative->id)]);</script>
<script src="{{ asset('js/voix.js') }}"></script>
<script src="{{ asset('js/jeu.js') }}"></script>
@endsection
