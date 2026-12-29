<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classe extends Model
{
    protected $table = 'classes';

    protected $fillable = ['nom'];

    public function eleves(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'eleve')->orderBy('name');
    }
}
