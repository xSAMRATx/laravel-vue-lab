<?php

/*
 * routes/web.php must send the Vue page for every URL, but never for /api.
 */

namespace Tests\Feature;

use Tests\TestCase;

class SpaRouteTest extends TestCase
{
    public function test_any_page_url_returns_the_vue_shell(): void
    {
        foreach (['/', '/levels/3', '/demo/deals/1', '/some/unknown/page', '/updates'] as $url) {
            $this->withoutVite()->get($url)->assertOk()->assertSee('<div id="app"></div>', false);
        }
    }

    public function test_unknown_api_urls_are_json_404_not_the_vue_page(): void
    {
        $this->getJson('/api/nope')->assertNotFound()->assertDontSee('id="app"', false);
    }
}
