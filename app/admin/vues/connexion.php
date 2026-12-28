<h1>Connexion</h1>
<form method="post" class="etroit"><?= champ_csrf() ?>
<label for="email">Email</label><input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
<label for="mot_de_passe">Mot de passe</label><input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required>
<button type="submit" class="bouton">Se connecter</button>
<p><a href="<?= e(lien_admin('oubli')) ?>">Mot de passe oublié</a></p>
</form>
