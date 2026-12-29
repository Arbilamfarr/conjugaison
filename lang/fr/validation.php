<?php

return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'string' => 'Le champ « :attribute » doit être un texte.',
    'integer' => 'Le champ « :attribute » doit être un nombre entier.',
    'alpha_dash' => 'Le champ « :attribute » ne peut contenir que des lettres, des chiffres et des tirets.',
    'unique' => 'Ce « :attribute » est déjà utilisé.',
    'json' => 'Le champ « :attribute » doit être un JSON valide.',
    'in' => 'La valeur choisie pour « :attribute » n’est pas permise.',
    'present' => 'Le champ « :attribute » est manquant.',
    'min' => ['string' => '« :attribute » doit avoir au moins :min caractères.', 'numeric' => '« :attribute » doit valoir au moins :min.'],
    'max' => ['string' => '« :attribute » ne doit pas dépasser :max caractères.', 'numeric' => '« :attribute » ne doit pas dépasser :max.'],
    'between' => ['numeric' => '« :attribute » doit être entre :min et :max.'],
    'attributes' => ['name' => 'prénom', 'password' => 'mot de passe', 'donnees' => 'contenu'],
];
