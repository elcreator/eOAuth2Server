<?php

return [
    'consent' => [
        'page_title' => 'Authorize an app',
        'error_title' => 'Authorization unavailable',
        'error_client_id_length' => 'The client ID is longer than :max characters.',
        'error_too_many' => 'Too many requests. Try again in a minute.',
        'error_document' => 'The app\'s client metadata document could not be loaded or is not valid. Try again in a minute.',
        'error_client' => 'The client or callback URL is not registered.',
        'error_expired' => 'This approval expired. Reload the request to continue.',
        'error_scope' => 'A chosen permission is not available to your account. Reload the request to continue.',
        'sign_in_title' => 'Sign in to Evolution CMS',
        'sign_in_intro' => 'Sign in to review the request from :app.',
        'sign_in' => 'Sign in',
        'sign_in_note' => 'You will return to this request after signing in. If the manager opens instead, go back to this page and :reload.',
        'sign_in_reload' => 'reload it',
        'title' => 'Allow :app to connect?',
        'intro' => 'This app will use your Evolution CMS account to access :resource.',
        'callback' => 'The response goes to :host.',
        'loopback' => 'This address is your own computer: a program running on it will receive the access. Continue only if you started this from that program.',
        'self_name' => 'The app calls itself “:name”. This name is not verified.',
        'permissions' => 'Permissions',
        'empty' => 'Choose at least one permission, or deny the request.',
        'requested' => 'requested',
        'deny' => 'Deny',
        'allow' => 'Allow access',
    ],
];
