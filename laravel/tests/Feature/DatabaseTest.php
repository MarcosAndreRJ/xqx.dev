<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\ProductScreenshot;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_has_ordered_screenshots_and_downloads(): void
    {
        $product = Product::factory()->create();

        ProductScreenshot::factory()->for($product)->create(['sort_order' => 2]);
        ProductScreenshot::factory()->for($product)->create(['sort_order' => 0]);
        ProductScreenshot::factory()->for($product)->create(['sort_order' => 1]);
        ProductDownload::factory()->for($product)->create();

        $product->load(['screenshots', 'downloads']);

        $this->assertInstanceOf(ProductScreenshot::class, $product->screenshots->first());
        $this->assertSame([0, 1, 2], $product->screenshots->pluck('sort_order')->all());
        $this->assertCount(1, $product->downloads);
        $this->assertSame($product->id, $product->downloads->first()->product_id);
        $this->assertSame($product->id, $product->screenshots->first()->product->id);
    }

    public function test_deleting_product_cascades_to_screenshots_and_downloads(): void
    {
        $product = Product::factory()->create();
        ProductScreenshot::factory()->for($product)->create();
        ProductDownload::factory()->for($product)->create();

        $product->delete();

        $this->assertDatabaseCount('product_screenshots', 0);
        $this->assertDatabaseCount('product_downloads', 0);
    }

    public function test_published_scope_returns_only_published_products(): void
    {
        Product::factory()->published()->create(['slug' => 'pub-a']);
        Product::factory()->published()->create(['slug' => 'pub-b']);
        Product::factory()->soon()->create(['slug' => 'soon-a']);
        Product::factory()->create(['slug' => 'draft-a', 'status' => Product::STATUS_DRAFT]);

        $slugs = Product::published()->orderBy('slug')->pluck('slug')->all();

        $this->assertSame(['pub-a', 'pub-b'], $slugs);
    }

    public function test_product_uses_slug_as_route_key(): void
    {
        $product = Product::factory()->create(['slug' => 'clipmanager']);

        $this->assertSame('slug', $product->getRouteKeyName());
        $this->assertSame($product->id, Product::where('slug', 'clipmanager')->first()->getKey());
    }

    public function test_download_size_human_uses_pt_br_format(): void
    {
        $download = ProductDownload::factory()->make(['size' => 61_234_567]);

        $this->assertSame('58,4 MB', $download->size_human);

        $small = ProductDownload::factory()->make(['size' => 512 * 1024]);
        $this->assertSame('512,0 KB', $small->size_human);
    }

    public function test_admin_seeder_creates_admin_with_valid_hashed_password(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@xqx.com.br')->firstOrFail();

        $this->assertSame('Administrador', $admin->name);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('mudar', $admin->password));
        $this->assertTrue(Hash::isHashed($admin->password));
        $this->assertNotSame('mudar', $admin->password);
    }

    public function test_admin_seeder_is_idempotent(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@xqx.com.br')->count());
    }

}
