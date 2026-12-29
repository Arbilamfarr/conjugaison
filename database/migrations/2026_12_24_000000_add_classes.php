<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $t) {
            $t->id();
            $t->string('nom', 60)->unique();
            $t->timestamps();
        });
        Schema::table('users', fn (Blueprint $t) => $t->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete());

        // Les élèves déjà inscrits rejoignent une première classe.
        if (DB::table('users')->where('role', 'eleve')->exists()) {
            $id = DB::table('classes')->insertGetId(['nom' => 'Classe 1', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('users')->where('role', 'eleve')->update(['classe_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('classe_id'));
        Schema::dropIfExists('classes');
    }
};
