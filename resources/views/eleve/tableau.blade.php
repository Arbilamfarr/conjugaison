<div>
    <table class="conj">
        <caption>{{ $verbe }}</caption>
        @foreach (['je', 'tu', 'il / elle', 'nous', 'vous', 'ils / elles'] as $p => $pronom)
            <tr>
                <th scope="row">{{ $pronom }}</th>
                <td>{{ \App\Support\Conjugueur::radical($verbe) }}<mark>{{ \App\Support\Conjugueur::TERMINAISONS[\App\Support\Conjugueur::groupe($verbe)][$p] }}</mark></td>
            </tr>
        @endforeach
    </table>
    <button type="button" class="bouton discret" data-dire="{{ collect(['je', 'tu', 'il', 'nous', 'vous', 'ils'])->map(fn ($s, $p) => $s.' '.\App\Support\Conjugueur::forme($verbe, $p))->implode(', ') }}">🔊 Écouter</button>
</div>
