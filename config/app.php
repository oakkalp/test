<?php

return [
    'name' => getenv('APP_NAME') ?: 'AI Social SaaS',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => filter_var(getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOL),
];
