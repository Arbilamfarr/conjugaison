<?php

namespace Database\Seeders;

use App\Models\Exercice;
use App\Support\Conjugueur;
use Illuminate\Database\Seeder;

/** Contenus repris du dossier de scénarisation pédagogique. */
class ExercicesSeeder extends Seeder
{
    private string $module;

    private int $ordre = 0;

    public function run(): void
    {
        if (Exercice::whereNull('lot_id')->exists()) {
            return;
        }

        $this->pretest();
        $this->entree();
        $this->unite1();
        $this->unite2();
        $this->unite3();
        $this->unite4();
        $this->posttest();
        $this->remediation();
    }

    private function module(string $m): void
    {
        $this->module = $m;
        $this->ordre = 0;
    }

    private function add(string $type, string $consigne, array $donnees, ?string $erreur = null, ?string $explication = null): void
    {
        Exercice::create(['module' => $this->module, 'ordre' => ++$this->ordre] + compact('type', 'consigne', 'donnees', 'erreur', 'explication'));
    }

    private function qcm(string $question, array $choix, string $reponse, ?string $erreur = null, ?string $explication = null, string $consigne = 'Choisis la bonne réponse.'): void
    {
        $this->add('qcm', $consigne, compact('question', 'choix', 'reponse'), $erreur, $explication);
    }

    private function saisie(string $question, array $reponses, ?string $erreur = null, ?string $explication = null, string $consigne = 'Écris ta réponse.'): void
    {
        $this->add('saisie', $consigne, compact('question', 'reponses'), $erreur, $explication);
    }

    /** Question de conjugaison : la réponse et l'explication viennent du conjugueur. */
    private function conjugue(string $sujet, string $verbe, int $p, string $suite = '', ?array $choix = null): void
    {
        $forme = Conjugueur::forme($verbe, $p);
        $g = Conjugueur::groupe($verbe);
        $erreur = Conjugueur::typeErreur($verbe, $p);
        $explication = "Avec « $sujet », un verbe du ".($g === 1 ? '1er' : '2e').' groupe prend -'.Conjugueur::TERMINAISONS[$g][$p]." : $forme.";
        $question = trim($sujet.($sujet === 'J’' ? '' : ' ')."___ $suite")." ($verbe)";

        $choix
            ? $this->qcm($question, $choix, $forme, $erreur, $explication, 'Choisis la bonne forme du verbe.')
            : $this->saisie($question, [$forme], $erreur, $explication, 'Écris le verbe au présent.');
    }

    private function classement(string $consigne, array $colonnes, ?string $erreur, string $explication, ?int $duree = null): void
    {
        $cartes = [];
        foreach ($colonnes as $colonne => $textes) {
            foreach ($textes as $texte) {
                $cartes[] = ['texte' => $texte, 'colonne' => $colonne];
            }
        }
        shuffle($cartes);
        $this->add('classement', $consigne, ['colonnes' => array_keys($colonnes), 'cartes' => $cartes, 'duree' => $duree], $erreur, $explication);
    }

    private function pretest(): void
    {
        $this->module('pretest');
        $this->conjugue('Je', 'manger', 0, '', ['mange', 'manges', 'mangent']);
        $this->conjugue('Tu', 'finir', 1, '', ['finis', 'finit', 'finissons']);
        $this->qcm('___ joue.', ['Il', 'Je suis', 'Nous'], 'Il', 'personne');
        $this->conjugue('Nous', 'choisir', 3, '', ['choisissons', 'choisissez', 'choisit']);
        $this->qcm('___ grandissent.', ['Ils', 'Je', 'Elle'], 'Ils', 'personne');
        $this->conjugue('Tu', 'chanter', 1, '', ['chantes', 'chante', 'chantent']);
        $this->classement('Place chaque verbe dans son groupe.', ['1er groupe' => ['parler', 'sauter', 'dessiner'], '2e groupe' => ['finir', 'obéir', 'rougir']], 'groupe', '1er groupe : -er. 2e groupe : -ir avec un participe en -issant.');
    }

