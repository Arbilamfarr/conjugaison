(() => {
    document.documentElement.classList.add('js');
    const bandeau = document.querySelector('.bandeau');
    const menu = bandeau?.querySelector('.menu');
    const burger = bandeau?.querySelector('.burger');

    // La barre se resserre au défilement et un trait montre la part de page déjà lue.
    const defiler = () => {
        const reste = document.documentElement.scrollHeight - innerHeight;
        bandeau.classList.toggle('compacte', scrollY > 30);
        bandeau.style.setProperty('--lu', reste > 0 ? Math.min(1, scrollY / reste) : 0);
    };
    addEventListener('scroll', defiler, { passive: true });
    defiler();

    if (!menu) { burger?.remove(); return; }

    const ouvrir = oui => {
        menu.classList.toggle('ouvert', oui);
        burger.setAttribute('aria-expanded', oui);
        burger.setAttribute('aria-label', oui ? 'Fermer le menu' : 'Ouvrir le menu');
    };
    burger.onclick = () => ouvrir(!menu.classList.contains('ouvert'));
    addEventListener('keydown', e => { if (e.key === 'Escape') ouvrir(false); });
    menu.addEventListener('click', e => { if (e.target.closest('a')) ouvrir(false); });

    // Surligneur glissant : suit la souris ou le clavier, puis revient à l'onglet actif.
    const glisse = document.createElement('span');
    glisse.className = 'glisse';
    glisse.setAttribute('aria-hidden', 'true');
    menu.append(glisse);
    const liens = [...menu.querySelectorAll(':scope > a:not(.vers-cahier)')];
    let actif = liens.find(a => a.hasAttribute('aria-current'));

    function placer(lien) {
        liens.forEach(a => a.classList.toggle('vise', a === lien));
        if (!lien) { glisse.style.opacity = 0; return; }
        glisse.style.opacity = 1;
        glisse.style.width = `${lien.offsetWidth}px`;
        glisse.style.height = `${lien.offsetHeight}px`;
        glisse.style.translate = `${lien.offsetLeft}px ${lien.offsetTop}px`;
    }
    liens.forEach(a => { a.onmouseenter = a.onfocus = () => placer(a); });
    menu.onmouseleave = () => placer(actif);
    menu.addEventListener('focusout', () => placer(actif));
    addEventListener('resize', () => placer(actif));
    document.fonts.ready.then(() => placer(actif));

    // Page d'entrée : l'onglet actif suit la section affichée ou choisie.
    const ancres = liens.filter(a => a.hash && a.getAttribute('href').startsWith('#'));
    if (!ancres.length) return;
    const choisir = lien => {
        ancres.forEach(a => a.removeAttribute('aria-current'));
        lien.setAttribute('aria-current', 'true');
        actif = lien;
        placer(actif);
    };
    ancres.forEach(a => a.addEventListener('click', () => choisir(a)));
    const chemin = document.querySelector('.chemin-public');
    const suivre = () => {
        const dansLeChemin = chemin.getBoundingClientRect().top < innerHeight / 2;
        const courant = ancres.find(a => a === actif);
        if (!dansLeChemin) choisir(ancres[0]);
        else if (courant === ancres[0]) choisir(ancres[1]);
    };
    addEventListener('scroll', suivre, { passive: true });
    choisir(ancres.find(a => a.hash === location.hash) ?? ancres[0]);
})();
