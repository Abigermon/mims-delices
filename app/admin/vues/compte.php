<h1>Mon compte</h1>
<form method="post" class="etroit"><?= champ_csrf() ?>
<label for="email">Email (sert aussi à retrouver l’accès)</label><input id="email" name="email" type="email" autocomplete="username" required value="<?= e($compte['email']) ?>">
<label for="actuel">Mot de passe actuel</label><input id="actuel" name="actuel" type="password" autocomplete="current-password" required>
<label for="nouveau">Nouveau mot de passe (laisser vide pour le garder)</label><input id="nouveau" name="nouveau" type="password" autocomplete="new-password" minlength="12">
<label for="encore">Le même nouveau mot de passe</label><input id="encore" name="encore" type="password" autocomplete="new-password" minlength="12">
<button type="submit" class="bouton">Enregistrer</button>
</form>