    private function entree(): void
    {
        $this->module('entree');
        $this->saisie('Dans « Je mange », quel est le verbe ?', ['mange'], 'identification');
        $this->qcm('Lequel est un verbe du 1er groupe ?', ['aller', 'venir', 'sauter', 'finir'], 'sauter', 'groupe');
        $this->qcm('Lequel est un verbe du 2e groupe ?', ['partir', 'choisir', 'chercher', 'lire'], 'choisir', 'groupe');
        $this->saisie('Dans « Nous jouons », quel est le sujet ?', ['nous'], 'identification');
        $this->qcm('« Tu » correspond à la…', ['1re personne du singulier', '2e personne du pluriel', '2e personne du singulier'], '2e personne du singulier', 'personne');

        $this->module('remediation_entree');
        $aide = 'Le verbe dit ce que l’on fait. Le sujet répond à la question « qui est-ce qui ? ».';
        $this->classement('Verbe ou pas verbe ? Range les mots.', ['verbe' => ['chanter', 'courir', 'jouent', 'finissons'], 'non verbe' => ['table', 'joli', 'école', 'vite']], 'identification', $aide);
        $this->qcm('Dans « Le chat mange une souris », quel est le verbe ?', ['chat', 'mange', 'souris'], 'mange', 'identification', $aide);
        $this->qcm('Dans « Le chat mange une souris », quel est le sujet ?', ['Le chat', 'mange', 'une souris'], 'Le chat', 'identification', $aide);
        $this->saisie('Dans « Les enfants finissent leurs devoirs », quel est le verbe ?', ['finissent'], 'identification', $aide);
        $this->saisie('Dans « Tu regardes un film », quel est le sujet ?', ['tu'], 'identification', $aide);
    }

    private function unite1(): void
    {
        $this->module('unite1');
        $mots = ['chanter', 'finir', 'manger', 'choisir', 'parler', 'obéir', 'jouer', 'grandir'];
        $this->add('mots_meles', 'Trouve les 8 infinitifs cachés : touche la première puis la dernière lettre.', ['mots' => $mots, 'grille' => $this->grille($mots), 'duree' => 420], 'identification', 'Un infinitif est la forme de base du verbe, non conjuguée.');
        $this->classement('Glisse chaque verbe dans la bonne colonne.', [
            '1er groupe' => ['parler', 'manger', 'écouter', 'jouer', 'dessiner', 'lancer'],
            '2e groupe' => ['finir', 'choisir', 'obéir', 'réfléchir', 'réussir', 'grandir'],
        ], 'groupe', 'Pense à la terminaison du verbe : -er ou -ir (avec -issant).', 480);
        foreach (['danser', 'rougir', 'parler', 'choisir', 'entrer', 'ralentir'] as $v) {
            $this->add('decoupage', 'Touche l’endroit qui sépare le radical de la terminaison.', ['verbe' => $v, 'duree' => 60], 'identification', 'Le radical porte le sens ; la terminaison (-er ou -ir) indique le groupe.');
        }
        $this->qcm('Quel est le groupe de « obéir » ?', ['1er groupe', '2e groupe'], '2e groupe', 'groupe', 'obéir → obéissant : 2e groupe.');
        $this->qcm('Quel est le groupe de « placer » ?', ['1er groupe', '2e groupe'], '1er groupe', 'groupe', 'placer se termine par -er.');
        $this->qcm('« partir » est un verbe du 2e groupe.', ['Vrai', 'Faux'], 'Faux', 'groupe', 'On dit « partant », pas « partissant » : partir n’est pas du 2e groupe.', 'Vrai ou faux ?');
        $this->qcm('« regarder » est un verbe du 1er groupe.', ['Vrai', 'Faux'], 'Vrai', 'groupe', 'regarder se termine par -er.', 'Vrai ou faux ?');
        $this->saisie('Nous chantons → infinitif : ___', ['chanter'], 'identification', 'Nous chantons vient de « chanter ».', 'Écris l’infinitif.');
        $this->saisie('Vous finissez → infinitif : ___', ['finir'], 'identification', 'Vous finissez vient de « finir ».', 'Écris l’infinitif.');
    }

