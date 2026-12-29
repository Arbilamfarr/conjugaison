<?php

// « Grille d'évaluation des ressources pédagogiques produites par l'IA » : notes de 0 à 3.
return [
    // Règle de décision (choix de la plateforme, modifiable ici).
    'seuil' => 70,
    'eliminatoires' => ['1.1', '5.1', '5.2'],
    'dimensions' => [
        ['titre' => 'Exactitude et fiabilité du contenu', 'poids' => 25, 'criteres' => [
            '1.1' => ['Exactitude factuelle et disciplinaire', 'Chaque fait, date, formule et définition a été vérifié dans une source de référence (programme, manuel, article)'],
            '1.2' => ['Réalité des références', 'Chaque auteur, citation, chiffre ou lien cité existe et dit bien ce que la ressource lui attribue'],
            '1.3' => ['Cohérence interne', 'Aucune contradiction entre les parties ; le corrigé correspond aux questions ; les consignes sont réalisables'],
        ]],
        ['titre' => 'Alignement pédagogique', 'poids' => 20, 'criteres' => [
            '2.1' => ['Alignement objectifs, activités, évaluation', 'Chaque activité et chaque question d’évaluation fait exercer la performance nommée dans un objectif'],
            '2.2' => ['Conformité au programme', 'Le contenu et le niveau d’exigence correspondent au programme ou au référentiel visé'],
            '2.3' => ['Adéquation au public', 'L’âge, les prérequis et le niveau de langue des apprenants sont respectés'],
        ]],
        ['titre' => 'Efficacité pour l’apprentissage', 'poids' => 20, 'criteres' => [
            '3.1' => ['Charge cognitive maîtrisée', 'Pas de contenu décoratif ou hors sujet ; l’essentiel est signalé ; le contenu est découpé en segments courts'],
            '3.2' => ['Activité générative', 'L’apprenant doit expliquer, résumer, schématiser ou s’autotester, et pas seulement lire'],
            '3.3' => ['Qualité des rétroactions', 'Les corrigés expliquent l’erreur et la manière de progresser ; ils ne se limitent pas à « juste/faux » ou à un éloge'],
        ]],
        ['titre' => 'Inclusion, équité et accessibilité', 'poids' => 15, 'criteres' => [
            '4.1' => ['Absence de biais et de stéréotypes', 'Les exemples, prénoms, rôles et images ne véhiculent pas de stéréotype de genre, d’origine, de handicap ou de milieu social'],
            '4.2' => ['Accessibilité technique', 'Textes alternatifs aux images, contraste suffisant, structure en titres, information non portée par la seule couleur'],
        ]],
        ['titre' => 'Éthique, droit et transparence', 'poids' => 10, 'criteres' => [
            '5.1' => ['Contrôle humain', 'Un enseignant identifié a relu, corrigé et validé la ressource ; l’IA n’a pas décidé seule du contenu'],
            '5.2' => ['Protection des données', 'Ni la ressource ni la consigne donnée à l’IA ne contiennent de données personnelles d’élèves ou de tiers'],
            '5.3' => ['Droit d’auteur', 'Aucun texte ou image protégé n’est reproduit sans droit ; la licence de réutilisation est indiquée'],
        ]],
        ['titre' => 'Utilisabilité et réutilisation', 'poids' => 10, 'criteres' => [
            '6.1' => ['Accompagnement de l’enseignant', 'Consignes, durée, matériel, corrigé et pistes de différenciation sont fournis'],
            '6.2' => ['Réutilisation', 'Format modifiable ; la ressource peut être adaptée à une autre classe sans tout réécrire'],
        ]],
    ],
];
