<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public function terms(): View
    {
        return view('pages.terms');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function cookies(): View
    {
        return view('pages.cookies');
    }

    public function sitemap(): View
    {
        $vehicles = Vehicle::query()->orderBy('category')->orderBy('name')->get();
        $categories = $vehicles->pluck('category')->filter()->unique()->values();

        return view('pages.sitemap', [
            'vehicles' => $vehicles,
            'categories' => $categories,
        ]);
    }

    public function sitemapXml(): Response
    {
        $vehicles = Vehicle::query()->orderBy('name')->get();
        $categories = $vehicles->pluck('category')->filter()->unique()->values();

        return response()
            ->view('pages.sitemap-xml', [
                'vehicles' => $vehicles,
                'categories' => $categories,
            ])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /book/',
            'Disallow: /booking/',
            'Sitemap: ' . route('sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
