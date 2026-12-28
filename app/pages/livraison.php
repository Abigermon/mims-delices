<main id="contenu">
<section class="tete-livraison"><?= entete_page(t('livraison.titre'), t('livraison.sous_titre'), 'cap-56') ?></section>
<section class="livraison">
<div><?= intertitre(t('livraison.transport_titre'), '', 'debut') . paragraphes([t('livraison.transport')]) ?></div>
<div class="zones"><?= intertitre(t('livraison.zones_titre'), '', 'debut') . paragraphes([t('livraison.zones')]) ?><p class="zones-precises"><?= txt('livraison.zones_precises') ?> <strong><?= txt('livraison.zones_liste') ?></strong></p></div>
</section>
<section class="citation etroite"><p><?= txt('livraison.citation') ?></p><?= bouton_whatsapp('clair sur-brun') ?></section>
</main>
