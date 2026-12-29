// Capsule animée : les scènes défilent au rythme de la narration ; les sous-titres restent visibles.
document.querySelectorAll('[data-capsule]').forEach(fig => {
    const scenes = JSON.parse(fig.dataset.capsule);
    const scene = fig.querySelector('.scene'), texte = fig.querySelector('.sous-titre');
    const avance = fig.querySelector('progress'), bouton = fig.querySelector('.lire');
    let i = 0, minuterie = null;

    function montrer(k) {
        const [grand, dit] = scenes[k];
        scene.replaceChildren(...grand.split(/(\[[^\]]*\])/).map(m => {
            if (!m.startsWith('[')) return document.createTextNode(m);
            const mark = document.createElement('mark');
            mark.textContent = m.slice(1, -1);
            return mark;
        }));
        scene.classList.remove('entre');
        void scene.offsetWidth;
        scene.classList.add('entre');
        texte.textContent = dit;
        avance.value = k + 1;
        dire(dit);
    }
    function arreter(libelle) {
        clearTimeout(minuterie);
        minuterie = null;
        window.speechSynthesis?.cancel();
        bouton.textContent = libelle;
    }
    function jouer() {
        if (i >= scenes.length) { i = 0; arreter('↻ Revoir la capsule'); return; }
        montrer(i);
        minuterie = setTimeout(() => { i++; jouer(); }, 1800 + scenes[i][1].length * 75);
    }
    bouton.onclick = () => {
        if (minuterie) return arreter('▶ Continuer');
        bouton.textContent = '⏸ Pause';
        jouer();
    };
});
