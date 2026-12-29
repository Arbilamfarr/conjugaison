@extends('base')
@section('titre', 'Accueil')
@section('classe', 'vitrine')
@section('onglets')
<nav class="menu" aria-label="Sections">
    <a href="#accueil">Accueil</a>
    <a href="#entree">Système d’entrée</a>
    <a href="#apprentissage">Apprentissage</a>
    <a href="#sortie">Système de sortie</a>
    <a href="#remediation">Remédiation</a>
    <a class="vers-cahier" href="#cahier">Entrer</a>
</nav>
@endsection
@section('contenu')
<section class="hero" id="accueil">
    <div class="hero-texte">
        <h1>Conjugue</h1>
        <p class="devise">Je conjugue bien, j’écris mieux</p>

        <div class="ardoise">
            <p class="grand-verbe" aria-live="polite"><span id="sujet">nous</span> <span id="radical">chant</span><mark id="term">ons</mark></p>
            <div class="pronoms" role="group" aria-label="Choisis un pronom">
                @foreach (['je', 'tu', 'il', 'nous', 'vous', 'ils'] as $i => $p)
                    <button type="button" data-i="{{ $i }}" aria-pressed="{{ $p === 'nous' ? 'true' : 'false' }}">{{ $p }}</button>
                @endforeach
            </div>
            <div class="verbes" role="group" aria-label="Choisis un verbe">
                <button type="button" data-v="chanter" aria-pressed="true">chanter <small>1er groupe</small></button>
                <button type="button" data-v="finir" aria-pressed="false">finir <small>2e groupe</small></button>
            </div>
        </div>
    </div>

    {{-- L'entrée dans l'application : l'étiquette d'un cahier d'écolier. --}}
    <div class="cahier" id="cahier">
        <svg class="crayon" viewBox="0 0 160 32" aria-hidden="true">
            <path d="M4 16 30 5v22z" fill="#f2c9a0"/><path d="M4 16l9-4v8z" fill="#1f2a6b"/>
            <rect x="30" y="5" width="104" height="22" fill="#ffc93c"/><rect x="30" y="12" width="104" height="8" fill="#f2b21d"/>
            <rect x="134" y="5" width="9" height="22" fill="#b9bfd6"/><rect x="143" y="5" width="14" height="22" rx="5" fill="#e0475b"/>
        </svg>
        <form method="post" action="{{ url('/connexion') }}" class="etiquette">
            @csrf
            <h2>Mon cahier de conjugaison</h2>
            <label>Identifiant <input name="identifiant" value="{{ old('identifiant') }}" autocomplete="username" required></label>
            <label>Mot de passe <input type="password" name="password" autocomplete="current-password" required></label>
            <button class="bouton">Ouvrir mon cahier</button>
        </form>
    </div>
</section>

<section class="chemin-public" aria-labelledby="titre-chemin">
    <h2 id="titre-chemin">Ton chemin en quatre étapes</h2>
    <ol>
        <li id="entree"><h3>Système d’entrée</h3><p>Un prétest et un test d’entrée pour trouver le bon parcours : Soutien, Standard ou Avancé.</p></li>
        <li id="apprentissage"><h3>Apprentissage</h3><p>Quatre unités avec des capsules animées, des jeux, une dictée et une roue.</p></li>
        <li id="sortie"><h3>Système de sortie</h3><p>Le test final montre tout ce que tu as appris.</p></li>
        <li id="remediation"><h3>Remédiation</h3><p>Des révisions choisies d’après tes erreurs, pour réussir la prochaine fois.</p></li>
    </ol>
</section>

<section class="groupes" aria-label="Les deux groupes">
    <div class="groupe g1">
        <h2>1er groupe</h2>
        <p class="modele">chant<mark>er</mark></p>
        <p>-e, -es, -e, -ons, -ez, -ent</p>
    </div>
    <div class="groupe g2">
        <h2>2e groupe</h2>
        <p class="modele">fin<mark>ir</mark></p>
        <p>-is, -is, -it, -issons, -issez, -issent</p>
    </div>
</section>
@endsection
@section('scripts')
<script>
(() => {
    const pronoms = ['je', 'tu', 'il', 'nous', 'vous', 'ils'];
    const verbes = {
        chanter: ['chant', ['e', 'es', 'e', 'ons', 'ez', 'ent']],
        finir: ['fin', ['is', 'is', 'it', 'issons', 'issez', 'issent']],
    };
    let verbe = 'chanter', personne = 3;
    const term = document.getElementById('term');
    function montrer() {
        const [radical, fins] = verbes[verbe];
        document.getElementById('sujet').textContent = pronoms[personne];
        document.getElementById('radical').textContent = radical;
        term.textContent = fins[personne];
        term.classList.remove('surligne');
        void term.offsetWidth;
        term.classList.add('surligne');
    }
    document.querySelectorAll('.ardoise button').forEach(b => b.onclick = () => {
        if (b.dataset.v) verbe = b.dataset.v; else personne = +b.dataset.i;
        b.parentElement.querySelectorAll('button').forEach(x => x.setAttribute('aria-pressed', x === b));
        montrer();
    });
    montrer();
})();
</script>
@endsection
