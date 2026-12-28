<?php $cle = $page === 'cgv' ? 'cgv' : 'mentions'; ?>
<main id="contenu">
<section class="tete-livraison"><?= entete_page(t("legal.{$cle}_titre"), '', 'cap-56') ?></section>
<section class="legal"><?php foreach (t("legal.$cle") as $partie): ?><div><?= intertitre($partie, '', 'debut') ?><p class="texte"><?= txt('legal.a_completer') ?></p></div><?php endforeach ?></section>
</main>