    private function unite2(): void
    {
        $this->module('unite2');
        $this->add('paires', 'Relie chaque pronom à sa terminaison.', ['paires' => [['Je', '-e'], ['Tu', '-es'], ['Nous', '-ons'], ['Vous', '-ez'], ['Ils', '-ent']]], 'personne', 'Je -e, tu -es, il -e, nous -ons, vous -ez, ils -ent.');
        $this->conjugue('Vous', 'regarder', 4, 'un film.', ['regardez', 'regardons']);
        $this->conjugue('Elle', 'danser', 2, 'très bien.', ['danse', 'danses']);
        $this->conjugue('Nous', 'nager', 3, 'dans la piscine.', ['nageons', 'nagons']);
        $this->conjugue('Tu', 'aimer', 1, 'le chocolat.', ['aimes', 'aime']);
        $this->conjugue('Nous', 'lancer', 3, 'le ballon.', ['lançons', 'lancons']);
        $this->conjugue('Je', 'travailler', 0, 'tous les matins.');
        $this->conjugue('Tu', 'écouter', 1, 'de la musique.');
        $this->conjugue('Il', 'chercher', 2, 'ses clés.');
        $this->conjugue('Nous', 'voyager', 3, 'en train.');
        $this->conjugue('Vous', 'parler', 4, 'fort.');
        $this->conjugue('Elles', 'dessiner', 5, 'un paysage.');
        $this->conjugue('Nous', 'avancer', 3, 'rapidement.');
        $this->conjugue('Je', 'ranger', 0, 'ma chambre.');
        $this->conjugue('On', 'fermer', 2, 'la porte.');
    }

    private function unite3(): void
    {
        $this->module('unite3');
        $this->saisie('Les enfants grandissent vite. Quel est le verbe ?', ['grandissent'], 'identification', 'Le verbe est « grandissent ».');
        $this->conjugue('Nous', 'finir', 3, '', ['finons', 'finissons', 'finit']);
        $this->add('paires', 'Associe chaque pronom à la forme de « choisir ».', ['paires' => [['Je', 'choisis'], ['Il', 'choisit'], ['Nous', 'choisissons'], ['Vous', 'choisissez'], ['Ils', 'choisissent']]], 'groupe', 'Avec nous, vous, ils, on ajoute -iss-.');
        $this->saisie('Il finit son travail. → Nous ___', ['finissons notre travail', 'nous finissons notre travail'], 'groupe', 'Nous finissons notre travail.', 'Transforme la phrase avec « nous ».');
        $this->add('micro', 'Prononce la phrase au micro.', ['phrase' => 'Nous finissons notre travail.'], 'groupe', 'On entend « iss » : nous fi-nis-sons.');
        $this->conjugue('Tu', 'grandir', 1);
        $this->conjugue('Nous', 'choisir', 3);
        $this->conjugue('Ils', 'réussir', 5);
        $this->saisie('Corrige : « Nous finons »', ['nous finissons', 'finissons'], 'groupe', 'Toujours penser au -iss- avec nous.', 'Corrige l’erreur.');
        $this->saisie('Corrige : « Ils choisent »', ['ils choisissent', 'choisissent'], 'groupe', 'Toujours penser au -iss- avec ils.', 'Corrige l’erreur.');
    }

    /** Question courte du jeu de rapidité. */
    private function eclair(string $sujet, string $verbe, int $p): array
    {
        $bonne = Conjugueur::forme($verbe, $p);
        $autres = array_values(array_diff(array_unique(array_map(fn ($x) => Conjugueur::forme($verbe, $x), range(0, 5))), [$bonne]));

        return ['question' => "$sujet ___ ($verbe)", 'choix' => [$bonne, $autres[0], $autres[1]], 'reponse' => $bonne];
    }

