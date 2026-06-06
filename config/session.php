<?php


return [

    'driver' => env('SESSION_DRIVER', 'file'),

    'cookie' => 'cour_supreme_session',

    'path' => '/',

    'domain' => null,

    'secure' => false,

    'http_only' => true,

    'same_site' => 'lax',

    'partitioned' => false,
];