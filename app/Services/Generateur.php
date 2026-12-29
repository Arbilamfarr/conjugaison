<?php

namespace App\Services;

use Anthropic\Client;
use App\Models\Lot;
use App\Support\Conjugueur;
use Illuminate\Support\Facades\DB;

/**
 * Crée des lots d'exercices « en attente » de validation.
 * La forme conjuguée est toujours calculée par Conjugueur : l'IA n'écrit que les phrases.
 */
class Generateur
{
    public const SUJETS = [
        0 => ['Je'], 1 => ['Tu'], 2 => ['Il', 'Elle', 'Mon frère', 'La fille'],
        3 => ['Nous'], 4 => ['Vous'], 5 => ['Ils', 'Elles', 'Les enfants', 'Mes amies'],
    ];

    public static function iaDisponible(): bool
    {
        return (bool) config('services.anthropic.key');
    }

    public static function creer(string $module, string $groupe, int $nombre, bool $ia): Lot
    {
        $verbes = match ($groupe) {
            '1' => Conjugueur::VERBES[1],
            '2' => Conjugueur::VERBES[2],
            default => array_merge(Conjugueur::VERBES[1], Conjugueur::VERBES[2]),
        };
        $items = $ia ? self::parIa($verbes, $nombre) : self::parRegles($verbes, $nombre);

        return DB::transaction(function () use ($items, $module, $ia) {
            $lot = Lot::create([
                'titre' => ($ia ? 'Phrases proposées par l’IA' : 'Exercices automatiques').' : '.config("parcours.$module.titre"),
                'source' => $ia ? 'ia' : 'generateur',
                'module' => $module,
            ]);
            foreach ($items as $i => $item) {
                $lot->exercices()->create(self::exercice($item, $i) + ['module' => $module, 'statut' => 'en_attente', 'ordre' => 100 + $i]);
            }

            return $lot;
        });
    }

    private static function parRegles(array $verbes, int $nombre): array
    {
        $items = [];
        for ($i = 0; $i < $nombre; $i++) {
            $items[] = ['verbe' => $verbes[array_rand($verbes)], 'personne' => random_int(0, 5), 'sujet' => null, 'suite' => ''];
        }

        return $items;
    }

    private static function exercice(array $item, int $i): array
    {
        ['verbe' => $v, 'personne' => $p] = $item;
        $sujet = $item['sujet'] ?: self::SUJETS[$p][array_rand(self::SUJETS[$p])];
        $bonne = Conjugueur::forme($v, $p);
        if ($sujet === 'Je' && preg_match('/^[aeéiouâh]/u', $bonne)) {
            $sujet = 'J’';
        }
        $question = trim($sujet.($sujet === 'J’' ? '' : ' ').'___ '.$item['suite'])." ($v)";
        $terminaison = Conjugueur::TERMINAISONS[Conjugueur::groupe($v)][$p];

        $base = [
            'erreur' => Conjugueur::typeErreur($v, $p),
            'explication' => "« $v » est un verbe du ".(Conjugueur::groupe($v) === 1 ? '1er' : '2e')." groupe. Avec « $sujet », la terminaison est -$terminaison : $bonne.",
        ];

        if ($i % 2 === 0) {
            $choix = collect(range(0, 5))->map(fn ($x) => Conjugueur::forme($v, $x))->unique()
                ->reject(fn ($f) => $f === $bonne)->shuffle()->take(2)->push($bonne)->values()->all();

            return $base + ['type' => 'qcm', 'consigne' => 'Choisis la bonne forme du verbe.', 'donnees' => ['question' => $question, 'choix' => $choix, 'reponse' => $bonne]];
        }

        return $base + ['type' => 'saisie', 'consigne' => 'Écris le verbe au présent.', 'donnees' => ['question' => $question, 'reponses' => [$bonne]]];
    }

    /** Aucune donnée d'élève n'est envoyée : seulement la liste de verbes. */
    private static function parIa(array $verbes, int $nombre): array
    {
        $client = new Client(apiKey: config('services.anthropic.key'));

        $message = $client->beta->messages->create(
            model: config('services.anthropic.model'),
            maxTokens: 16000,
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
            system: 'Tu écris des phrases pour des élèves de 5e année primaire qui apprennent le français. '
                .'Les phrases sont courtes, concrètes, sans stéréotype de genre, d’origine, de handicap ou de milieu social.',
            messages: [['role' => 'user', 'content' => "Propose $nombre phrases au présent de l’indicatif, avec des verbes variés pris uniquement dans cette liste : "
                .implode(', ', $verbes).'. Pour chaque phrase donne : verbe (infinitif), personne (0=je, 1=tu, 2=il/elle, 3=nous, 4=vous, 5=ils/elles), '
                .'sujet (le groupe sujet tel qu’il est écrit, avec majuscule) et suite (la fin de la phrase après le verbe, sans le verbe).']],
            outputConfig: ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['phrases'],
                'properties' => ['phrases' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['verbe', 'personne', 'sujet', 'suite'],
                    'properties' => [
                        'verbe' => ['type' => 'string'],
                        'personne' => ['type' => 'integer', 'enum' => [0, 1, 2, 3, 4, 5]],
                        'sujet' => ['type' => 'string'],
                        'suite' => ['type' => 'string'],
                    ],
                ]]],
            ]]],
        );

        if ($message->stopReason !== 'end_turn') {
            throw new \RuntimeException("L’IA n’a pas produit de résultat utilisable ({$message->stopReason}). Réessaie.");
        }

        $texte = '';
        foreach ($message->content as $bloc) {
            if ($bloc->type === 'text') {
                $texte .= $bloc->text;
            }
        }

        $items = collect(json_decode($texte, true)['phrases'] ?? [])
            ->filter(fn ($x) => in_array($x['verbe'], $verbes, true) && isset(self::SUJETS[$x['personne']]))
            ->take($nombre)->values()->all();

        if (! $items) {
            throw new \RuntimeException('Aucune phrase exploitable n’a été reçue. Réessaie.');
        }

        return $items;
    }
}
