<?php

namespace Database\Seeders;

use App\Models\Exercice;
use Illuminate\Database\Seeder;

/** Activités complémentaires ; peut être relancé sur une base déjà remplie sans rien effacer. */
class ComplementSeeder extends Seeder
{
    private array $ordres = [];

    public function run(): void
    {
        // Unité 2 : texte à trous (menus déroulants) et relier le sujet au verbe.
        foreach ([['Les filles ___ dans le jardin.', ['jouent', 'joue', 'joues'], 'jouent', 'Sujet « les filles » (elles) : -ent.'],
            ['Tu ___ une belle histoire.', ['racontes', 'raconte', 'racontent'], 'racontes', 'Avec « tu » : -es.']] as [$q, $choix, $r, $x]) {
            $this->add('unite2', 'qcm', 'Complète le texte à trous.', ['question' => $q, 'choix' => $choix, 'reponse' => $r, 'menu' => true], 'personne', $x);
        }
        $this->add('unite2', 'paires', 'Relie chaque sujet à son verbe.', ['paires' => [['Mon frère', 'dessine'], ['Nous', 'chantons'], ['Les élèves', 'écoutent'], ['Tu', 'marches'], ['Vous', 'sautez']]], 'personne', 'Cherche la terminaison qui va avec la personne du sujet.');
        $this->add('unite2', 'explique', 'Explique la règle.', ['question' => 'Pourquoi écrit-on « nous mangeons » avec un e ?', 'modele' => 'On garde le e devant o pour entendre le son [j].'], 'radical', 'Compare ta réponse avec l’exemple.');
        $this->add('unite3', 'explique', 'Résume la règle.', ['question' => 'Comment reconnaît-on un verbe du 2e groupe ?', 'modele' => 'Il se termine par -ir et son participe présent se termine par -issant.'], 'groupe', 'Compare ta réponse avec l’exemple.');

        // Test final : terminaisons pièges et homophones.
        foreach ([['Vous ___ une chanson.', ['chantez', 'chanter', 'chanté'], 'chantez', 'personne', 'Avec « vous » : -ez. « chanter » et « chanté » se prononcent pareil.'],
            ['Les oiseaux ___ tôt.', ['chantent', 'chante', 'chantes'], 'chantent', 'personne', 'On entend pareil, mais au pluriel on écrit -ent.'],
            ['Tu ___ ton cartable.', ['ranges', 'range', 'rangent'], 'ranges', 'personne', 'Avec « tu » : -es.']] as [$q, $choix, $r, $e, $x]) {
            $this->add('posttest', 'qcm', 'Attention aux terminaisons qui se prononcent pareil.', ['question' => $q, 'choix' => $choix, 'reponse' => $r], $e, $x);
        }

        // Remédiation « personne » : alerte visuelle sur le « s ».
        $tri = Exercice::where('module', 'remediation')->where('type', 'classement')->whereNull('lot_id')->first();
        if ($tri) {
            $tri->update(['donnees' => ['alerte_s' => true] + $tri->donnees]);
        }
    }

    private function add(string $module, string $type, string $consigne, array $donnees, string $erreur, string $explication): void
    {
        $this->ordres[$module] = ($this->ordres[$module] ?? 50) + 1;
        $existe = Exercice::where('module', $module)->where('type', $type)->get()
            ->contains(fn ($e) => ($e->donnees['question'] ?? $e->donnees['paires'] ?? null) == ($donnees['question'] ?? $donnees['paires']));
        if (! $existe) {
            Exercice::create(['module' => $module, 'ordre' => $this->ordres[$module]] + compact('type', 'consigne', 'donnees', 'erreur', 'explication'));
        }
    }
}
