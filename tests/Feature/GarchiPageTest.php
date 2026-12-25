<?php

namespace Tests\Feature;

use Exception;
use GarchiCMS\Contracts\GarchiPage;
use GarchiCMS\GarchiCMS;
use GarchiCMS\Wrappers\Headless;
use Mockery;
use Mockery\ExpectationInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GarchiPageTest extends TestCase
{
    private function fakeGarchi(): ExpectationInterface
    {
        $this->withoutVite();

        $garchi = new GarchiCMS('test-key');
        $garchi->headless = Mockery::mock(Headless::class);
        $this->app->instance(GarchiCMS::class, $garchi);

        return $garchi->headless->shouldReceive('getPage')->once();
    }

    private function page(): GarchiPage
    {
        return new GarchiPage(['id' => '1', 'title' => 'Welcome', 'slug' => '/', 'sections' => [
            ['id' => '1', 'name' => 'RichTextBlock', 'props' => ['content' => '<p>Hello</p>'], 'children' => [], 'order' => 0],
        ]]);
    }

    public function test_it_renders_a_page(): void
    {
        $this->fakeGarchi()->andReturn($this->page());

        $this->get('/')->assertOk()->assertSee('Welcome')->assertSee('<p>Hello</p>', false);
    }

    public static function previewRequests(): array
    {
        return [
            'no token in the address' => ['secret', '/', 'live'],
            'correct token' => ['secret', '/?preview_token=secret', 'draft'],
            'wrong token' => ['secret', '/?preview_token=wrong', 'live'],
            'token sent as an array' => ['secret', '/?preview_token[]=secret', 'live'],
            'token missing from config' => [null, '/?preview_token=', 'live'],
            'token blank in config' => ['', '/?preview_token=', 'live'],
        ];
    }

    #[DataProvider('previewRequests')]
    public function test_production_shows_drafts_only_with_the_right_token(?string $token, string $url, string $mode): void
    {
        $this->app['env'] = 'production';
        config(['services.garchi.preview_token' => $token]);

        $this->fakeGarchi()
            ->with(Mockery::on(fn (array $params) => $params['mode'] === $mode))
            ->andReturn($this->page());

        $this->get($url)->assertOk();
    }

    public function test_a_missing_page_is_a_404(): void
    {
        $this->fakeGarchi()->andThrow(new Exception(
            'API Error: Client error: `POST https://garchi.co.uk/api/v2/page` resulted in a `404 Not Found` response'
        ));

        $this->get('/missing')->assertNotFound();
    }

    public function test_other_api_errors_are_not_hidden(): void
    {
        $this->fakeGarchi()->andThrow(new Exception(
            'API Error: Client error: `POST https://garchi.co.uk/api/v2/page` resulted in a `401 Unauthorized` response'
        ));

        $this->get('/')->assertStatus(500);
    }
}
