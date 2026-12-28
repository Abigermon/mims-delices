<?php
/** @var array $valeurs @var array $erreurs @var string $alerte @var bool $envoye */
$champ = function (string $nom, string $type, string $complement, bool $obligatoire, string $classe = '') use ($valeurs, $erreurs): string {
    $erreur = $erreurs[$nom] ?? '';
    $attributs = "id=\"$nom\" name=\"$nom\" $complement" . ($obligatoire ? ' required' : '') . ($erreur ? " aria-invalid=\"true\" aria-describedby=\"$nom-erreur\"" : '');
    return "<div class=\"champ $classe\"><label for=\"$nom\">" . txt("contact.champ_$nom") . '</label>'
        . ($type === 'zone' ? "<textarea rows=\"4\" $attributs>" . e($valeurs[$nom]) . '</textarea>' : "<input type=\"$type\" $attributs value=\"" . e($valeurs[$nom]) . '">')
        . ($erreur ? "<span class=\"erreur\" id=\"$nom-erreur\">" . e($erreur) . '</span>' : '') . '</div>';
};
$fleche = '<svg aria-hidden="true" width="14" height="14"><path d="M1 13L13 1M4 1h9v9"/></svg>';
?>
<main id="contenu">
<section class="contact">
<div class="contact-infos"><?= titre('h1', t('contact.titre'), 'debut cap-54') ?><span class="regle" aria-hidden="true"></span><p><?= txt('contact.intro') ?></p>
<dl>
<div><dt><?= txt('contact.telephone') ?></dt><dd><a href="<?= LIEN_WHATSAPP ?>" target="_blank" rel="noopener"><bdi dir="ltr"><?= TELEPHONE ?></bdi><?= $fleche ?></a></dd></div>
<div><dt><?= txt('contact.mail') ?></dt><dd><a href="mailto:<?= COURRIEL_PUBLIC ?>"><bdi dir="ltr"><?= COURRIEL_PUBLIC ?></bdi><?= $fleche ?></a></dd></div>
<div><dt><?= txt('contact.instagram') ?></dt><dd><a href="<?= LIEN_INSTAGRAM ?>" target="_blank" rel="noopener"><bdi dir="ltr">@mimsdelices</bdi><?= $fleche ?></a></dd></div>
</dl></div>
<form id="formulaire" method="post" action="<?= e(lien('contact')) ?>#formulaire">
<?php if ($envoye): ?><p class="message-envoye" role="status"><?= txt('contact.merci') ?></p><?php endif ?>
<?php if ($alerte !== ''): ?><p class="message-erreur" role="alert"><?= e($alerte) ?></p><?php endif ?>
<?= $champ('nom', 'text', 'autocomplete="name" maxlength="100"', true) ?>
<?= $champ('email', 'email', 'autocomplete="email" maxlength="200" dir="ltr"', true, 'demi') ?>
<?= $champ('telephone', 'tel', 'autocomplete="tel" maxlength="30" dir="ltr"', false, 'demi') ?>
<?= $champ('message', 'zone', 'maxlength="4000"', true) ?>
<div class="piege" aria-hidden="true"><label for="site_web"><?= txt('contact.piege') ?></label><input id="site_web" name="site_web" tabindex="-1" autocomplete="off"></div>
<input type="hidden" name="jeton" value="<?= e(jeton_contact()) ?>">
<button type="submit" class="envoyer"><?= txt('contact.envoyer') ?></button><?= bouton_whatsapp('clair') ?>
</form>
</section>
<section class="contact-citation"><p><?= txt('contact.citation') ?></p></section>
</main>
