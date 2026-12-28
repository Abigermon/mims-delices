<?php $photo = photos_emplacement('a-propos', 1)[0] ?? null; ?>
<main id="contenu">
<section class="intro-cheffe"><div><?= entete_page(t('a_propos.titre'), t('a_propos.sous_titre'), 'cap-52') ?><p class="accroche"><?= txt('a_propos.accroche') ?></p></div>
<img class="toque" src="<?= image('toque.svg') ?>" width="1275" height="1425" alt="<?= e(t('a_propos.toque')) ?>"></section>
<section class="origines"><div><?= intertitre(t('a_propos.origines_titre')) . paragraphes(t('a_propos.origines')) ?></div></section>
<section class="parcours"><?= intertitre(t('a_propos.parcours_titre'), t('a_propos.parcours_sous_titre')) ?>
<ol><?php foreach (t('a_propos.etapes') as [$lieu, $ville, $role]): ?><li><span class="etape-lieu"><?= e($lieu) ?></span><?php if ($ville !== ''): ?><span class="etape-ville"><?= e($ville) ?></span><?php endif ?><span class="etape-role"><?= e($role) ?></span></li><?php endforeach ?></ol>
<div class="deux-colonnes"><div><?= paragraphes(t('a_propos.parcours_gauche')) ?></div><div><?= paragraphes(t('a_propos.parcours_droite')) ?></div></div></section>
<section class="maison"><div class="maison-photo"><?= $photo ? photo($photo, t('a_propos.maison_photo')) : '<span>' . txt('accueil.bientot') . '</span>' ?></div>
<div class="maison-texte"><?= intertitre(t('a_propos.maison_titre'), t('a_propos.maison_sous_titre'), 'debut') . paragraphes(t('a_propos.maison')) ?></div></section>
<section class="citation"><p><?= txt('a_propos.citation') ?></p></section>
</main>
