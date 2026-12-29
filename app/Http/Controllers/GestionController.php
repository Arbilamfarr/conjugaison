<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Gestion par l'enseignant : ses informations, les classes et les élèves. */
class GestionController extends Controller
{
    private const NOMS = ['name' => 'nom', 'identifiant' => 'identifiant', 'password' => 'mot de passe',
        'classe_id' => 'classe', 'nom' => 'nom de la classe', 'actuel' => 'mot de passe actuel'];

    public function profil()
    {
        return view('prof.profil');
    }

    public function modifierProfil(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'name' => 'required|string|max:80',
            'identifiant' => ['required', 'alpha_dash', 'max:60', Rule::unique('users')->ignore($u)],
            'actuel' => 'required|current_password',
            'password' => 'nullable|string|min:6|confirmed',
        ], ['actuel.current_password' => 'Le mot de passe actuel est incorrect.'], self::NOMS);

        $u->update(collect($d)->except('actuel')->filter()->all());

        return back()->with('message', 'Profil enregistré.');
    }

    public function eleves()
    {
        return view('prof.eleves', [
            'classes' => Classe::withCount('eleves')->orderBy('nom')->get(),
            'eleves' => User::where('role', 'eleve')->with('classe')->orderBy('name')->get(),
        ]);
    }

    private function reglesEleve(?User $eleve = null): array
    {
        return [
            'name' => 'required|string|max:80',
            'identifiant' => ['required', 'alpha_dash', 'max:60', Rule::unique('users')->ignore($eleve)],
            'password' => ($eleve ? 'nullable' : 'required').'|string|min:6',
            'classe_id' => 'required|exists:classes,id',
        ];
    }

    public function ajouterEleve(Request $request)
    {
        $d = $request->validate($this->reglesEleve(), [], self::NOMS);
        User::create($d);

        return back()->with('message', "Compte créé pour {$d['name']}.");
    }

    public function modifierEleve(Request $request, User $eleve)
    {
        abort_unless($eleve->role === 'eleve', 404);
        $d = $request->validate($this->reglesEleve($eleve), [], self::NOMS);
        if (empty($d['password'])) {
            unset($d['password']);
        }
        $eleve->update($d);

        return back()->with('message', "Compte de {$eleve->name} enregistré.");
    }

    public function supprimerEleve(User $eleve)
    {
        abort_unless($eleve->role === 'eleve', 404);
        $eleve->delete(); // ses résultats sont supprimés avec lui

        return redirect()->route('prof.eleves')->with('message', "Compte de {$eleve->name} supprimé.");
    }

    public function ajouterClasse(Request $request)
    {
        Classe::create($request->validate(['nom' => 'required|string|max:60|unique:classes,nom'], [], self::NOMS));

        return back()->with('message', 'Classe créée.');
    }

    public function modifierClasse(Request $request, Classe $classe)
    {
        $classe->update($request->validate(['nom' => ['required', 'string', 'max:60', Rule::unique('classes')->ignore($classe)]], [], self::NOMS));

        return back()->with('message', 'Classe renommée.');
    }

    public function supprimerClasse(Classe $classe)
    {
        if ($classe->eleves()->exists()) {
            return back()->withErrors(['nom' => "La classe « {$classe->nom} » a encore des élèves : changez-les de classe d’abord."]);
        }
        $classe->delete();

        return back()->with('message', 'Classe supprimée.');
    }
}
