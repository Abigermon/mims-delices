<h1>Nouveau mot de passe</h1>
<form method="post" action="<?= e(lien_admin('nouveau-mot-de-passe')) ?>" class="etroit"><?= champ_csrf() ?><input type="hidden" name="jeton" value="<?= e($jeton) ?>">
<label for="nouveau">Mot de passe (12 caractères au moins)</label><input id="nouveau" name="nouveau" type="password" autocomplete="new-password" minlength="12" required>
<label for="encore">Le même mot de passe</label><input id="encore" name="encore" type="password" autocomplete="new-password" minlength="12" required>
<button type="submit" class="bouton">Enregistrer</button>
</form>
