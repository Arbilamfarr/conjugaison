<?php

// Capsules animées : chaque scène a un grand texte (terminaisons entre [ ]) et une phrase lue à voix haute.
// Pour une vraie vidéo, déposer public/videos/{module}.mp4 : elle remplace la capsule.
return [
    'remediation_entree' => [
        ['Le chat [mange] une souris.', 'Le verbe dit ce que l’on fait. Ici, le verbe est mange.'],
        ['Qui est-ce qui mange ?', 'Pour trouver le sujet, pose la question : qui est-ce qui mange ?'],
        ['[Le chat] mange.', 'C’est le chat. Le chat est le sujet.'],
    ],
    'unite1' => [
        ['chanter', 'Chanter est un infinitif : le verbe n’est pas encore conjugué.'],
        ['chant + [er]', 'On le coupe en deux : le radical chant, et la terminaison e r.'],
        ['applaud + [ir], mang + [er]', 'Applaudir se termine par i r. Manger se termine par e r.'],
        ['parler, jouer : [1er groupe]', 'Les verbes en e r sont du premier groupe. Attention, aller est une exception.'],
        ['fin[ir] → fin[issant]', 'Les verbes en i r qui font issant sont du deuxième groupe.'],
        ['partir ≠ 2e groupe', 'On ne dit pas partissant : partir n’est pas du deuxième groupe.'],
    ],
    'unite2' => [
        ['je chant[e]', 'Je chante.'],
        ['tu chant[es]', 'Tu chantes, avec un s.'],
        ['il chant[e]', 'Il chante.'],
        ['nous chant[ons], vous chant[ez]', 'Nous chantons, vous chantez.'],
        ['ils chant[ent]', 'Ils chantent. Le e n t ne se prononce pas.'],
        ['nous man[ge]ons, nous lan[ç]ons', 'Nous mangeons garde un e. Nous lançons prend une cédille.'],
    ],
    'unite3' => [
        ['je fin[is], tu fin[is]', 'Je finis, tu finis.'],
        ['il fin[it]', 'Il finit.'],
        ['nous fin[issons]', 'Au pluriel, on ajoute i s s. Nous finissons.'],
        ['vous fin[issez]', 'Vous finissez.'],
        ['ils fin[issent]', 'Ils finissent.'],
    ],
    'remediation' => [
        ['nous fin[issons]', 'Au deuxième groupe, avec nous, on ajoute i s s : nous finissons.'],
        ['tu chante[s]', 'Avec tu, le verbe prend un s : tu chantes.'],
        ['nous man[ge]ons, nous lan[ç]ons', 'Devant o, on garde un e à manger et on met une cédille à lancer.'],
    ],
    'unite4' => [
        ['Qui fait l’action ?', 'D’abord, trouve le sujet.'],
        ['Quel groupe ?', 'Ensuite, trouve le groupe du verbe.'],
        ['nous jou[ons], nous fin[issons]', 'Enfin, choisis la bonne terminaison. Nous jouons, nous finissons.'],
    ],
];
