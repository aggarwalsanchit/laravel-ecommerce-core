<?php
return [
    'enabled' => env('DATABASE_BACKUP_ENABLED', false),
    'binary' => env('DATABASE_BACKUP_BINARY'),
    'defaults_file' => env('DATABASE_BACKUP_DEFAULTS_FILE'),
];