    private function unite4(): void
    {
        $this->module('unite4');
        $this->conjugue('Je', 'manger', 0, 'une pomme.');
        $this->conjugue('Nous', 'finir', 3, 'nos devoirs.');
        $this->conjugue('Tu', 'aimer', 1, 'le sport.');
        $this->saisie('Fais une phrase : nous + finir + notre travail', ['nous finissons notre travail'], 'groupe', 'Nous finissons notre travail.', 'Écris la phrase complète.');
        $this->saisie('Fais une phrase : je + parler + à mon ami', ['je parle à mon ami'], 'personne', 'Je parle à mon ami.', 'Écris la phrase complète.');
        $this->saisie('Fais une phrase : ils + choisir + un livre', ['ils choisissent un livre'], 'groupe', 'Ils choisissent un livre.', 'Écris la phrase complète.');
        $this->add('dictee', 'Dictée : écoute la phrase, puis écris-la.', ['phrase' => 'Les enfants jouent dans la cour.'], 'personne', 'Sujet « les enfants » (ils) : jouent.');
        $this->add('dictee', 'Dictée : écoute la phrase, puis écris-la.', ['phrase' => 'Nous finissons notre dessin.'], 'groupe', 'Avec « nous », finir prend -issons.');
        $this->add('roue', 'Tourne la roue, puis écris une phrase avec ce sujet et ce verbe.', ['tirages' => [
            ['sujet' => 'Nous', 'verbe' => 'finir', 'personne' => 3], ['sujet' => 'Je', 'verbe' => 'parler', 'personne' => 0],
            ['sujet' => 'Tu', 'verbe' => 'choisir', 'personne' => 1], ['sujet' => 'Vous', 'verbe' => 'chanter', 'personne' => 4],
            ['sujet' => 'Ils', 'verbe' => 'grandir', 'personne' => 5], ['sujet' => 'Elle', 'verbe' => 'danser', 'personne' => 2],
        ]], 'personne', 'Commence par le sujet, conjugue le verbe, puis termine ta phrase.');
        $this->add('rapidite', 'Jeu de rapidité : réponds avant la fin du temps !', ['duree' => 60, 'questions' => [
            $this->eclair('Nous', 'finir', 3), $this->eclair('Tu', 'aimer', 1), $this->eclair('Ils', 'choisir', 5),
            $this->eclair('Vous', 'jouer', 4), $this->eclair('Elle', 'grandir', 2), $this->eclair('Je', 'danser', 0),
        ]], 'personne', 'Regarde d’abord le sujet, puis choisis la terminaison.');
        $this->add('chasse', 'Un verbe est mal conjugué. Touche-le.', ['mots' => ['Les', 'élèves', 'arrivent.', 'Ils', 'choisisent', 'un', 'livre.'], 'erreur' => 4, 'correction' => 'choisissent'], 'groupe', 'Avec « ils », choisir prend -issent.');
        $this->add('chasse', 'Un verbe est mal conjugué. Touche-le.', ['mots' => ['Tu', 'chante', 'et', 'nous', 'dansons.'], 'erreur' => 1, 'correction' => 'chantes'], 'personne', 'Avec « tu », on met un « s » : chantes.');
    }

