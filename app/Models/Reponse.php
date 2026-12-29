<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reponse extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['donnee' => 'array', 'juste_premier' => 'boolean', 'terminee' => 'boolean'];
    }

    public function exercice(): BelongsTo
    {
        return $this->belongsTo(Exercice::class);
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class);
    }
}
