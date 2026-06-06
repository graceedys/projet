<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('app:about-cs', function () {
    $this->comment('Cour suprême - Suivi des dossiers');
});
