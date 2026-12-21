<?php

return [
    'allow_http_office_network' => env('ALLOW_HTTP_OFFICE_NETWORK', false),
    'office_networks' => array_values(array_filter(array_map('trim', explode(',', env('OFFICE_NETWORKS', '127.0.0.1/32,::1/128'))))),
];
