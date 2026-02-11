<?php
/**
 * Résidence Madior - Traitement des Réservations
 * Ce script traite les demandes de réservation et les envoie par email
 */

// Configuration de l'en-tête pour JSON
header('Content-Type: application/json; charset=utf-8');

// Configuration de la sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Permettre uniquement les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Configuration email - À PERSONNALISER
define('EMAIL_TO', 'contact@residencemadior.com'); // Email de destination
define('EMAIL_FROM', 'noreply@residencemadior.com'); // Email d'envoi
define('SITE_NAME', 'Résidence Madior');

// Fonction de validation et nettoyage
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Fonction de validation email
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Fonction de validation téléphone (format international)
function validate_phone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return (strlen($phone) >= 9 && strlen($phone) <= 15);
}

// Fonction de validation date
function validate_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

try {
    // Récupération et validation des données
    $nom = isset($_POST['nom']) ? clean_input($_POST['nom']) : '';
    $telephone = isset($_POST['telephone']) ? clean_input($_POST['telephone']) : '';
    $email = isset($_POST['email']) ? clean_input($_POST['email']) : '';
    $dateArrivee = isset($_POST['dateArrivee']) ? clean_input($_POST['dateArrivee']) : '';
    $dateDepart = isset($_POST['dateDepart']) ? clean_input($_POST['dateDepart']) : '';
    $typeChambre = isset($_POST['typeChambre']) ? clean_input($_POST['typeChambre']) : '';
    $personnes = isset($_POST['personnes']) ? clean_input($_POST['personnes']) : '';
    $message = isset($_POST['message']) ? clean_input($_POST['message']) : '';

    // Validation des champs obligatoires
    $errors = [];

    if (empty($nom) || strlen($nom) < 3) {
        $errors[] = 'Le nom doit contenir au moins 3 caractères';
    }

    if (empty($telephone) || !validate_phone($telephone)) {
        $errors[] = 'Numéro de téléphone invalide';
    }

    if (empty($email) || !validate_email($email)) {
        $errors[] = 'Email invalide';
    }

    if (empty($dateArrivee) || !validate_date($dateArrivee)) {
        $errors[] = 'Date d\'arrivée invalide';
    }

    if (empty($dateDepart) || !validate_date($dateDepart)) {
        $errors[] = 'Date de départ invalide';
    }

    // Vérifier que la date de départ est après la date d'arrivée
    if (!empty($dateArrivee) && !empty($dateDepart)) {
        $arrival = new DateTime($dateArrivee);
        $departure = new DateTime($dateDepart);
        if ($departure <= $arrival) {
            $errors[] = 'La date de départ doit être après la date d\'arrivée';
        }

        // Calculer le nombre de nuits
        $interval = $arrival->diff($departure);
        $nights = $interval->days;
    }

    if (empty($typeChambre) || !in_array($typeChambre, ['standard', 'deluxe', 'studio'])) {
        $errors[] = 'Type de chambre invalide';
    }

    if (empty($personnes) || !in_array($personnes, ['1', '2', '3', '4'])) {
        $errors[] = 'Nombre de personnes invalide';
    }

    // Si des erreurs existent, les retourner
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => implode(', ', $errors)
        ]);
        exit;
    }

    // Mapping des types de chambres
    $chambreTypes = [
        'standard' => 'Chambre Standard - 45 000 FCFA/nuit',
        'deluxe' => 'Chambre Deluxe - 75 000 FCFA/nuit',
        'studio' => 'Studio Complet - 95 000 FCFA/nuit'
    ];

    // Calculer le prix total estimé
    $prices = ['standard' => 45000, 'deluxe' => 75000, 'studio' => 95000];
    $prixTotal = $nights * $prices[$typeChambre];

    // Préparer l'email pour l'administrateur
    $subject = "Nouvelle Réservation - " . SITE_NAME;
    
    $email_body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f5f5f5; }
            .header { background: #1a4d2e; color: white; padding: 20px; text-align: center; }
            .content { background: white; padding: 30px; margin-top: 20px; border-radius: 5px; }
            .info-row { margin: 15px 0; padding: 10px; background: #f9f9f9; border-left: 4px solid #c6a055; }
            .label { font-weight: bold; color: #1a4d2e; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Nouvelle Demande de Réservation</h1>
            </div>
            <div class='content'>
                <h2>Informations du Client</h2>
                <div class='info-row'>
                    <span class='label'>Nom complet:</span> " . htmlspecialchars($nom) . "
                </div>
                <div class='info-row'>
                    <span class='label'>Téléphone:</span> " . htmlspecialchars($telephone) . "
                </div>
                <div class='info-row'>
                    <span class='label'>Email:</span> " . htmlspecialchars($email) . "
                </div>
                
                <h2>Détails de la Réservation</h2>
                <div class='info-row'>
                    <span class='label'>Date d'arrivée:</span> " . date('d/m/Y', strtotime($dateArrivee)) . "
                </div>
                <div class='info-row'>
                    <span class='label'>Date de départ:</span> " . date('d/m/Y', strtotime($dateDepart)) . "
                </div>
                <div class='info-row'>
                    <span class='label'>Nombre de nuits:</span> " . $nights . "
                </div>
                <div class='info-row'>
                    <span class='label'>Type de chambre:</span> " . $chambreTypes[$typeChambre] . "
                </div>
                <div class='info-row'>
                    <span class='label'>Nombre de personnes:</span> " . htmlspecialchars($personnes) . "
                </div>
                <div class='info-row'>
                    <span class='label'>Prix total estimé:</span> " . number_format($prixTotal, 0, ',', ' ') . " FCFA
                </div>
                " . (!empty($message) ? "
                <h2>Message du Client</h2>
                <div class='info-row'>
                    " . nl2br(htmlspecialchars($message)) . "
                </div>
                " : "") . "
                
                <p style='margin-top: 30px; padding: 15px; background: #fff3cd; border-radius: 5px;'>
                    <strong>Action requise:</strong> Veuillez contacter le client rapidement pour confirmer la disponibilité et finaliser la réservation.
                </p>
            </div>
            <div class='footer'>
                <p>Cette demande a été envoyée depuis le site web de " . SITE_NAME . "</p>
                <p>Date: " . date('d/m/Y à H:i') . "</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // En-têtes de l'email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: " . SITE_NAME . " <" . EMAIL_FROM . ">" . "\r\n";
    $headers .= "Reply-To: " . $email . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Envoi de l'email
    $mail_sent = mail(EMAIL_TO, $subject, $email_body, $headers);

    if ($mail_sent) {
        // Envoyer un email de confirmation au client
        $client_subject = "Confirmation de votre demande - " . SITE_NAME;
        $client_body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1a4d2e; color: white; padding: 20px; text-align: center; }
                .content { background: white; padding: 30px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Merci pour votre demande !</h1>
                </div>
                <div class='content'>
                    <p>Bonjour " . htmlspecialchars($nom) . ",</p>
                    <p>Nous avons bien reçu votre demande de réservation pour la période du <strong>" . date('d/m/Y', strtotime($dateArrivee)) . "</strong> au <strong>" . date('d/m/Y', strtotime($dateDepart)) . "</strong>.</p>
                    <p>Notre équipe vous contactera dans les plus brefs délais pour confirmer la disponibilité et finaliser votre réservation.</p>
                    <p>À très bientôt à la Résidence Madior !</p>
                    <p style='margin-top: 30px;'>
                        <strong>L'équipe de " . SITE_NAME . "</strong><br>
                        Téléphone: +221 XX XXX XX XX<br>
                        WhatsApp: +221 XX XXX XX XX
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";

        $client_headers = "MIME-Version: 1.0" . "\r\n";
        $client_headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        $client_headers .= "From: " . SITE_NAME . " <" . EMAIL_FROM . ">" . "\r\n";

        mail($email, $client_subject, $client_body, $client_headers);

        // ============ SAUVEGARDE EN BASE DE DONNÉES (Optionnel) ============
        // Décommenter cette section si vous voulez sauvegarder en BDD
        /*
        require_once 'db_config.php';
        
        $stmt = $pdo->prepare("
            INSERT INTO reservations 
            (nom, telephone, email, date_arrivee, date_depart, type_chambre, personnes, message, prix_total, statut, date_creation) 
            VALUES 
            (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente', NOW())
        ");
        
        $stmt->execute([
            $nom, 
            $telephone, 
            $email, 
            $dateArrivee, 
            $dateDepart, 
            $typeChambre, 
            $personnes, 
            $message, 
            $prixTotal
        ]);
        */

        echo json_encode([
            'success' => true,
            'message' => 'Votre demande de réservation a été envoyée avec succès ! Nous vous contacterons rapidement.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer ou nous contacter directement.'
        ]);
    }

} catch (Exception $e) {
    error_log('Erreur réservation: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur s\'est produite. Veuillez réessayer plus tard.'
    ]);
}
?>