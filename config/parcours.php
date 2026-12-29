<?php

// Les étapes de la scénarisation pédagogique, dans l'ordre.
return [
    'pretest' => ['titre' => 'Prétest', 'resume' => 'Qu’est-ce que tu sais déjà ?', 'seuil' => 80, 'diagnostic' => true],
    'entree' => ['titre' => 'Test d’entrée', 'resume' => 'Le verbe, le sujet et la personne', 'seuil' => 50, 'diagnostic' => true],
    'remediation_entree' => ['titre' => 'Rappels : verbe et sujet', 'resume' => 'Pour repartir sur de bonnes bases', 'seuil' => 50, 'diagnostic' => false],
    'unite1' => ['titre' => 'Unité 1 : reconnaître les deux groupes', 'resume' => 'Infinitif, radical et terminaison', 'seuil' => 75, 'diagnostic' => false],
    'unite2' => ['titre' => 'Unité 2 : le 1er groupe au présent', 'resume' => '-e, -es, -e, -ons, -ez, -ent', 'seuil' => 80, 'diagnostic' => false],
    'unite3' => ['titre' => 'Unité 3 : le 2e groupe au présent', 'resume' => '-is, -is, -it, -issons, -issez, -issent', 'seuil' => 80, 'diagnostic' => false],
    'unite4' => ['titre' => 'Unité 4 : je mélange et j’écris', 'resume' => 'Les deux groupes dans des phrases', 'seuil' => 70, 'diagnostic' => false],
    'posttest' => ['titre' => 'Test final', 'resume' => 'Montre tout ce que tu as appris', 'seuil' => 80, 'diagnostic' => true],
    'remediation' => ['titre' => 'Mes révisions', 'resume' => 'Des exercices choisis d’après tes erreurs', 'seuil' => 80, 'diagnostic' => false],
];
