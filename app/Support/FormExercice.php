<?php

namespace App\Support;

/** Passage entre un formulaire simple et le contenu d'un exercice, sans écrire de code. */
class FormExercice
{
    /** Types que l'enseignant peut créer. */
    public const CREABLES = [
        'qcm' => 'Choix multiple',
        'saisie' => 'Réponse à écrire',
        'dictee' => 'Dictée',
        'paires' => 'Relier par paires',
        'classement' => 'Classer dans des colonnes',
        'explique' => 'Question à expliquer',
    ];

    /** Types modifiables par le formulaire ; les autres gardent l'édition avancée. */
    public static function simple(string $type): bool
    {
        return isset(self::CREABLES[$type]) || in_array($type, ['micro', 'decoupage'], true);
    }

    private static function lignes(mixed $texte): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $texte)), fn ($l) => $l !== ''));
    }

    /** Valeurs à afficher dans le formulaire. */
    public static function champs(string $type, array $d): array
    {
        return match ($type) {
            'qcm' => ['question' => $d['question'] ?? '', 'reponse' => $d['reponse'] ?? '',
                'autres' => implode("\n", array_diff($d['choix'] ?? [], [$d['reponse'] ?? null]))],
            'saisie' => ['question' => $d['question'] ?? '', 'reponses' => implode("\n", $d['reponses'] ?? [])],
            'dictee', 'micro' => ['phrase' => $d['phrase'] ?? ''],
            'explique' => ['question' => $d['question'] ?? '', 'modele' => $d['modele'] ?? ''],
            'decoupage' => ['verbe' => $d['verbe'] ?? ''],
            'paires' => ['lignes' => implode("\n", array_map(fn ($p) => "{$p[0]} = {$p[1]}", $d['paires'] ?? []))],
            'classement' => ['lignes' => implode("\n", array_map(fn ($c) => "{$c['texte']} = {$c['colonne']}", $d['cartes'] ?? []))],
            default => [],
        };
    }

    /** Contenu construit à partir de la saisie ; les réglages existants sont conservés. */
    public static function donnees(string $type, array $s, array $ancien = []): array
    {
        $t = fn (string $cle) => trim((string) ($s[$cle] ?? ''));
        $paires = fn () => array_values(array_filter(array_map(
            fn ($l) => str_contains($l, '=') ? array_map('trim', explode('=', $l, 2)) : null,
            self::lignes($s['lignes'] ?? ''))));

        $d = match ($type) {
            'qcm' => ['question' => $t('question'), 'reponse' => $t('reponse'),
                'choix' => $t('reponse') === '' ? [] : array_values(array_unique(array_merge([$t('reponse')], self::lignes($s['autres'] ?? ''))))],
            'saisie' => ['question' => $t('question'), 'reponses' => self::lignes($s['reponses'] ?? '')],
            'dictee', 'micro' => ['phrase' => $t('phrase')],
            'explique' => ['question' => $t('question'), 'modele' => $t('modele')],
            'decoupage' => ['verbe' => $t('verbe')],
            'paires' => ['paires' => $paires()],
            'classement' => [
                'colonnes' => array_values(array_unique(array_column($paires(), 1))),
                'cartes' => array_map(fn ($p) => ['texte' => $p[0], 'colonne' => $p[1]], $paires()),
            ],
            default => [],
        };

        return $d + $ancien;
    }
}
