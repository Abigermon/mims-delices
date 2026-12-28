<?php
declare(strict_types=1);

function envoyer_courriel(string $vers, string $sujet, string $texte, string $repondre = ''): bool
{
    $de = (string) config('courriel_expediteur');
    foreach (array_filter([$vers, $de, $repondre]) as $adresse) {
        if (!filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
            error_log('Email non envoyé : adresse invalide dans config.php ou le message.');
            return false;
        }
    }
    $sujet = trim((string) preg_replace('~[\r\n\t]+~', ' ', $sujet));
    $entetes = [
        'From' => "Mims Delices <$de>",
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'base64',
    ];
    if ($repondre !== '') {
        $entetes['Reply-To'] = $repondre;
    }
    $corps = chunk_split(base64_encode($texte));
    $sujetCode = mb_encode_mimeheader($sujet, 'UTF-8', 'B', "\r\n");

    try {
        switch (config('courriel_mode')) {
            case 'journal':
                $ligne = json_encode(['vers' => $vers, 'sujet' => $sujet, 'repondre' => $repondre, 'texte' => $texte], JSON_UNESCAPED_UNICODE);
                return file_put_contents(DOSSIER_DONNEES . '/courriels.log', $ligne . "\n", FILE_APPEND | LOCK_EX) !== false;
            case 'smtp':
                envoyer_smtp($vers, $de, ['To' => $vers, 'Subject' => $sujetCode, 'Date' => date(DATE_RFC2822), 'Message-ID' => '<' . bin2hex(random_bytes(16)) . strstr($de, '@') . '>'] + $entetes, $corps);
                return true;
            default:
                return mail($vers, $sujetCode, $corps, $entetes);
        }
    } catch (Throwable $e) {
        error_log('Email non envoyé : ' . $e->getMessage());
        return false;
    }
}

function envoyer_smtp(string $vers, string $de, array $entetes, string $corps): void
{
    $c = (array) config('smtp');
    $port = (int) $c['port'];
    $flux = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . $c['hote'] . ":$port", $numero, $erreur, 10);
    if (!$flux) {
        throw new RuntimeException("serveur SMTP injoignable ($erreur)");
    }
    stream_set_timeout($flux, 15);
    // Les réponses du serveur ne vont pas dans le journal : elles peuvent contenir l'identifiant.
    $dire = function (?string $commande, int $attendu) use ($flux): void {
        if ($commande !== null) {
            fwrite($flux, $commande . "\r\n");
        }
        do {
            $ligne = fgets($flux, 1024);
            if ($ligne === false) {
                throw new RuntimeException('connexion SMTP coupée');
            }
        } while (($ligne[3] ?? ' ') === '-');
        if ((int) $ligne !== $attendu) {
            throw new RuntimeException('réponse SMTP ' . (int) $ligne . " au lieu de $attendu");
        }
    };
    try {
        $nom = ltrim((string) strstr($de, '@'), '@');
        $dire(null, 220);
        $dire("EHLO $nom", 250);
        if ($port !== 465) {
            $dire('STARTTLS', 220);
            if (!stream_socket_enable_crypto($flux, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('chiffrement SMTP impossible');
            }
            $dire("EHLO $nom", 250);
        }
        if ($c['utilisateur'] !== '') {
            $dire('AUTH LOGIN', 334);
            $dire(base64_encode($c['utilisateur']), 334);
            $dire(base64_encode($c['mot_de_passe']), 235);
        }
        $dire("MAIL FROM:<$de>", 250);
        $dire("RCPT TO:<$vers>", 250);
        $dire('DATA', 354);
        $message = '';
        foreach ($entetes as $cle => $valeur) {
            $message .= "$cle: $valeur\r\n";
        }
        $dire($message . "\r\n" . $corps . "\r\n.", 250);
        fwrite($flux, "QUIT\r\n");
    } finally {
        fclose($flux);
    }
}
