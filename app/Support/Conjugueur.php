<?php

namespace App\Support;

/** Présent de l'indicatif des verbes réguliers du 1er et du 2e groupe. */
class Conjugueur
{
    public const PRONOMS = ['je', 'tu', 'il', 'nous', 'vous', 'ils'];

    public const TERMINAISONS = [
        1 => ['e', 'es', 'e', 'ons', 'ez', 'ent'],
        2 => ['is', 'is', 'it', 'issons', 'issez', 'issent'],
    ];

    /** Listes fermées : aucun verbe à changement de radical autre que -cer et -ger. */
    public const VERBES = [
        1 => ['chanter', 'parler', 'jouer', 'danser', 'dessiner', 'écouter', 'regarder', 'travailler', 'chercher',
            'aimer', 'entrer', 'monter', 'fermer', 'sauter', 'marcher', 'porter', 'donner', 'trouver',
            'manger', 'nager', 'ranger', 'voyager', 'partager', 'plonger', 'lancer', 'avancer', 'placer', 'commencer', 'tracer'],
        2 => ['finir', 'choisir', 'grandir', 'réussir', 'obéir', 'réfléchir', 'rougir', 'ralentir', 'grossir',
            'applaudir', 'bâtir', 'nourrir', 'remplir', 'saisir', 'punir', 'guérir', 'salir', 'bondir'],
    ];

    public static function groupe(string $verbe): ?int
    {
        foreach (self::VERBES as $groupe => $liste) {
            if (in_array($verbe, $liste, true)) {
                return $groupe;
            }
        }

        return null;
    }

    public static function radical(string $verbe): string
    {
        return mb_substr($verbe, 0, -2);
    }

    /** @param int $p indice du pronom (0 = je … 5 = ils) */
    public static function forme(string $verbe, int $p): string
    {
        $groupe = self::groupe($verbe) ?? throw new \InvalidArgumentException("Verbe non pris en charge : $verbe");
        $radical = self::radical($verbe);

        if ($groupe === 1 && $p === 3) {
            if (str_ends_with($radical, 'c')) {
                $radical = mb_substr($radical, 0, -1).'ç';
            } elseif (str_ends_with($radical, 'g')) {
                $radical .= 'e';
            }
        }

        return $radical.self::TERMINAISONS[$groupe][$p];
    }

    public static function typeErreur(string $verbe, int $p): string
    {
        if ($p === 3 && preg_match('/[cg]er$/u', $verbe)) {
            return 'radical';
        }

        return self::groupe($verbe) === 2 ? 'groupe' : 'personne';
    }
}
