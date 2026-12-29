<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lot extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['notes' => 'array', 'valide_le' => 'datetime'];
    }

    public function exercices(): HasMany
    {
        return $this->hasMany(Exercice::class)->orderBy('ordre')->orderBy('id');
    }
}
