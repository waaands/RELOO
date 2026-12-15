<?php

namespace Tests\Feature;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class MarketplaceCatalogTest extends TestCase
{
    public function test_homepage_serves_the_original_marketplace_file(): void
    {
        $path = public_path('reloo-marketplace.html');

        $response = $this->get(route('home'))->assertOk();

        $this->assertFileExists($path);
        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $this->assertSame(realpath($path), $response->baseResponse->getFile()->getRealPath());
    }

    public function test_catalog_route_opens_the_catalog_section_of_the_original_page(): void
    {
        $this->get(route('catalog.index'))->assertRedirect('/#katalog');
    }
}