    private function posttest(): void
    {
        $this->module('posttest');
        $this->conjugue('Je', 'jouer', 0);
        $this->conjugue('Nous', 'parler', 3);
        $this->conjugue('Tu', 'finir', 1);
        $this->conjugue('Ils', 'choisir', 5);
        $this->conjugue('Vous', 'manger', 4);
        $this->conjugue('Il', 'grossir', 2);
        $this->conjugue('Nous', 'commencer', 3);
        $this->conjugue('Nous', 'partager', 3);
        $this->qcm('___ mangeons.', ['Nous', 'Ils', 'Vous'], 'Nous', 'personne', null, 'Trouve le sujet.');
        $this->qcm('___ finissent.', ['Ils', 'Vous', 'Il'], 'Ils', 'personne', null, 'Trouve le sujet.');
        $this->qcm('Dans « Nous finissons », la terminaison est…', ['issons', 'ssons', 'ons'], 'issons', 'groupe');
        $this->qcm('Dans « Tu parles », la terminaison est…', ['es', 's', 'les'], 'es', 'personne');
        $this->qcm('Quelle phrase est juste ?', ['Ils finissent.', 'Ils finisent.', 'Ils finisses.'], 'Ils finissent.', 'groupe');
        $this->add('chasse', 'Un verbe est mal conjugué. Touche-le.', ['mots' => ['Nous', 'mangons', 'une', 'soupe', 'chaude.'], 'erreur' => 1, 'correction' => 'mangeons'], 'radical', 'On garde le « e » : nous mangeons.');
        $this->add('chasse', 'Un verbe est mal conjugué. Touche-le.', ['mots' => ['Le', 'matin,', 'tu', 'range', 'ton', 'sac.'], 'erreur' => 3, 'correction' => 'ranges'], 'personne', 'Avec « tu » : ranges.');
    }

    private function remediation(): void
    {
        $this->module('remediation');
        // Erreur de groupe : module flash « nous -issons ».
        foreach ([['Nous', 'finir', 3], ['Vous', 'choisir', 4], ['Nous', 'grandir', 3], ['Ils', 'obéir', 5], ['Nous', 'réfléchir', 3]] as [$s, $v, $p]) {
            $this->conjugue($s, $v, $p);
        }
        // Erreur de personne : tri « sujet / terminaison » avec alerte sur le « s » de la 2e personne.
        $this->classement('Tu ou il ? Attention au « s » !', ['tu' => ['chantes', 'joues', 'sautes'], 'il' => ['danse', 'porte', 'ferme']], 'personne', 'Avec « tu », le verbe prend toujours un « s ».');
        $this->conjugue('Tu', 'porter', 1);
        $this->conjugue('Tu', 'marcher', 1);
        $this->conjugue('Ils', 'trouver', 5);
        // Radicaux en -ger et -cer : vrai ou faux.
        foreach ([['Nous mangeons.', 'Vrai'], ['Nous lancons.', 'Faux'], ['Nous nageons.', 'Vrai'], ['Nous commencons.', 'Faux'], ['Nous rangons.', 'Faux']] as [$phrase, $r]) {
            $this->qcm($phrase, ['Vrai', 'Faux'], $r, 'radical', 'Devant « o » : -ger garde un « e », -cer prend une cédille (ç).', 'Cette phrase est-elle bien écrite ?');
        }
        $this->qcm('Dans « Elle chante », quel est le verbe ?', ['Elle', 'chante'], 'chante', 'identification', 'Le verbe dit ce que l’on fait.');
    }

    /** Grille 10×10 déterministe : horizontal, vertical et diagonale. */
    private function grille(array $mots): array
    {
        // [ligne, colonne, pas ligne, pas colonne] pour chaque mot, dans l'ordre de la liste.
        $places = [[0, 0, 0, 1], [1, 9, 1, 0], [2, 0, 1, 0], [9, 0, 0, 1], [1, 1, 0, 1], [2, 2, 1, 1], [3, 7, 1, 0], [8, 1, 0, 1]];
        $g = array_fill(0, 10, array_fill(0, 10, null));
        foreach ($mots as $i => $mot) {
            [$l, $c, $dl, $dc] = $places[$i];
            foreach (mb_str_split(mb_strtoupper($mot)) as $k => $lettre) {
                [$y, $x] = [$l + $k * $dl, $c + $k * $dc];
                if ($y > 9 || $x > 9 || ($g[$y][$x] !== null && $g[$y][$x] !== $lettre)) {
                    throw new \LogicException("Mot mal placé : $mot");
                }
                $g[$y][$x] = $lettre;
            }
        }
        $alphabet = 'ABCDEFGHIJLMNOPRSTUV';

        return array_map(fn ($ligne) => implode('', array_map(fn ($c) => $c ?? $alphabet[random_int(0, 19)], $ligne)), $g);
    }
}
