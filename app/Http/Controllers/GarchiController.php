<?php

namespace App\Http\Controllers;

use Exception;
use GarchiCMS\Contracts\GarchiPage;
use GarchiCMS\GarchiCMS;
use Illuminate\Http\Request;

class GarchiController extends Controller
{
    public function __construct(private GarchiCMS $client) {}

    public function index(Request $request, string $slug = '/')
    {
        return view('garchi.index', [
            'page' => $this->getPage($slug, $this->mode($request)),
        ]);
    }

    /**
     * Production shows published content, unless the request has the preview token.
     * Every other environment shows drafts.
     */
    private function mode(Request $request): string
    {
        if (! app()->isProduction()) {
            return 'draft';
        }

        $expected = config('services.garchi.preview_token');
        $given = $request->query('preview_token');

        // A blank token never matches, so previews stay off until one is set.
        $canPreview = is_string($expected) && $expected !== ''
            && is_string($given) && hash_equals($expected, $given);

        return $canPreview ? 'draft' : 'live';
    }

    private function getPage(string $slug, string $mode): GarchiPage
    {
        try {
            return $this->client->headless->getPage([
                'slug' => $slug,
                'mode' => $mode,
                'space_uid' => config('services.garchi.space_uid'),
            ]);
        } catch (Exception $e) {
            // The SDK gives the HTTP status only in the exception message.
            abort_if(str_contains($e->getMessage(), 'resulted in a `404 '), 404);

            throw $e;
        }
    }
}
