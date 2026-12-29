// Lecture à voix haute avec la synthèse vocale du navigateur.
function dire(texte) {
    if (!('speechSynthesis' in window)) return;
    speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(texte.replace(/_+/g, '…'));
    u.lang = 'fr-FR';
    u.rate = 0.85;
    speechSynthesis.speak(u);
}
document.addEventListener('click', e => {
    const b = e.target.closest('[data-dire]');
    if (b) dire(b.dataset.dire);
});
