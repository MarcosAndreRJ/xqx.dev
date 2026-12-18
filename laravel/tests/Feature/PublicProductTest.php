<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\ProductScreenshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_product_shows_download_with_version_and_size(): void
    {
        $product = Product::factory()->published()->create(['slug' => 'clipmanager', 'name' => 'ClipManager']);
        $download = ProductDownload::factory()->create([
            'product_id' => $product->id,
            'platform' => 'windows',
            'version' => '1.0.0',
            'size' => 48_758_784, // 46,5 MB
        ]);

        $this->get('/produtos/clipmanager')
            ->assertOk()
            ->assertSee(route('download.file', [$product, $download]), false)
            ->assertSee('Baixar para Windows')
            ->assertSee('1.0.0')
            ->assertSee('46,5 MB')
            ->assertSee('SmartScreen')
            ->assertDontSee('Avise-me');
    }

    public function test_soon_product_shows_em_breve_and_whatsapp_alert(): void
    {
        Product::factory()->soon()->create(['slug' => 'filesync', 'name' => 'FileSync']);

        $this->get('/produtos/filesync')
            ->assertOk()
            ->assertSee('Em breve')
            ->assertSee('Avise-me')
            ->assertSee('https://wa.me/558179163315', false)
            ->assertDontSee('Baixar para Windows');
    }

    public function test_draft_product_returns_404(): void
    {
        Product::factory()->create(['slug' => 'segredo', 'name' => 'Segredo']); // status draft

        $this->get('/produtos/segredo')->assertNotFound();
        $this->get('/produtos/segredo.html')->assertNotFound();
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->get('/produtos/nao-existe')->assertNotFound();
    }

    public function test_legacy_html_url_works(): void
    {
        Product::factory()->published()->create(['slug' => 'clipmanager', 'name' => 'ClipManager']);

        $this->get('/produtos/clipmanager.html')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/produtos/clipmanager">', false);
    }

    public function test_screenshots_are_displayed(): void
    {
        Storage::fake('public');
        $product = Product::factory()->published()->create(['slug' => 'clipmanager', 'name' => 'ClipManager']);
        ProductScreenshot::create([
            'product_id' => $product->id,
            'path' => 'products/clipmanager/tela-1.png',
            'sort_order' => 0,
        ]);

        $this->get('/produtos/clipmanager')
            ->assertOk()
            ->assertSee('Telas do programa')
            ->assertSee(Storage::disk('public')->url('products/clipmanager/tela-1.png'), false);
    }

    public function test_product_without_screenshots_omits_gallery(): void
    {
        Product::factory()->published()->create(['slug' => 'clipmanager', 'name' => 'ClipManager']);

        $this->get('/produtos/clipmanager')->assertOk()->assertDontSee('Telas do programa');
    }

    public function test_user_text_is_escaped(): void
    {
        Product::factory()->published()->create([
            'slug' => 'clipmanager',
            'name' => 'ClipManager',
            'tagline' => null,
            'description' => "<script>alert(1)</script>\nlinha 2",
        ]);

        $this->get('/produtos/clipmanager')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('linha 2')
            ->assertSee('<br />', false);
    }

    public function test_listing_shows_published_and_soon_but_not_draft(): void
    {
        Product::factory()->published()->create(['slug' => 'clipmanager', 'name' => 'ClipManager', 'sort_order' => 1]);
        Product::factory()->soon()->create(['slug' => 'filesync', 'name' => 'FileSync', 'sort_order' => 2]);
        Product::factory()->create(['slug' => 'rascunho', 'name' => 'Rascunho', 'sort_order' => 0]);

        $this->get('/produtos')
            ->assertOk()
            ->assertSee('ClipManager')
            ->assertSee('FileSync')
            ->assertDontSee('Rascunho');
    }
}
