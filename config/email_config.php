<?php
// config/email_config.php

/**
 * PHPMailer SMTP Configuration for Horizon Connect
 *
 * IMPORTANT: REPLACE ALL PLACEHOLDER VALUES WITH YOUR ACTUAL EMAIL SERVER DETAILS.
 * This is where most "Could not authenticate" errors originate.
 * If using Gmail/Outlook, you likely need an "App Password".
 */

// --- SMTP Server Settings ---

// Your SMTP host (e.g., 'smtp.gmail.com', 'smtp.office365.com', 'mail.yourdomain.com')
define('SMTP_HOST', 'smtp.gmail.com');

// Your SMTP username (usually your full email address)
define('SMTP_USERNAME', 'singhanki136@gmail.com'); // <<<--- REPLACE WITH YOUR REAL GMAIL ADDRESS

// Your SMTP password or application-specific password (if using Gmail/Outlook with 2FA)
define('SMTP_PASSWORD', 'gskpjxawbjxjtfvw'); // <<<--- THIS IS YOUR GENERATED APP PASSWORD (NO SPACES!)

// The port for your SMTP server (e.g., 587 for TLS, 465 for SSL)
define('SMTP_PORT', 587); // Common for TLS

// The encryption protocol to use ('tls' or 'ssl'). 'tls' is common for port 587.
define('SMTP_SECURE', 'tls'); // Use 'tls' for port 587 with Gmail

// --- Sender Information ---

// The email address that will appear as the sender
define('FROM_EMAIL', 'no-reply@yourdomain.com'); // Or your Gmail address
// For production, it's common to use a 'no-reply' address on your actual domain.
// If you just want it to work with Gmail, you can use your_gmail_address@gmail.com here too.

// The name that will appear as the sender
define('FROM_NAME', 'Horizon Connect Support');

?>