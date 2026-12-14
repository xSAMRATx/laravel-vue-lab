<?php

use Tests\TestCase;

/*
 * tests/Pest.php — Pest's setup file (level 95).
 * Pest is a nicer syntax ON TOP of PHPUnit, not a replacement: the class
 * tests in tests/Feature keep running exactly as before, and Pest-style
 * files (like PestDealsTest.php) run beside them in the same command:
 *   php artisan test     (runs both styles)
 *   vendor/bin/pest      (same, Pest's own runner + prettier output)
 * This file says: every Pest test in Feature/ gets our TestCase, so $this
 * inside a test closure is the Laravel test case (getJson, actingAs, ...).
 */

uses(TestCase::class)->in('Feature');
