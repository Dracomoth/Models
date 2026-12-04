<?php
/**
 * Database & Application Configuration Template
 * 
 * Copy this file to 'config.php' in this directory (or project root)
 * and fill in your actual credentials.
 * 
 * NOTE: 'config.php' is ignored by Git to prevent exposing credentials.
 */

return [
    // -------------------------------------------------------------------------
    // Database Configuration (MySQL / MariaDB)
    // Supports both local (e.g., localhost, Docker) and remote database servers.
    // -------------------------------------------------------------------------
    'database' => [
        // Database driver (mysql)
        'driver'    => 'mysql',

        // Hostname or IP address:
        // - Local: '127.0.0.1' or 'localhost'
        // - Remote / Cloud: 'db.example.com' or remote IP address
        'host'      => '127.0.0.1',

        // Port (default MySQL port is 3306)
        'port'      => 3306,

        // Database schema / catalog name
        'database'  => 'basephp_db',

        // Database username
        'username'  => 'db_user',

        // Database password
        'password'  => 'your_secure_password_here',

        // Character encoding and collation
        'charset'   => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',

        // PDO connection options
        'options'   => [
            // Throw exceptions on SQL errors
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Return associative arrays by default
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use native prepared statements
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Connection timeout in seconds
            PDO::ATTR_TIMEOUT            => 5,

            // Optional: For secure remote connections requiring SSL/TLS, uncomment below:
            // PDO::MYSQL_ATTR_SSL_CA    => '/path/to/ca-cert.pem',
            // PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
        ],
    ],

    // -------------------------------------------------------------------------
    // Backblaze B2 & Cloudflare Proxy Configuration
    // -------------------------------------------------------------------------
    'blackblaze' => [
        // Backblaze B2 Application Key ID (or S3 Access Key ID)
        'key_id'               => 'your_b2_key_id_here',
        // Backblaze B2 Application Key (or S3 Secret Access Key)
        'application_key'      => 'your_b2_application_key_here',
        // Target private bucket name
        'bucket_name'          => 'ImageModelsFileServer',
        // Folder inside the bucket where model images are stored
        'models_folder'        => 'models',
        // Folder inside the bucket where generated sample images are stored
        'images_folder'        => 'images',
        // Folder inside the bucket where prompt sample images are stored
        'samples_folder'       => 'samples',
        // Bucket ID (optional: auto-discovered via API if key has bucket scope or list access)
        'bucket_id'            => '',
        // Server URL / API Endpoint (default: 'https://api.backblazeb2.com')
        'server_url'           => 'https://api.backblazeb2.com',
        // S3-compatible endpoint (e.g. 'https://s3.eu-central-003.backblazeb2.com')
        's3_endpoint'          => 'https://s3.eu-central-003.backblazeb2.com',
        // Region (e.g. 'eu-central-003')
        'region'               => 'eu-central-003',
        // Cloudflare Worker proxy URL for Bandwidth Alliance zero-egress downloads
        'cloudflare_proxy_url' => 'https://your-worker.your-subdomain.workers.dev',
        // Download routing mode: 'cloudflare' | 'backblaze' | 'cloudflare_fallback'
        'download_mode'        => 'cloudflare_fallback',
        // Validity duration for temporary download URLs in seconds (default: 3600 = 1 hour)
        'download_expiry'      => 3600,
    ],

    // -------------------------------------------------------------------------
    // Application Settings
    // -------------------------------------------------------------------------
    'app' => [
        'name'        => 'BasePHP',
        'environment' => 'development', // 'development' or 'production'
        'debug'       => true,
        'url'         => 'http://localhost:8000',
    ],
];
