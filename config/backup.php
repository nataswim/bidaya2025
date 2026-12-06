<?php

return [

    // Dossier des sauvegardes (en production : hors du site, ex. /home/elha2196/backups/auto)
    'path' => env('BACKUP_PATH', storage_path('app/backups')),

    // Programme de dump : mysqldump (MAMP) ou mariadb-dump (o2switch)
    'dump_binary' => env('BACKUP_DUMP_BINARY', 'mysqldump'),

    // Nombre de jours de sauvegardes conservées
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),

    // Destinataire de l'alerte en cas d'échec
    'alert_email' => env('BACKUP_ALERT_EMAIL', 'natation.swimming@gmail.com'),

];
