<?php

return [
    'title' => [
        '401' => 'You need to sign in first',
        '403' => 'You do not have access',
        '404' => 'Page not found',
        '419' => 'Your session has expired',
        '429' => 'Too many requests',
        '500' => 'Something broke on our side',
        '503' => 'Down for maintenance',
        'default' => 'Something went wrong',
    ],

    'message' => [
        '401' => 'This page is only available after you sign in. Please sign in with your NIPD and date of birth.',
        '403' => 'Your account is not allowed to open this page. Ask a librarian if you think this is a mistake.',
        '404' => 'The address you opened does not exist. The link may have changed, or the book you are looking for was removed from the catalogue.',
        '419' => 'The page stayed open too long and its security token expired. Reload the page and try again.',
        '429' => 'You sent too many requests in a short time. Please wait a moment and try again.',
        '500' => 'The system could not finish your request. Your data is safe — try reloading, and contact a librarian if it keeps happening.',
        '503' => 'The library is being updated. Please come back in a moment.',
        'default' => 'Your request could not be processed. Please try again or contact a librarian.',
    ],

    'action' => [
        'home' => 'Go to start page',
        'retry' => 'Reload',
        'dashboard' => 'Open dashboard',
        'sign_in' => 'Student sign-in',
        'hint' => 'Error code :code · if it keeps happening, contact a librarian.',
    ],

];
