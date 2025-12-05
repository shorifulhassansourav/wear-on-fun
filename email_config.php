<?php
// Email configuration
return [
    // Development settings (for testing on localhost)
    'development' => [
        'host' => 'smtp.gmail.com',
        'username' => 'shorifulhasan178@gmail.com',
        'password' => 'Banglade@123',
        'port' => 587,
        'encryption' => 'tls',
        'from' => [
            'email' => 'shorifulhasan178@gmail.com',
            'name' => 'Sourav'
        ]
    ],
    
    // Production settings (for live server)
    'production' => [
        'host' => 'mail.wearonbd.com', // Your domain's SMTP server
        'username' => 'noreply@wearonbd.com', // Your email address
        'password' => 'wearon@2024', // Your email password
        'port' => 465, // SSL port (or 587 for TLS)
        'encryption' => 'ssl', // SSL encryption (or 'tls' for TLS)
        'from' => [
            'email' => 'noreply@wearonbd.com',
            'name' => 'WEARON'
        ]
    ]
];
?>