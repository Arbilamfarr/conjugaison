<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('identifiant', 60)->unique()->after('name');
            $t->string('role', 20)->default('eleve')->index();
            $t->string('parcours', 20)->nullable(); // soutien | standard | avance
            $t->unsignedInteger('points')->default(0);
        });

        // Un « lot » est une ressource à valider avec la grille d'évaluation.
        Schema::create('lots', function (Blueprint $t) {
            $t->id();
            $t->string('titre');
            $t->string('source', 20); // generateur | ia
            $t->string('module', 30);
            $t->string('statut', 20)->default('en_attente')->index();
            $t->json('notes')->nullable();
            $t->unsignedTinyInteger('score')->nullable();
            $t->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('valide_le')->nullable();
            $t->timestamps();
        });

        Schema::create('exercices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lot_id')->nullable()->constrained('lots')->cascadeOnDelete();
            $t->string('module', 30)->index();
            $t->string('type', 20);
            $t->string('consigne');
            $t->json('donnees');
            $t->text('explication')->nullable();
            $t->string('erreur', 20)->nullable(); // identification | groupe | personne | radical
            $t->string('statut', 20)->default('valide')->index();
            $t->unsignedSmallInteger('ordre')->default(0);
            $t->timestamps();
        });

        Schema::create('tentatives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('module', 30);
            $t->json('exercice_ids');
            $t->unsignedTinyInteger('pourcentage')->nullable();
            $t->timestamp('terminee_le')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'module']);
        });

        Schema::create('reponses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tentative_id')->constrained('tentatives')->cascadeOnDelete();
            $t->foreignId('exercice_id')->constrained('exercices')->cascadeOnDelete();
            $t->json('donnee')->nullable();
            $t->unsignedTinyInteger('essais')->default(0);
            $t->boolean('juste_premier')->default(false); // seul ce champ compte dans le score
            $t->boolean('terminee')->default(false);
            $t->string('erreur', 20)->nullable();
            $t->timestamps();
            $t->unique(['tentative_id', 'exercice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reponses');
        Schema::dropIfExists('tentatives');
        Schema::dropIfExists('exercices');
        Schema::dropIfExists('lots');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['identifiant', 'role', 'parcours', 'points']));
    }
};
