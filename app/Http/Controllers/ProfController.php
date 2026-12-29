<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Exercice;
use App\Models\Lot;
use App\Models\Reponse;
use App\Models\User;
use App\Services\Correcteur;
use App\Services\Generateur;
use App\Support\FormExercice;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfController extends Controller
{
    public const ERREURS = [
        'identification' => ['Repérer le verbe et le sujet', 'Atelier : entourer le verbe, puis demander « qui est-ce qui ? ».'],
        'groupe' => ['Groupe du verbe et -iss-', 'Atelier : participe présent en -issant, puis « nous finissons, vous finissez ».'],
        'personne' => ['Accord avec la personne', 'Atelier : tri « sujet / terminaison », en insistant sur le « s » de « tu ».'],
        'radical' => ['Radicaux en -cer et -ger', 'Atelier : vrai ou faux sur « nous mangeons, nous lançons ».'],
    ];

    public function tableau(Request $request)
    {
        $classe = Classe::find((int) $request->query('classe'));
        $eleves = User::where('role', 'eleve')->orderBy('name')
            ->when($classe, fn ($q) => $q->where('classe_id', $classe->id))->with('classe')
            ->with(['tentatives' => fn ($q) => $q->whereNotNull('terminee_le')->orderBy('id')])->get();

        $erreursParType = Reponse::whereNotNull('erreur')->where('juste_premier', false)
            ->whereIn('tentatives.user_id', $eleves->pluck('id'))
            ->join('tentatives', 'tentatives.id', '=', 'reponses.tentative_id')
            ->selectRaw('reponses.erreur as type, tentatives.user_id, count(*) as n')
            ->groupBy('reponses.erreur', 'tentatives.user_id')->get()->groupBy('type');

        // Groupes de besoin : au moins deux erreurs du même type.
        $ateliers = collect(self::ERREURS)->map(fn ($info, $type) => [
            'titre' => $info[0],
            'conseil' => $info[1],
            'total' => (int) ($erreursParType[$type] ?? collect())->sum('n'),
            'eleves' => $eleves->whereIn('id', ($erreursParType[$type] ?? collect())->where('n', '>=', 2)->pluck('user_id'))->pluck('name'),
        ])->sortByDesc('total');

        $frequentes = Reponse::where('juste_premier', false)
            ->whereHas('tentative', fn ($q) => $q->whereIn('user_id', $eleves->pluck('id')))->selectRaw('exercice_id, count(*) as n')
            ->groupBy('exercice_id')->orderByDesc('n')->limit(8)->with('exercice')->get();

        return view('prof.tableau', compact('eleves', 'ateliers', 'frequentes') + [
            'attente' => Lot::where('statut', 'en_attente')->count(),
            'classes' => Classe::orderBy('nom')->get(),
            'classe' => $classe,
        ]);
    }

    public function eleve(User $eleve)
    {
        abort_unless($eleve->role === 'eleve', 404);

        return view('prof.eleve', [
            'eleve' => $eleve,
            'tentatives' => $eleve->tentatives()->whereNotNull('terminee_le')->latest('id')->get(),
            'erreurs' => Reponse::with('exercice')->where('juste_premier', false)
                ->whereHas('tentative', fn ($q) => $q->where('user_id', $eleve->id))->latest('id')->limit(30)->get(),
            'explications' => Reponse::with('exercice')
                ->whereHas('exercice', fn ($q) => $q->where('type', 'explique'))
                ->whereHas('tentative', fn ($q) => $q->where('user_id', $eleve->id))->latest('id')->limit(10)->get(),
        ]);
    }

    public function exercices(Request $request)
    {
        $module = $request->query('module');
        $module = is_string($module) && config("parcours.$module") ? $module : 'pretest';

        return view('prof.exercices', ['module' => $module, 'exercices' => Exercice::where('module', $module)->where('statut', 'valide')->orderBy('ordre')->orderBy('id')->get()]);
    }

    public function guide()
    {
        return view('prof.guide', ['parModule' => Exercice::where('statut', 'valide')->orderBy('ordre')->get()->groupBy('module')]);
    }

    public function contenus()
    {
        return view('prof.contenus', ['lots' => Lot::withCount('exercices')->latest('id')->get()]);
    }

    public function generer(Request $request)
    {
        $d = $request->validate([
            'module' => ['required', Rule::in(['unite2', 'unite3', 'unite4', 'remediation'])],
            'groupe' => 'required|in:1,2,mixte',
            'nombre' => 'required|integer|min:2|max:20',
            'source' => 'required|in:generateur,ia',
        ]);
        $ia = $d['source'] === 'ia';
        if ($ia && ! Generateur::iaDisponible()) {
            return back()->withErrors(['source' => 'L’IA n’est pas configurée : ajoute ANTHROPIC_API_KEY dans le fichier .env.']);
        }
        // L'unité 2 ne porte que sur le 1er groupe, l'unité 3 que sur le 2e.
        $groupe = match ($d['module']) {
            'unite2' => '1', 'unite3' => '2', default => $d['groupe'],
        };

        try {
            $lot = Generateur::creer($d['module'], $groupe, (int) $d['nombre'], $ia);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['source' => 'La génération a échoué : '.$e->getMessage()]);
        }

        return redirect()->route('prof.lot', $lot);
    }

    public function lot(Lot $lot)
    {
        return view('prof.lot', ['lot' => $lot->load('exercices')]);
    }

    /** Seul un enseignant peut publier un lot. La grille d'évaluation l'aide à juger, sans le bloquer. */
    public function evaluer(Request $request, Lot $lot)
    {
        abort_unless($lot->statut === 'en_attente', 409);

        if ($request->input('action') === 'rejeter') {
            $lot->update(['statut' => 'rejete', 'valide_par' => $request->user()->id, 'valide_le' => now()]);
            $lot->exercices()->update(['statut' => 'rejete']);

            return redirect()->route('prof.contenus')->with('message', 'Lot rejeté : les élèves ne le verront pas.');
        }

        if (! $lot->exercices()->where('statut', '!=', 'rejete')->exists()) {
            return back()->withErrors(['grille' => 'Tous les exercices ont été retirés : rejette le lot.']);
        }

        $criteres = collect(config('grille.dimensions'))->flatMap(fn ($d) => array_keys($d['criteres']));
        // Les numéros de critères contiennent un point : on les encode avec « _ » dans le formulaire.
        $request->validate($criteres->mapWithKeys(fn ($c) => ['notes.'.str_replace('.', '_', $c) => 'nullable|integer|between:0,3'])->all());
        $notes = $criteres->mapWithKeys(fn ($c) => [$c => $request->input('notes.'.str_replace('.', '_', $c))])
            ->filter(fn ($n) => $n !== null && $n !== '')->map(fn ($n) => (int) $n)->all();

        // Le score n'est calculé que si toute la grille est remplie.
        $score = null;
        if (count($notes) === $criteres->count()) {
            $score = (int) round(collect(config('grille.dimensions'))
                ->sum(fn ($d) => $d['poids'] * collect(array_keys($d['criteres']))->avg(fn ($c) => $notes[$c]) / 3));
        }

        $lot->update(['notes' => $notes ?: null, 'score' => $score, 'statut' => 'valide', 'valide_par' => $request->user()->id, 'valide_le' => now()]);
        $lot->exercices()->where('statut', 'en_attente')->update(['statut' => 'valide']);

        return redirect()->route('prof.contenus')->with('message', 'Lot publié : les élèves peuvent faire ces exercices.');
    }

    public function ajouterExercice(Request $request)
    {
        $d = $request->validate([
            'module' => ['required', Rule::in(array_keys(config('parcours')))],
            'type' => ['required', Rule::in(array_keys(FormExercice::CREABLES))],
            'consigne' => 'required|string|max:255',
            'explication' => 'nullable|string|max:1000',
            'erreur' => ['nullable', Rule::in(array_keys(self::ERREURS))],
        ]);
        $donnees = FormExercice::donnees($d['type'], $request->all());
        if ($this->defaut($d['type'], $donnees)) {
            return back()->withInput()->withErrors(['exercice' => 'L’exercice est incomplet : remplis les champs qui correspondent au type choisi.']);
        }
        Exercice::create($d + [
            'donnees' => $donnees, 'statut' => 'valide',
            'ordre' => (int) Exercice::where('module', $d['module'])->max('ordre') + 1,
        ]);

        return redirect()->route('prof.exercices', ['module' => $d['module']])->with('message', 'Exercice ajouté.');
    }

    private function defaut(string $type, array $d): ?string
    {
        $incomplet = match ($type) {
            'qcm' => count($d['choix'] ?? []) < 2,
            'classement' => count($d['colonnes'] ?? []) < 2,
            default => false,
        };

        return $incomplet ? 'Il faut au moins deux réponses ou deux colonnes différentes.' : Correcteur::defaut($type, $d);
    }

    public function modifier(Request $request, Exercice $exercice)
    {
        $d = $request->validate(['consigne' => 'required|string|max:255', 'donnees' => 'nullable|json', 'explication' => 'nullable|string|max:1000']);
        $donnees = isset($d['donnees'])
            ? json_decode($d['donnees'], true)
            : FormExercice::donnees($exercice->type, $request->all(), $exercice->donnees);
        if (! is_array($donnees)) {
            return back()->withErrors(['exercice' => 'Le contenu doit être un objet JSON.']);
        }
        if ($defaut = $this->defaut($exercice->type, $donnees)) {
            return back()->withErrors(['exercice' => $defaut]);
        }
        $exercice->update(['donnees' => $donnees] + $d);

        // Un contenu modifié doit être noté de nouveau.
        $exercice->lot?->update(['notes' => null, 'score' => null]);

        return back()->with('message', 'Exercice enregistré.');
    }

    public function retirer(Exercice $exercice)
    {
        $exercice->update(['statut' => 'rejete']);

        return back()->with('message', 'Exercice retiré.');
    }
}
