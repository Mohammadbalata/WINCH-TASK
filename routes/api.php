<?php

declare(strict_types=1);

/*
 * Intentionally empty.
 *
 * This file exists only so Laravel registers the `api` middleware group
 * and the `/api` prefix in `bootstrap/app.php::withRouting(api: ...)`.
 * Each Presentation panel attaches its own routes via its
 * `{Panel}RouteServiceProvider` so panels stay self-contained.
 */
