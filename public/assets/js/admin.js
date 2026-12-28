'use strict';
document.querySelectorAll('[data-auto] select').forEach(s => s.addEventListener('change', () => {
  // Changer de catégorie : l'ancienne sous-catégorie ne compte plus.
  if (s.id === 'lieu') document.getElementById('sous')?.removeAttribute('name');
  s.form.submit();
}));
document.querySelectorAll('[data-confirmer]').forEach(b => b.addEventListener('click', e => {
  if (!confirm(b.dataset.confirmer)) e.preventDefault();
}));

// Tarifs : nouvelle ligne, et avertissement si l'on quitte sans enregistrer.
let numero = Date.now();
document.querySelectorAll('[data-ajouter]').forEach(b => b.addEventListener('click', () => {
  const groupe = b.closest('[data-groupe]');
  const modele = groupe.querySelector('template').innerHTML.replaceAll('__N__', numero++);
  const liste = groupe.querySelector('.tarifs');
  liste.insertAdjacentHTML('beforeend', modele);
  liste.lastElementChild.querySelector('.tarif-nom').focus();
}));
const formulaire = document.querySelector('[data-garder]');
if (formulaire) {
  let modifie = false;
  formulaire.addEventListener('input', () => { modifie = true; });
  formulaire.addEventListener('submit', () => { modifie = false; });
  addEventListener('beforeunload', e => { if (modifie) e.preventDefault(); });
}

// Photos : réduites sur l'appareil puis envoyées une par une, pour rester sous les limites de l'hébergeur.
async function reduire(fichier) {
  try {
    const image = await createImageBitmap(fichier);
    const rapport = Math.min(1, 2400 / Math.max(image.width, image.height));
    if (rapport === 1 && fichier.size < 1.5e6) return fichier;
    const toile = document.createElement('canvas');
    toile.width = Math.round(image.width * rapport);
    toile.height = Math.round(image.height * rapport);
    const dessin = toile.getContext('2d');
    if (fichier.type === 'image/jpeg') { dessin.fillStyle = '#fff'; dessin.fillRect(0, 0, toile.width, toile.height); }
    dessin.drawImage(image, 0, 0, toile.width, toile.height);
    image.close();
    const type = fichier.type === 'image/jpeg' ? 'image/jpeg' : 'image/webp';
    const petit = await new Promise(r => toile.toBlob(r, type, .92));
    return petit && petit.size < fichier.size ? petit : fichier;
  } catch {
    return fichier; // Le serveur vérifie de toute façon.
  }
}
const envoi = document.querySelector('[data-photos]');
if (envoi) {
  const choix = envoi.querySelector('input[type=file]');
  const etat = envoi.querySelector('[data-etat]');
  choix.addEventListener('change', async () => {
    const fichiers = [...choix.files];
    if (!fichiers.length) return;
    envoi.classList.add('occupe');
    const erreurs = [];
    let reussies = 0;
    for (const [i, fichier] of fichiers.entries()) {
      etat.textContent = `Envoi de la photo ${i + 1} sur ${fichiers.length}…`;
      const donnees = new FormData(envoi);
      donnees.delete('photos[]');
      donnees.append('photos[]', await reduire(fichier), fichier.name);
      try {
        const r = await fetch(location.pathname, { method: 'POST', body: donnees, headers: { Accept: 'application/json' } });
        const reponse = await r.json();
        if (r.ok) reussies++; else erreurs.push(reponse.erreur);
      } catch {
        erreurs.push(`${fichier.name} : envoi interrompu.`);
      }
    }
    if (!erreurs.length) { location.reload(); return; }
    envoi.classList.remove('occupe');
    choix.value = '';
    etat.className = 'annonce erreur';
    etat.textContent = (reussies ? `${reussies} photo(s) ajoutée(s), rechargez la page pour les voir. ` : '') + erreurs.join(' ');
  });
}
