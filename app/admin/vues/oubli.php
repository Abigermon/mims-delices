<h1>Mot de passe oublié</h1>
<form method="post" class="etroit"><?= champ_csrf() ?>
<label for="email">Votre email</label><input id="email" name="email" type="email" autocomplete="username" required>
<button type="submit" class="bouton">Recevoir un lien</button>
<p><a href="<?= e(lien_admin('connexion')) ?>">Retour à la connexion</a></p>
</form>
