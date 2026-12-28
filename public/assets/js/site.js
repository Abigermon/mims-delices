'use strict';
const tous = (s, racine = document) => [...racine.querySelectorAll(s)];
const calme = matchMedia('(prefers-reduced-motion: reduce)');

// Fenêtres et menu : <dialog> gère lui-même Échap et garde le clavier à l'intérieur.
tous('[data-ouvrir]').forEach(b => b.addEventListener('click', () => {
  const fenetre = document.getElementById(b.dataset.ouvrir);
  montrer(fenetre, 0);
  fenetre.showModal();
  fenetre.scrollTop = 0;
}));
tous('dialog').forEach(d => d.addEventListener('click', e => {
  if (e.target === d || e.target.closest('[data-fermer]')) d.close();
}));
matchMedia('(min-width: 1024px)').addEventListener('change', e => {
  const menu = document.getElementById('menu');
  if (e.matches && menu.open) menu.close();
});

// Photos d'une catégorie : onglets et agrandissement.
function montrer(fenetre, onglet) {
  tous('[data-onglet]', fenetre).forEach(b => b.setAttribute('aria-pressed', b.dataset.onglet == onglet));
  tous('[data-panneau]', fenetre).forEach(p => { p.hidden = p.dataset.panneau != onglet; });
  agrandir(fenetre, null);
}
function agrandir(fenetre, bouton) {
  const zoom = fenetre.querySelector('.zoom');
  if (!zoom) return;
  zoom.hidden = !bouton;
  fenetre.querySelector('.photos').hidden = !!bouton;
  const image = zoom.querySelector('img');
  if (bouton) {
    image.src = bouton.dataset.zoom;
    image.alt = bouton.querySelector('img').alt;
    fenetre.zoomDepuis = bouton;
    zoom.querySelector('.zoom-retour').focus();
  } else {
    image.removeAttribute('src');
    if (fenetre.zoomDepuis && fenetre.open) fenetre.zoomDepuis.focus();
    fenetre.zoomDepuis = null;
  }
}
tous('.fenetre').forEach(f => f.addEventListener('click', e => {
  const onglet = e.target.closest('[data-onglet]');
  const photo = e.target.closest('[data-zoom]');
  if (onglet) montrer(f, onglet.dataset.onglet);
  else if (photo) agrandir(f, photo);
  else if (e.target.closest('[data-reduire]')) agrandir(f, null);
}));

// Carrousel : une photo toutes les 3 secondes, en pause sous la souris ou au clavier.
const carrousel = document.querySelector('[data-carrousel]');
if (carrousel) {
  const points = tous('[data-aller]', carrousel);
  let rang = 0, pause = false;
  const aller = n => {
    rang = n;
    tous('.arches > div', carrousel).forEach((arche, decalage) => tous('.diapo', arche).forEach(d => {
      d.classList.toggle('visible', +d.dataset.rang === (n + decalage) % points.length);
    }));
    points.forEach((p, i) => i === n ? p.setAttribute('aria-current', 'true') : p.removeAttribute('aria-current'));
  };
  points.forEach((p, i) => p.addEventListener('click', () => aller(i)));
  // Un doigt ne « quitte » jamais la photo : seuls la souris et le clavier mettent en pause.
  carrousel.addEventListener('pointerenter', e => { if (e.pointerType === 'mouse') pause = true; });
  carrousel.addEventListener('focusin', e => { if (e.target.matches(':focus-visible')) pause = true; });
  ['pointerleave', 'focusout'].forEach(t => carrousel.addEventListener(t, () => { pause = false; }));
  if (points.length > 1) {
    setInterval(() => { if (!pause && !calme.matches && !document.hidden) aller((rang + 1) % points.length); }, 3000);
  }
}

// Recherche de catégories, sans tenir compte des accents ni des majuscules.
const recherche = document.getElementById('recherche');
if (recherche) {
  const simplifier = s => s.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').trim();
  const cartes = tous('.carte').map(c => [c, simplifier(c.dataset.mots)]);
  const long = recherche.placeholder;
  const petit = matchMedia('(max-width: 599px)');
  const adapter = () => { recherche.placeholder = petit.matches ? recherche.dataset.court : long; };
  petit.addEventListener('change', adapter);
  adapter();
  const chercher = () => {
    const mot = simplifier(recherche.value);
    let trouve = false;
    cartes.forEach(([carte, mots]) => { carte.hidden = !mots.includes(mot); trouve = trouve || !carte.hidden; });
    document.getElementById('aucune').hidden = trouve;
  };
  recherche.addEventListener('input', chercher);
  chercher();
}

// Relief des cartes sous la souris.
if (matchMedia('(hover: hover)').matches) {
  tous('.carte').forEach(carte => {
    const volume = carte.firstElementChild;
    carte.addEventListener('mousemove', e => {
      if (calme.matches) return;
      const r = carte.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      volume.style.transform = `translateY(-8px) rotateX(${(-y * 14).toFixed(1)}deg) rotateY(${(x * 18).toFixed(1)}deg)`;
    });
    carte.addEventListener('mouseleave', () => { volume.style.transform = 'none'; });
  });
}

// Tarifs : onglets sur ordinateur, sections dépliantes sur téléphone.
const rubriques = tous('.rubrique');
if (rubriques.length) {
  const boutons = tous('[data-rubrique]');
  const ouvrir = id => {
    rubriques.forEach(r => {
      const ouverte = r.id === id;
      r.classList.toggle('ouverte', ouverte);
      r.querySelector('.depliant button').setAttribute('aria-expanded', ouverte);
    });
    boutons.forEach(b => b.setAttribute('aria-pressed', b.dataset.rubrique === id));
  };
  const retenir = id => history.replaceState(null, '', id ? '#' + id : location.pathname);
  boutons.forEach(b => b.addEventListener('click', () => {
    ouvrir(b.dataset.rubrique);
    retenir(b.dataset.rubrique);
    const nav = b.closest('nav');
    if (nav.getBoundingClientRect().top <= 0) document.querySelector('.tarifs').scrollIntoView({ block: 'start' });
  }));
  rubriques.forEach(r => r.querySelector('.depliant button').addEventListener('click', () => {
    const id = r.classList.contains('ouverte') ? null : r.id;
    ouvrir(id);
    retenir(id);
    if (id && r.getBoundingClientRect().top < 0) r.scrollIntoView();
  }));
  // Sur ordinateur, un onglet est toujours ouvert.
  matchMedia('(min-width: 1024px)').addEventListener('change', e => {
    if (e.matches && !document.querySelector('.rubrique.ouverte')) ouvrir(rubriques[0].id);
  });
  const demandee = rubriques.find(r => '#' + r.id === location.hash);
  if (demandee) ouvrir(demandee.id);
}
