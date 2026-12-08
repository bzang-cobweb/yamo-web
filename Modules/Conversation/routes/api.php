<?php

use Illuminate\Support\Facades\Route;

// Les routes des conversations (lecture, envoi) arrivent avec les étapes 4 et 5 du chantier 2026-12-08-conversations.
Route::middleware(['auth:sanctum'])->prefix('v1')->group(function (): void {});
