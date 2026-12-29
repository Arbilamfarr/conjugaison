<?php

// Onglets de navigation de l'élève : chacun regroupe des étapes de config/parcours.php.
return [
    'entree' => ['titre' => 'Système d’entrée', 'etapes' => ['pretest', 'entree', 'remediation_entree']],
    'apprentissage' => ['titre' => 'Apprentissage', 'etapes' => ['unite1', 'unite2', 'unite3', 'unite4']],
    'sortie' => ['titre' => 'Système de sortie', 'etapes' => ['posttest']],
    'remediation' => ['titre' => 'Remédiation', 'etapes' => ['remediation_entree', 'remediation']],
];
