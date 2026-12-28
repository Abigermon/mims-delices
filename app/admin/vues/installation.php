<h1>Première connexion</h1>
<?php if (!$prete): ?><p>Remplissez « cle_installation » dans config.php (20 caractères au moins), puis rechargez cette page.</p>
<?php else: ?>
<form method="post" class="etroit"><?= champ_csrf() ?>
<label for="cle">Clé d’installation (dans config.php)</label><input id="cle" name="cle" type="password" autocomplete="off" required>
<label for="email">Votre email</label><input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
<label for="nouveau">Mot de passe (12 caractères au moins)</label><input id="nouveau" name="nouveau" type="password" autocomplete="new-password" minlength="12" required>
<label for="encore">Le même mot de passe</label><input id="encore" name="encore" type="password" autocomplete="new-password" minlength="12" required>
<button type="submit" class="bouton">Créer mon accès</button>
</form>
<?php endif ?>
