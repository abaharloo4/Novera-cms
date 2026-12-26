<?php

declare(strict_types=1);

/**
 * cPanel public_html/ root shim.
 * Used when shared hosting locks document root to public_html/.
 * Must be paired with deploy/cpanel/.htaccess blocking direct access to Core directories.
 */
require __DIR__.'/public/index.php';
