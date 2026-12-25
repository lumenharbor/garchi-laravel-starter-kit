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

    private function page(string $section = 'RichTextBlock', array $props = ['content' => '<p>Hello</p>']): GarchiPage
    {
        return new GarchiPage(['id' => '1', 'title' => 'Welcome', 'slug' => '/', 'sections' => [
            ['id' => '1', 'name' => $section, 'props' => $props, 'children' => [], 'order' => 0],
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

    public static function sections(): array
    {
        return array_map(fn (string $name) => [$name], [
            'Container', 'CTABanner', 'FeatureCard', 'FeatureGrid', 'GridLayout', 'HeroContainer',
            'ImageTextSplit', 'LinkButton', 'MarkdownRenderer', 'RichTextBlock', 'TestimonialBlock',
        ]);
    }

    #[DataProvider('sections')]
    public function test_sections_keep_the_visual_editor_attributes(string $name): void
    {
        $this->fakeGarchi()->andReturn($this->page($name, ['data-garchi-section-id' => 'abc"><b>']));

        $this->get('/')->assertOk()->assertSee('data-garchi-section-id="abc&quot;&gt;&lt;b&gt;"', false);
    }

    public function test_a_feature_card_link_works_and_its_description_is_sanitised(): void
    {
        $this->fakeGarchi()->andReturn($this->page('FeatureCard', [
            'title' => 'Card',
            'link_url' => 'https://example.com/a?b=1&c="2',
            'description' => '<p onclick="evil()">Safe</p><a href="javascript:evil()">Link</a>',
        ]));

        $this->get('/')
            ->assertOk()
            ->assertSee('href="https://example.com/a?b=1&amp;c=&quot;2"', false)
            ->assertSee('<p>Safe</p>Link', false)
            ->assertDontSee('evil()', false);
    }

    public function test_a_feature_card_without_a_link_keeps_safe_links_in_its_description(): void
    {
        $this->fakeGarchi()->andReturn($this->page('FeatureCard', [
            'description' => '<a href="https://example.com">Good</a><a href="javascript:evil()">Bad</a>',
        ]));

        $this->get('/')
            ->assertOk()
            ->assertSee('<a href="https://example.com">Good</a>', false)
            ->assertDontSee('evil()', false);
    }

    public static function linkComponents(): array
    {
        return [
            'FeatureCard' => ['FeatureCard', 'link_url', []],
            'LinkButton' => ['LinkButton', 'href', []],
            'CTABanner' => ['CTABanner', 'button_url', ['button_label' => 'Go']],
            'HeroContainer' => ['HeroContainer', 'cta_url', ['cta_label' => 'Go']],
            'HeroContainer with an image' => ['HeroContainer', 'cta_url', ['cta_label' => 'Go', 'image' => '/a.png']],
        ];
    }

    #[DataProvider('linkComponents')]
    public function test_links_from_the_cms_cannot_run_code(string $name, string $prop, array $props): void
    {
        $this->fakeGarchi()->andReturn($this->page($name, [$prop => "java\nscript:evil()"] + $props));

        $this->get('/')->assertOk()->assertDontSee('evil()', false)->assertSee('href="#"', false);
    }
}
