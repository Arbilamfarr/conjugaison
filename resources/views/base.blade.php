<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Conjugue') · Conjugue</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="@yield('classe')">
<header class="bandeau">
    <a class="logo" href="{{ url('/') }}" aria-label="Conjugue, retour à l’accueil">@foreach (mb_str_split('Conjugue') as $i => $l)<span aria-hidden="true" style="--i:{{ $i }}">{{ $l }}</span>@endforeach</a>
    <button type="button" class="burger" aria-expanded="false" aria-label="Ouvrir le menu"><i></i><i></i><i></i></button>
    @yield('onglets')
    @auth
        <nav class="menu" aria-label="Menu principal">
            @if (auth()->user()->estEnseignant())
                <a href="{{ route('prof.tableau') }}">Suivi</a>
                <a href="{{ route('prof.eleves') }}">Élèves et classes</a>
                <a href="{{ route('prof.contenus') }}">Contenus</a>
                <a href="{{ route('prof.exercices') }}">Exercices</a>
                <a href="{{ route('prof.guide') }}">Guide</a>
                <a href="{{ route('prof.profil') }}">Mon profil</a>
            @else
                <a href="{{ route('accueil') }}" @if(request()->routeIs('accueil') && ! request('onglet')) aria-current="page" @endif>Accueil</a>
                @foreach (config('onglets') as $cle => $o)
                    <a href="{{ route('accueil', ['onglet' => $cle]) }}" @if(request('onglet') === $cle) aria-current="page" @endif>{{ $o['titre'] }}</a>
                @endforeach
                <a href="{{ route('progres') }}">Mes progrès</a>
                <span class="points" title="Mes points">★ {{ auth()->user()->points }}</span>
            @endif
            <form method="post" action="{{ route('deconnexion') }}">@csrf<button class="lien">Quitter</button></form>
        </nav>
    @endauth
</header>
<main>
    @if (session('message'))<p class="avis ok" role="status">{{ session('message') }}</p>@endif
    @if ($errors->any())<div class="avis non" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    @yield('contenu')
</main>
<footer>Contenus pédagogiques sous licence <a rel="license" href="https://creativecommons.org/licenses/by-nc-sa/4.0/deed.fr">CC BY-NC-SA 4.0</a></footer>
<script src="{{ asset('js/navbar.js') }}?v={{ filemtime(public_path('js/navbar.js')) }}"></script>
@yield('scripts')
</body>
</html>
