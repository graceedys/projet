<?php

return [
    'base_url' => env('NEXTCLOUD_BASE_URL'),
    'web_base_url' => env('NEXTCLOUD_WEB_BASE_URL'),
    'username' => env('NEXTCLOUD_USERNAME'),
    'password' => env('NEXTCLOUD_PASSWORD'),
    'root_folder' => env('NEXTCLOUD_BASE_FOLDER', '/CourSupreme'),
    'ocs_base_url' => env('NEXTCLOUD_OCS_BASE_URL'),
    'share_api_base_url' => env('NEXTCLOUD_SHARE_API_BASE_URL'),
    'webdav_base_url' => env('NEXTCLOUD_WEBDAV_BASE_URL'),
];