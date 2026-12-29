<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Comptes de démonstration : à remplacer avant toute utilisation réelle. */
class ComptesSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['identifiant' => 'enseignant'], ['name' => 'Enseignant', 'password' => 'prof1234', 'role' => 'enseignant']);
        User::firstOrCreate(['identifiant' => 'eleve'], ['name' => 'Élève démo', 'password' => 'eleve1234']);
        $classe = Classe::firstOrCreate(['nom' => 'Classe 1']);
        User::where('role', 'eleve')->whereNull('classe_id')->update(['classe_id' => $classe->id]);
    }
}
