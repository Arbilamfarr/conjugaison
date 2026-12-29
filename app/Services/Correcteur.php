<?php

namespace App\Services;

use App\Models\Exercice;
use App\Support\Conjugueur;

/** Correction côté serveur et préparation des données envoyées à l'élève (sans la solution). */
class Correcteur
{
    public const TYPES = ['qcm', 'saisie', 'classement', 'paires', 'decoupage', 'mots_meles', 'chasse', 'dictee', 'micro', 'roue', 'rapidite', 'explique'];

    private static function norm(mixed $v): string
    {
        $v = is_scalar($v) ? (string) $v : '';
        $v = str_replace('’', "'", mb_strtolower(trim($v)));

        return preg_replace('/\s+/u', ' ', rtrim($v, ' .!?'));
    }

    /** Comparaison d'une phrase dite ou écrite : la ponctuation ne compte pas. */
    private static function phrase(mixed $v): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}\']+/u', ' ', self::norm($v)));
    }

    /** @return array{juste: bool, faux: array} « faux » liste les éléments à reprendre. */
    public static function corriger(Exercice $e, mixed $r): array
    {
        $d = $e->donnees;
        $faux = [];

        switch ($e->type) {
            case 'qcm':
                $juste = self::norm($r) === self::norm($d['reponse']);
                break;
            case 'saisie':
                $juste = in_array(self::norm($r), array_map(self::norm(...), $d['reponses']), true);
                break;
            case 'classement':
                foreach ($d['cartes'] as $i => $c) {
                    if (($r[$i] ?? null) !== $c['colonne']) {
                        $faux[] = $i;
                    }
                }
                $juste = $faux === [];
                break;
            case 'paires':
                foreach ($d['paires'] as $i => [, $droite]) {
                    if (($r[$i] ?? null) !== $droite) {
                        $faux[] = $i;
                    }
                }
                $juste = $faux === [];
                break;
            case 'decoupage':
                $juste = is_numeric($r) && (int) $r === mb_strlen($d['verbe']) - 2;
                break;
            case 'mots_meles':
                $trouves = array_map(self::norm(...), (array) $r);
                $juste = array_diff(array_map(self::norm(...), $d['mots']), $trouves) === [];
                break;
            case 'chasse':
                $juste = is_numeric($r) && (int) $r === (int) $d['erreur'];
                break;
            case 'dictee':
            case 'micro':
                $juste = self::phrase($r) === self::phrase($d['phrase']);
                break;
            case 'roue':
                $c = is_array($r) ? ($d['tirages'][$r['i'] ?? -1] ?? null) : null;
                // La phrase doit commencer par le sujet et le verbe bien conjugué, puis continuer.
                $juste = $c !== null && str_starts_with(self::phrase($r['phrase'] ?? ''), self::phrase($c['sujet'].' '.Conjugueur::forme($c['verbe'], $c['personne'])).' ');
                break;
            case 'explique':
                // Réponse libre : au moins quatre mots. L'élève la compare au modèle, l'enseignant la lit.
                $juste = count(preg_split('/\s+/u', self::phrase($r), -1, PREG_SPLIT_NO_EMPTY)) >= 4;
                break;
            case 'rapidite':
                foreach ($d['questions'] as $i => $q) {
                    if (self::norm($r[$i] ?? '') !== self::norm($q['reponse'])) {
                        $faux[] = $i;
                    }
                }
                $juste = $faux === [];
                break;
            default:
                $juste = false;
        }

        return ['juste' => $juste, 'faux' => $faux];
    }

    public static function solution(Exercice $e): string
    {
        $d = $e->donnees;

        return match ($e->type) {
            'qcm' => $d['reponse'],
            'saisie' => $d['reponses'][0],
            'classement' => collect($d['cartes'])->groupBy('colonne')->map(fn ($c, $col) => "$col : ".$c->pluck('texte')->implode(', '))->implode(' | '),
            'paires' => collect($d['paires'])->map(fn ($p) => "{$p[0]} → {$p[1]}")->implode(', '),
            'decoupage' => mb_substr($d['verbe'], 0, -2).' | '.mb_substr($d['verbe'], -2),
            'mots_meles' => implode(', ', $d['mots']),
            'chasse' => $d['mots'][$d['erreur']].' → '.$d['correction'],
            'dictee', 'micro' => $d['phrase'],
            'roue' => collect($d['tirages'])->map(fn ($c) => $c['sujet'].' '.Conjugueur::forme($c['verbe'], $c['personne']).' …')->implode(' / '),
            'rapidite' => collect($d['questions'])->map(fn ($q) => str_replace('___', $q['reponse'], $q['question']))->implode(', '),
            'explique' => 'Exemple de réponse : '.$d['modele'],
            default => '',
        };
    }

    public static function public(Exercice $e): array
    {
        $d = $e->donnees;
        $donnees = match ($e->type) {
            'qcm' => ['question' => $d['question'], 'choix' => collect($d['choix'])->shuffle()->values(), 'menu' => $d['menu'] ?? false],
            'saisie' => ['question' => $d['question']],
            'classement' => ['colonnes' => $d['colonnes'], 'cartes' => array_column($d['cartes'], 'texte'), 'alerte_s' => $d['alerte_s'] ?? false],
            'paires' => ['gauche' => array_column($d['paires'], 0), 'droite' => collect($d['paires'])->pluck(1)->unique()->shuffle()->values()],
            'decoupage' => ['verbe' => $d['verbe']],
            'mots_meles' => ['grille' => $d['grille'], 'mots' => $d['mots']],
            'chasse' => ['mots' => $d['mots']],
            'dictee' => ['dicte' => $d['phrase']],
            'explique' => ['question' => $d['question']],
            'micro' => ['question' => $d['phrase']],
            'roue' => ['tirages' => array_map(fn ($c) => ['sujet' => $c['sujet'], 'verbe' => $c['verbe']], $d['tirages'])],
            'rapidite' => ['questions' => array_map(fn ($q) => ['question' => $q['question'], 'choix' => collect($q['choix'])->shuffle()->values()], $d['questions'])],
        };

        return ['id' => $e->id, 'type' => $e->type, 'consigne' => $e->consigne, 'duree' => $d['duree'] ?? null] + $donnees;
    }

    /** Vérifie la forme d'un exercice saisi à la main ; renvoie un message ou null. */
    public static function defaut(string $type, mixed $d): ?string
    {
        if (! is_array($d)) {
            return 'Le contenu doit être un objet JSON.';
        }
        $texte = fn ($v) => is_string($v) && trim($v) !== '';
        $liste = fn ($v) => is_array($v) && $v !== [] && array_is_list($v) && collect($v)->every($texte);

        $ok = match ($type) {
            'qcm' => $texte($d['question'] ?? null) && $liste($d['choix'] ?? null) && in_array($d['reponse'] ?? null, $d['choix'], true),
            'saisie' => $texte($d['question'] ?? null) && $liste($d['reponses'] ?? null),
            'classement' => $liste($d['colonnes'] ?? null) && ! empty($d['cartes']) && is_array($d['cartes'])
                && collect($d['cartes'])->every(fn ($c) => $texte($c['texte'] ?? null) && in_array($c['colonne'] ?? null, $d['colonnes'], true)),
            'paires' => ! empty($d['paires']) && is_array($d['paires'])
                && collect($d['paires'])->every(fn ($p) => is_array($p) && $texte($p[0] ?? null) && $texte($p[1] ?? null)),
            'decoupage' => $texte($d['verbe'] ?? null) && mb_strlen($d['verbe']) > 2,
            'mots_meles' => $liste($d['mots'] ?? null) && $liste($d['grille'] ?? null),
            'chasse' => $liste($d['mots'] ?? null) && isset($d['erreur'], $d['mots'][$d['erreur']]) && $texte($d['correction'] ?? null),
            'dictee', 'micro' => $texte($d['phrase'] ?? null),
            'explique' => $texte($d['question'] ?? null) && $texte($d['modele'] ?? null),
            'roue' => ! empty($d['tirages']) && is_array($d['tirages']) && collect($d['tirages'])->every(
                fn ($c) => $texte($c['sujet'] ?? null) && Conjugueur::groupe((string) ($c['verbe'] ?? '')) !== null && in_array($c['personne'] ?? null, range(0, 5), true)),
            'rapidite' => ! empty($d['questions']) && is_array($d['questions']) && collect($d['questions'])->every(
                fn ($q) => $texte($q['question'] ?? null) && $liste($q['choix'] ?? null) && in_array($q['reponse'] ?? null, $q['choix'], true)),
            default => false,
        };

        return $ok ? null : "Le contenu ne correspond pas au format « $type » (vérifie que la bonne réponse figure bien dans les choix).";
    }
}
