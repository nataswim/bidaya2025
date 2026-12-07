<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sauvegarde de la base, chaque nuit
Schedule::command('backup:database')->dailyAt('02:30')->withoutOverlapping();

// Fin des accès premium expirés, chaque nuit
Schedule::command('premium:expire')->dailyAt('03:10');

// Mise à jour automatique du sitemap, chaque nuit
Schedule::command('sitemap:auto')->dailyAt('04:20')->withoutOverlapping();

// Rappel par e-mail avant la fin du Premium (15 jours puis 3 jours avant), chaque matin
Schedule::command('premium:remind')->dailyAt('07:40');

// Notification « Nouvel article » aux abonnés de l'application, toutes les 15 minutes
Schedule::command('articles:notify-new')->everyFifteenMinutes();
