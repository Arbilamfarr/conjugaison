<?php

namespace App\Services;

use App\Models\Exercice;
use App\Models\User;

/** Règles d'orientation et de déblocage décrites dans le cahier des charges. */
class Progression
{
    public const UNITES = ['unite1', 'unite2', 'unite3', 'unite4'];

    /** Meilleur pourcentage obtenu par module. */
    public static function scores(User $u): array
    {
        return $u->tentatives()->whereNotNull('terminee_le')
            ->selectRaw('module, max(pourcentage) as meilleur')
            ->groupBy('module')->pluck('meilleur', 'module')->map(fn ($v) => (int) $v)->all();
    }

    public static function reussi(array $scores, string $module): bool
    {
        return isset($scores[$module]) && $scores[$module] >= config("parcours.$module.seuil");
    }

    /**
     * Toutes les étapes restent ouvertes : le parcours conseille, il ne bloque pas.
     *
     * @return array<string, 'fait'|'ouvert'>
     */
    public static function etats(User $u): array
    {
        $s = self::scores($u);
        $etats = [];
        foreach (array_keys(config('parcours')) as $m) {
            // Le prétest et le test d'entrée sont passés une fois faits, quel que soit le score.
            $fait = in_array($m, ['pretest', 'entree'], true) ? isset($s[$m]) : self::reussi($s, $m);
            $etats[$m] = $fait ? 'fait' : 'ouvert';
        }

        return $etats;
    }

    /** Met à jour le parcours après un test d'orientation. */
    public static function orienter(User $u, string $module, int $pct): void
    {
        if ($module === 'entree') {
            $u->parcours = $pct < 50 ? 'soutien' : ($pct > 80 ? 'avance' : 'standard');
        } elseif ($module === 'remediation_entree' && $pct >= 50 && $u->parcours === 'soutien') {
            $u->parcours = 'standard';
        }
        $u->save();
    }

    public static function niveau(int $pct): string
    {
        return match (true) {
            $pct >= 90 => 'Très bonne maîtrise',
            $pct >= 70 => 'Maîtrise satisfaisante',
            $pct >= 50 => 'Maîtrise fragile',
            default => 'Maîtrise insuffisante',
        };
    }

    /** Exercices proposés pour un module ; les révisions ciblent les erreurs du test final. */
    public static function exercices(User $u, string $module): array
    {
        $base = Exercice::where('statut', 'valide')->where('module', $module);

        if ($module !== 'remediation') {
            return $base->orderBy('ordre')->orderBy('id')->pluck('id')->all();
        }

        $dernier = $u->tentatives()->where('module', 'posttest')->whereNotNull('terminee_le')->latest('id')->first();
        $erreurs = $dernier ? $dernier->reponses()->where('juste_premier', false)->pluck('erreur')->filter()->unique()->all() : [];
        $cibles = (clone $base)->whereIn('erreur', $erreurs)->inRandomOrder()->limit(12)->pluck('id')->all();

        return $cibles ?: $base->inRandomOrder()->limit(10)->pluck('id')->all();
    }

    public static function badges(User $u): array
    {
        $s = self::scores($u);
        $badges = [
            ['nom' => 'Premier pas', 'aide' => 'Termine le prétest', 'ok' => isset($s['pretest'])],
            ['nom' => 'Détective des groupes', 'aide' => 'Réussis l’unité 1', 'ok' => self::reussi($s, 'unite1')],
            ['nom' => 'Champion du 1er groupe', 'aide' => 'Réussis l’unité 2', 'ok' => self::reussi($s, 'unite2')],
            ['nom' => 'Champion du 2e groupe', 'aide' => 'Réussis l’unité 3', 'ok' => self::reussi($s, 'unite3')],
            ['nom' => 'Plume d’or', 'aide' => 'Réussis l’unité 4', 'ok' => self::reussi($s, 'unite4')],
            ['nom' => 'Maître conjugueur', 'aide' => '80 % au test final', 'ok' => self::reussi($s, 'posttest')],
        ];

        return $badges;
    }
}
