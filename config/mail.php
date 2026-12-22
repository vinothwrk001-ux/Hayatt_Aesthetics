<?php
// SMTP Configuration for Hayatt Aesthetics contact form.
// You can edit these values directly here OR from Admin -> Settings.
// For Gmail: enable 2-Step Verification and generate a 16-character App Password.
return [
    'smtp_enabled'    => false,
    'smtp_host'       => 'smtp.gmail.com',
    'smtp_port'       => 587,
    'smtp_encryption' => 'tls', // 'tls' (port 587), 'ssl' (port 465), or 'none'
    'smtp_username'   => '',
    'smtp_password'   => '',
    'from_email'      => 'hayattaesthetics@gmail.com',
    'from_name'       => 'Hayatt Aesthetics Website',
    'to_email'        => 'hayattaesthetics@gmail.com',
];
