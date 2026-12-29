<?php

namespace App\Http\Controllers;

use App\Models\Exercice;
use App\Models\Tentative;
use App\Services\Correcteur;
use App\Services\Progression;
use Illuminate\Http\Request;

class EleveController extends Controller
{
    private const ESSAIS_MAX = 3;

    public function accueil(Request $request)
    {
        $u = $request->user();
        $onglet = $request->query('onglet');

        return view('eleve.accueil', [
            'onglet' => config('onglets.'.(is_string($onglet) ? $onglet : '')) ? $onglet : null,
            'etats' => Progression::etats($u),
            'scores' => Progression::scores($u),
            'badges' => Progression::badges($u),
        ]);
    }

    public function progres(Request $request)
    {
        $essais = $request->user()->tentatives()->whereNotNull('terminee_le')->orderBy('id')->get()->groupBy('module');

        return view('eleve.progres', [
            'parModule' => collect(config('parcours'))->keys()->filter(fn ($m) => isset($essais[$m]))->mapWithKeys(fn ($m) => [$m => $essais[$m]->values()]),
            'avant' => isset($essais['pretest']) ? $essais['pretest']->first()->pourcentage : null,
            'apres' => isset($essais['posttest']) ? $essais['posttest']->last()->pourcentage : null,
        ]);
    }

    private function verifierAcces(Request $request, string $module): array
    {
        abort_unless(config("parcours.$module"), 404);

        return config("parcours.$module");
    }

    public function lecon(Request $request, string $module)
    {
        return view('eleve.lecon', ['module' => $module, 'etape' => $this->verifierAcces($request, $module)]);
    }

    public function commencer(Request $request, string $module)
    {
        $this->verifierAcces($request, $module);
        $u = $request->user();

        // Reprendre la partie en cours plutôt que d'en ouvrir une autre.
        $t = $u->tentatives()->where('module', $module)->whereNull('terminee_le')->latest('id')->first();
        if (! $t) {
            $ids = Progression::exercices($u, $module);
            if (! $ids) {
                return back()->withErrors(['etape' => 'Aucun exercice n’est encore disponible pour cette étape.']);
            }
            $t = $u->tentatives()->create(['module' => $module, 'exercice_ids' => $ids]);
        }

        return redirect()->route('jouer', $t);
    }

    private function mienne(Request $request, Tentative $t): void
    {
        abort_unless($t->user_id === $request->user()->id, 403);
    }

    /** Exercices de la partie encore validés par l'enseignant. */
    private function exercicesDe(Tentative $t)
    {
        $tous = Exercice::whereIn('id', $t->exercice_ids)->where('statut', 'valide')->get()->keyBy('id');

        return collect($t->exercice_ids)->map(fn ($id) => $tous->get($id))->filter()->values();
    }

    public function jouer(Request $request, Tentative $tentative)
    {
        $this->mienne($request, $tentative);
        if ($tentative->terminee_le) {
            return redirect()->route('resultat', $tentative);
        }
        $faits = $tentative->reponses()->where('terminee', true)->pluck('exercice_id')->all();
        $exercices = $this->exercicesDe($tentative);

        return view('eleve.jouer', [
            'tentative' => $tentative,
            'etape' => config("parcours.{$tentative->module}"),
            'exercices' => $exercices->reject(fn ($e) => in_array($e->id, $faits))->map(Correcteur::public(...))->values(),
            'total' => $exercices->count(),
        ]);
    }

    public function repondre(Request $request, Tentative $tentative, Exercice $exercice)
    {
        $this->mienne($request, $tentative);
        abort_if($tentative->terminee_le || ! in_array($exercice->id, $tentative->exercice_ids), 409);
        $request->validate(['reponse' => 'present']);

        $diagnostic = config("parcours.{$tentative->module}.diagnostic");
        $rep = $tentative->reponses()->firstOrNew(['exercice_id' => $exercice->id]);
        abort_if($rep->terminee, 409, 'Tu as déjà répondu à cette question.');

        $valeur = $request->input('reponse');
        ['juste' => $juste, 'faux' => $faux] = Correcteur::corriger($exercice, $valeur);

        $rep->essais++;
        if ($rep->essais === 1) {
            $rep->juste_premier = $juste;
            $rep->donnee = ['valeur' => $valeur];
            $rep->erreur = $juste ? null : $exercice->erreur;
        }
        // Un test ne laisse qu'un essai ; un entraînement en laisse trois.
        $rep->terminee = $diagnostic || $juste || $rep->essais >= self::ESSAIS_MAX;
        $rep->save();

        if ($juste && $rep->essais === 1) {
            $request->user()->increment('points', 10);
        }

        if ($diagnostic) {
            return ['termine' => true, 'diagnostic' => true];
        }

        return [
            'juste' => $juste,
            'termine' => $rep->terminee,
            'faux' => $faux,
            'essaisRestants' => max(0, self::ESSAIS_MAX - $rep->essais),
            'explication' => $exercice->explication,
            'solution' => $rep->terminee && (! $juste || $exercice->type === 'explique') ? Correcteur::solution($exercice) : null,
        ];
    }

    public function terminer(Request $request, Tentative $tentative)
    {
        $this->mienne($request, $tentative);
        if (! $tentative->terminee_le) {
            $ids = $this->exercicesDe($tentative)->pluck('id');
            $reponses = $tentative->reponses()->whereIn('exercice_id', $ids)->where('terminee', true)->get();
            if ($reponses->count() < $ids->count()) {
                return redirect()->route('jouer', $tentative);
            }
            $pct = $ids->count() ? (int) round(100 * $reponses->where('juste_premier', true)->count() / $ids->count()) : 0;
            $tentative->update(['pourcentage' => $pct, 'terminee_le' => now()]);
            Progression::orienter($request->user(), $tentative->module, $pct);
        }

        return redirect()->route('resultat', $tentative);
    }

    public function resultat(Request $request, Tentative $tentative)
    {
        $this->mienne($request, $tentative);
        abort_unless($tentative->terminee_le, 404);

        return view('eleve.resultat', [
            't' => $tentative,
            'etape' => config("parcours.{$tentative->module}"),
            'erreurs' => $tentative->reponses()->with('exercice')->where('juste_premier', false)->get(),
        ]);
    }
}
