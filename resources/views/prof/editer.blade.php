<details>
    <summary>{{ $resume }}</summary>
    <form method="post" action="{{ route('prof.exercice.modifier', $e) }}">
        @csrf @method('PUT')
        <label>Consigne <input name="consigne" value="{{ $e->consigne }}" required></label>
        @if (\App\Support\FormExercice::simple($e->type))
            @php $c = \App\Support\FormExercice::champs($e->type, $e->donnees); @endphp
            @isset($c['question'])<label>Question <input name="question" value="{{ $c['question'] }}" required></label>@endisset
            @isset($c['reponse'])<label>Bonne réponse <input name="reponse" value="{{ $c['reponse'] }}" required></label>@endisset
            @isset($c['autres'])<label>Mauvaises réponses (une par ligne) <textarea name="autres" rows="3">{{ $c['autres'] }}</textarea></label>@endisset
            @isset($c['reponses'])<label>Réponses acceptées (une par ligne) <textarea name="reponses" rows="2">{{ $c['reponses'] }}</textarea></label>@endisset
            @isset($c['phrase'])<label>Phrase <input name="phrase" value="{{ $c['phrase'] }}" required></label>@endisset
            @isset($c['modele'])<label>Exemple de bonne réponse <textarea name="modele" rows="2">{{ $c['modele'] }}</textarea></label>@endisset
            @isset($c['verbe'])<label>Verbe à découper <input name="verbe" value="{{ $c['verbe'] }}" required></label>@endisset
            @isset($c['lignes'])<label>Une ligne par élément : « élément = réponse » <textarea name="lignes" rows="6">{{ $c['lignes'] }}</textarea></label>@endisset
        @else
            <label>Contenu avancé (JSON) <textarea name="donnees" rows="6">{{ json_encode($e->donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</textarea></label>
        @endif
        <label>Explication <textarea name="explication" rows="2">{{ $e->explication }}</textarea></label>
        <button class="bouton discret">Enregistrer</button>
    </form>
</details>
