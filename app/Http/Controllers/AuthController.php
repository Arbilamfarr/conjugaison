<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function connecter(Request $request)
    {
        $donnees = $request->validate(['identifiant' => 'required|string', 'password' => 'required|string']);

        if (! Auth::attempt($donnees)) {
            return back()->withInput($request->only('identifiant'))
                ->withErrors(['identifiant' => 'Identifiant ou mot de passe incorrect. Vérifie les majuscules.']);
        }
        $request->session()->regenerate();

        return redirect('/');
    }

    public function deconnecter(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
