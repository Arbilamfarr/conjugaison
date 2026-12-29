(() => {
    const { exercices, url } = window.PARTIE;
    const jeu = document.getElementById('jeu');
    const barre = document.getElementById('barre');
    const fin = document.getElementById('fin');
    const jeton = document.querySelector('meta[name=csrf-token]').content;
    let i = 0;

    const debut = Date.now();
    setInterval(() => {
        const s = Math.floor((Date.now() - debut) / 1000);
        document.getElementById('chrono').textContent = `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
    }, 1000);

    // Petit élément DOM : el('button', {class: 'x', onclick}, 'texte', enfant…)
    function el(tag, attrs = {}, ...enfants) {
        const n = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (k.startsWith('on')) n[k] = v; else n.setAttribute(k, v);
        }
        n.append(...enfants.filter(x => x !== null && x !== undefined));
        return n;
    }

    let audio;
    function son(juste) {
        try {
            audio ??= new AudioContext();
            const o = audio.createOscillator(), g = audio.createGain();
            o.frequency.value = juste ? 660 : 220;
            g.gain.setValueAtTime(0.12, audio.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + 0.3);
            o.connect(g).connect(audio.destination);
            o.start();
            o.stop(audio.currentTime + 0.3);
        } catch { /* le son est facultatif */ }
    }

    function etoile() {
        const e = el('span', { class: 'etoile', 'aria-hidden': 'true' }, '⭐');
        document.body.append(e);
        setTimeout(() => e.remove(), 1100);
    }

    const presser = (bouton, groupe) => groupe.forEach(b => b.setAttribute('aria-pressed', b === bouton));

    // Chaque type construit sa zone et renvoie { lire(): réponse ou null, marquer(faux) }.
    const types = {
        qcm(ex, zone) {
            // Texte à trous : le menu déroulant prend la place du « ___ ».
            if (ex.menu) {
                const liste = el('select', { class: 'trou', 'aria-label': 'Mot manquant' }, el('option', { value: '' }, '…'), ...ex.choix.map(c => el('option', { value: c }, c)));
                const [avant, apres = ''] = ex.question.split('___');
                zone.append(el('p', { class: 'question' }, avant, liste, apres));
                return { lire: () => liste.value || null };
            }
            let choisi = null;
            const boutons = ex.choix.map(c => el('button', { type: 'button', class: 'choix', 'aria-pressed': 'false', onclick: e => { choisi = c; presser(e.currentTarget, boutons); } }, c));
            zone.append(el('div', { class: 'choix-liste' }, ...boutons));
            return { lire: () => choisi };
        },
        saisie(ex, zone) {
            const champ = el('input', { type: 'text', autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', 'aria-label': 'Ta réponse' });
            champ.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); jeu.querySelector('.valider').click(); } };
            zone.append(champ);
            setTimeout(() => champ.focus());
            return { lire: () => champ.value.trim() || null };
        },
        classement(ex, zone) {
            let main = null;
            const pioche = el('div', { class: 'pioche' });
            const place = ex.cartes.map(() => null);
            const poser = (k, colonne, boite) => {
                place[k] = colonne;
                cartes[k].classList.remove('a-revoir');
                cartes[k].setAttribute('aria-pressed', 'false');
                boite.append(cartes[k]);
                main = null;
            };
            const cartes = ex.cartes.map((texte, k) => el('button', {
                type: 'button', class: 'carte', draggable: 'true', 'aria-pressed': 'false',
                ondragstart: e => e.dataTransfer.setData('text', k),
                onclick: e => { e.stopPropagation(); main = k; presser(e.currentTarget, cartes); },
            }, texte));
            // Alerte visuelle sur le « s » final de la 2e personne.
            if (ex.alerte_s) cartes.forEach((c, k) => {
                if (ex.cartes[k].endsWith('s')) c.replaceChildren(ex.cartes[k].slice(0, -1), el('span', { class: 'lettre-s' }, 's'));
            });
            pioche.append(...cartes);
            const colonnes = ex.colonnes.map(nom => {
                const boite = el('div', { class: 'pioche' });
                const col = el('div', {
                    class: 'colonne',
                    ondragover: e => e.preventDefault(),
                    ondrop: e => { e.preventDefault(); poser(+e.dataTransfer.getData('text'), nom, boite); },
                    onclick: () => { if (main !== null) poser(main, nom, boite); },
                }, el('h3', {}, el('button', { type: 'button', class: 'lien' }, nom)), boite);
                return col;
            });
            zone.append(el('p', { class: 'pale' }, 'Fais glisser une carte, ou touche la carte puis la colonne.'), pioche, el('div', { class: 'colonnes' }, ...colonnes));
            return {
                lire: () => place.includes(null) ? null : place,
                marquer: faux => faux.forEach(k => { cartes[k].classList.add('a-revoir'); place[k] = null; pioche.append(cartes[k]); }),
            };
        },
        paires(ex, zone) {
            const listes = ex.gauche.map(g => el('select', { 'aria-label': g }, el('option', { value: '' }, 'Choisis…'), ...ex.droite.map(d => el('option', { value: d }, d))));
            zone.append(...ex.gauche.map((g, k) => el('div', { class: 'paire' }, el('strong', {}, g), listes[k])));
            listes.forEach(l => l.onchange = () => l.classList.remove('a-revoir'));
            return {
                lire: () => listes.some(l => !l.value) ? null : listes.map(l => l.value),
                marquer: faux => faux.forEach(k => listes[k].classList.add('a-revoir')),
            };
        },
        decoupage(ex, zone) {
            let coupe = null;
            const lettres = [...ex.verbe];
            const boutons = [];
            const ligne = el('div', { class: 'decoupe' });
            lettres.forEach((l, k) => {
                if (k) {
                    const b = el('button', { type: 'button', 'aria-pressed': 'false', 'aria-label': `Couper avant la lettre ${k + 1}`, onclick: e => { coupe = k; presser(e.currentTarget, boutons); } });
                    boutons.push(b);
                    ligne.append(b);
                }
                ligne.append(el('span', {}, l));
            });
            zone.append(ligne);
            return { lire: () => coupe };
        },
        chasse(ex, zone) {
            let choisi = null;
            const boutons = ex.mots.map((m, k) => el('button', { type: 'button', class: 'mot', 'aria-pressed': 'false', onclick: e => { choisi = k; presser(e.currentTarget, boutons); boutons.forEach(b => b.classList.toggle('a-revoir', b === e.currentTarget)); } }, m));
            zone.append(el('div', { class: 'phrase' }, ...boutons));
            return { lire: () => choisi };
        },
        explique(ex, zone) {
            const champ = el('textarea', { rows: '3', 'aria-label': 'Ton explication', placeholder: 'Écris avec tes mots (au moins 4 mots)' });
            zone.append(champ);
            return { lire: () => champ.value.trim() || null };
        },
        dictee(ex, zone) {
            zone.append(el('p', {}, el('button', { type: 'button', class: 'bouton discret', 'data-dire': ex.dicte }, '🔊 Écouter la phrase')));
            setTimeout(() => dire(ex.dicte), 300);
            return types.saisie(ex, zone);
        },
        micro(ex, zone) {
            const Reco = window.SpeechRecognition || window.webkitSpeechRecognition;
            const ecrire = () => { zone.replaceChildren(); outil = types.saisie(ex, zone); };
            let entendu = null, outil = null;
            if (!Reco) {
                zone.append(el('p', { class: 'pale' }, 'Le micro ne marche pas dans ce navigateur : écris la phrase.'));
                outil = types.saisie(ex, zone);
            } else {
                const etat = el('p', { role: 'status' }, '');
                const parler = el('button', { type: 'button', class: 'bouton discret', onclick: () => {
                    const r = new Reco();
                    r.lang = 'fr-FR';
                    r.onresult = e => { entendu = e.results[0][0].transcript; etat.textContent = `J’ai entendu : « ${entendu} »`; };
                    r.onerror = () => { etat.textContent = 'Je n’ai rien entendu. Autorise le micro et réessaie, ou écris la phrase.'; };
                    etat.textContent = 'Parle maintenant…';
                    r.start();
                } }, '🎤 Parler');
                zone.append(el('p', {}, parler, ' ', el('button', { type: 'button', class: 'lien', onclick: ecrire }, 'Écrire à la place')), etat,
                    el('p', { class: 'pale' }, 'La reconnaissance vocale est faite par le service du navigateur.'));
            }
            return { lire: () => outil ? outil.lire() : entendu };
        },
        roue(ex, zone) {
            let tirage = null;
            const cadran = el('p', { class: 'roue', role: 'status' }, '?  +  ?');
            const champ = el('input', { type: 'text', autocomplete: 'off', spellcheck: 'false', 'aria-label': 'Ta phrase' });
            const tourner = el('button', { type: 'button', class: 'bouton discret', onclick: () => {
                tourner.disabled = true;
                let n = 0;
                const tour = setInterval(() => {
                    tirage = Math.floor(Math.random() * ex.tirages.length);
                    const t = ex.tirages[tirage];
                    cadran.textContent = `${t.sujet}  +  ${t.verbe}`;
                    if (++n > 14) { clearInterval(tour); champ.focus(); }
                }, 90);
            } }, '🎡 Tourner la roue');
            zone.append(cadran, el('p', {}, tourner), champ);
            return { lire: () => tirage === null || !champ.value.trim() ? null : { i: tirage, phrase: champ.value.trim() } };
        },
        rapidite(ex, zone) {
            const reponses = ex.questions.map(() => '');
            let k = 0, reste = ex.duree, horloge = null;
            const cadre = el('div');
            const temps = el('p', { class: 'compte' });
            const finir = () => {
                clearInterval(horloge);
                horloge = 'fini';
                cadre.replaceChildren(el('p', {}, 'Terminé ! Touche « Valider ».'));
            };
            const poser = () => {
                const q = ex.questions[k];
                if (!q) return finir();
                cadre.replaceChildren(el('p', { class: 'question' }, q.question), el('div', { class: 'choix-liste' },
                    ...q.choix.map(c => el('button', { type: 'button', class: 'choix', onclick: () => { reponses[k] = c; k++; poser(); } }, c))));
            };
            cadre.append(el('button', { type: 'button', class: 'bouton discret', onclick: () => {
                temps.textContent = `⏱ ${reste} s`;
                horloge = setInterval(() => { temps.textContent = `⏱ ${--reste} s`; if (reste <= 0) finir(); }, 1000);
                poser();
            } }, 'Démarrer le jeu'));
            zone.append(temps, cadre);
            return { lire: () => horloge === 'fini' ? reponses : null, rejouer: true };
        },
        mots_meles(ex, zone) {
            const trouves = [];
            let depart = null;
            const cases = ex.grille.map((ligne, y) => [...ligne].map((l, x) => el('button', { type: 'button', onclick: () => toucher(y, x) }, l)));
            const liste = ex.mots.map(m => el('li', {}, m));
            function toucher(y, x) {
                if (!depart) { depart = [y, x]; cases[y][x].classList.add('debut'); return; }
                const [y0, x0] = depart;
                cases[y0][x0].classList.remove('debut');
                depart = null;
                const dy = y - y0, dx = x - x0, n = Math.max(Math.abs(dy), Math.abs(dx));
                if (!n || (dy && dx && Math.abs(dy) !== Math.abs(dx))) return;
                const chemin = Array.from({ length: n + 1 }, (_, k) => cases[y0 + k * Math.sign(dy)][x0 + k * Math.sign(dx)]);
                const mot = chemin.map(c => c.textContent).join('').toLocaleLowerCase('fr');
                const k = ex.mots.indexOf(mot);
                if (k >= 0 && !trouves.includes(mot)) {
                    trouves.push(mot);
                    liste[k].classList.add('trouve');
                    chemin.forEach(c => c.classList.add('trouve'));
                    son(true);
                } else {
                    chemin.forEach(c => c.classList.add('rate'));
                    setTimeout(() => chemin.forEach(c => c.classList.remove('rate')), 600);
                }
            }
            zone.append(el('div', { class: 'grille-mots' }, ...cases.flat()), el('ul', { class: 'a-trouver' }, ...liste));
            return { lire: () => trouves.length === ex.mots.length ? trouves : null };
        },
    };

    function afficher() {
        const ex = exercices[i];
        if (!ex) { fin.submit(); return; }
        const zone = el('div');
        const retour = el('div', { role: 'status' });
        const enonce = ex.menu ? null : ex.question ?? null;
        jeu.replaceChildren(
            el('p', {}, el('strong', {}, ex.consigne), ' ', el('button', { type: 'button', class: 'lien', 'data-dire': `${ex.consigne} ${enonce ?? ''}`, 'aria-label': 'Écouter la consigne' }, '🔊')),
            enonce ? el('p', { class: 'question' }, enonce) : '',
            zone,
        );
        let outil = types[ex.type](ex, zone);
        let compte = null;
        if (ex.duree && ex.type !== 'rapidite') {
            let reste = ex.duree;
            const p = el('p', { class: 'compte' });
            const tic = () => {
                p.textContent = reste > 0 ? `⏱ Il te reste ${Math.floor(reste / 60)}:${String(reste % 60).padStart(2, '0')}` : '⏱ Temps écoulé : termine tranquillement.';
                reste--;
            };
            tic();
            compte = setInterval(tic, 1000);
            jeu.insertBefore(p, zone);
        }
        const bouton = el('button', { type: 'button', class: 'bouton valider' }, 'Valider');
        let termine = false;

        const suivant = () => { i++; afficher(); };
        bouton.onclick = async () => {
            if (termine) return suivant();
            const reponse = outil.lire();
            if (reponse === null) {
                retour.replaceChildren(el('p', { class: 'avis' }, 'Termine ta réponse avant de valider.'));
                return;
            }
            bouton.disabled = true;
            let r;
            try {
                const rep = await fetch(`${url}/${ex.id}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': jeton },
                    body: JSON.stringify({ reponse }),
                });
                if (rep.status === 409) return location.reload();
                if (!rep.ok) throw new Error(rep.status);
                r = await rep.json();
            } catch {
                bouton.disabled = false;
                retour.replaceChildren(el('p', { class: 'avis non' }, 'Ta réponse n’a pas été envoyée. Vérifie la connexion, puis valide à nouveau.'));
                return;
            }
            bouton.disabled = false;
            if (r.termine) barre.value++;
            if (r.diagnostic) return suivant();

            son(r.juste);
            if (r.juste) etoile();
            if (r.termine) clearInterval(compte);
            outil.marquer?.(r.faux);
            if (outil.rejouer && !r.termine) { zone.replaceChildren(); outil = types[ex.type](ex, zone); }
            const message = r.juste ? '✅ Bravo !' : r.termine ? '❌ Voici la réponse.' : `❌ Essaie encore ! Il te reste ${r.essaisRestants} essai(s).`;
            retour.replaceChildren(el('div', { class: `retour ${r.juste ? 'ok' : 'non'}` },
                el('p', {}, el('strong', {}, message)),
                r.solution ? el('p', {}, r.solution) : null,
                r.explication ? el('p', {}, r.explication) : null,
            ));
            if (r.termine) {
                termine = true;
                bouton.textContent = i + 1 < exercices.length ? 'Question suivante' : 'Voir mon résultat';
                bouton.focus();
            }
        };
        jeu.append(retour, bouton);
    }

    afficher();
})();
