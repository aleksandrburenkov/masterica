<?php

namespace App\Http\Controllers;

use App\Support\Seo\SitemapBuilder;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(private readonly SitemapBuilder $sitemap) {}

    public function index(): Response
    {
        return $this->xml($this->sitemap->xml());
    }

    public function part(int $part): Response
    {
        $xml = $this->sitemap->part($part);

        abort_if($xml === null, 404);

        return $this->xml($xml);
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
