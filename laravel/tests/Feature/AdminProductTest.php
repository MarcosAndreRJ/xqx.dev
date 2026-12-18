<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\ProductScreenshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['must_change_password' => false]);
    }

    private function validProduct(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Meu App',
            'slug' => '',
            'tagline' => 'Uma linha de apoio',
            'description' => 'Descrição longa do produto.',
            'color' => '#10b981',
            'status' => Product::STATUS_DRAFT,
        ], $overrides);
    }

    public function test_guest_is_redirected_from_product_pages(): void
    {
        $product = Product::factory()->create();

        $this->get(route('admin.products.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.products.create'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.products.edit', $product->id))->assertRedirect(route('admin.login'));
        $this->post(route('admin.products.store'), $this->validProduct())->assertRedirect(route('admin.login'));
        $this->delete(route('admin.products.destroy', $product->id))->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('products', 1);
    }

    public function test_guest_cannot_upload_screenshots(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['slug' => 'app']);

        $this->post(route('admin.products.screenshots.store', $product->id), [
            'screenshots' => [UploadedFile::fake()->image('print.jpg', 800, 600)],
        ])->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('product_screenshots', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_index_lists_products_with_counts(): void
    {
        $product = Product::factory()->create(['name' => 'Gerenciador Alfa']);
        ProductScreenshot::factory()->count(2)->create(['product_id' => $product->id]);
        ProductDownload::factory()->create(['product_id' => $product->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Gerenciador Alfa')
            ->assertSee('Rascunho');
    }

    public function test_create_and_edit_pages_load(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('admin.products.create'))->assertOk()->assertSee('name="slug"', false);
        $this->actingAs($admin)->get(route('admin.products.edit', $product->id))->assertOk()->assertSee($product->name);
    }

    public function test_store_creates_product_with_slug_generated_from_name(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validProduct(['name' => 'Meu App Incrível']))
            ->assertSessionHasNoErrors();

        $product = Product::query()->where('slug', 'meu-app-incrivel')->firstOrFail();

        $this->assertSame('Meu App Incrível', $product->name);
        $this->assertSame('#10b981', $product->color);
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        Product::factory()->create(['slug' => 'foo']);

        $this->actingAs($this->admin())
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->validProduct(['name' => 'Foo']))
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_update_keeps_own_slug_and_changes_fields(): void
    {
        $product = Product::factory()->create(['slug' => 'alpha', 'name' => 'Alpha', 'status' => Product::STATUS_DRAFT]);

        $this->actingAs($this->admin())
            ->put(route('admin.products.update', $product->id), $this->validProduct([
                'name' => 'Alpha Renomeado',
                'slug' => 'alpha',
                'status' => Product::STATUS_PUBLISHED,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.products.edit', $product->id));

        $product->refresh();
        $this->assertSame('Alpha Renomeado', $product->name);
        $this->assertSame('alpha', $product->slug);
        $this->assertSame(Product::STATUS_PUBLISHED, $product->status);
    }

    public function test_update_rejects_slug_used_by_another_product(): void
    {
        Product::factory()->create(['slug' => 'ocupado']);
        $product = Product::factory()->create(['slug' => 'livre']);

        $this->actingAs($this->admin())
            ->from(route('admin.products.edit', $product->id))
            ->put(route('admin.products.update', $product->id), $this->validProduct(['slug' => 'ocupado']))
            ->assertSessionHasErrors('slug');

        $this->assertSame('livre', $product->fresh()->slug);
    }

    public function test_invalid_status_and_color_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->validProduct(['status' => 'arquivado', 'color' => 'azul']))
            ->assertSessionHasErrors(['status', 'color']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_can_move_up_and_down(): void
    {
        $a = Product::factory()->create(['slug' => 'a', 'sort_order' => 0]);
        $b = Product::factory()->create(['slug' => 'b', 'sort_order' => 1]);
        $c = Product::factory()->create(['slug' => 'c', 'sort_order' => 2]);

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.move', $b->id), ['direction' => 'up']);
        $this->assertSame(['b', 'a', 'c'], $this->slugsInOrder());

        $this->actingAs($admin)->post(route('admin.products.move', $b->id), ['direction' => 'down']);
        $this->assertSame(['a', 'b', 'c'], $this->slugsInOrder());

        // Primeiro não sobe e último não desce: nada muda.
        $this->actingAs($admin)->post(route('admin.products.move', $a->id), ['direction' => 'up']);
        $this->actingAs($admin)->post(route('admin.products.move', $c->id), ['direction' => 'down']);
        $this->assertSame(['a', 'b', 'c'], $this->slugsInOrder());
    }

    private function slugsInOrder(): array
    {
        return Product::query()->orderBy('sort_order')->orderBy('id')->pluck('slug')->all();
    }

    public function test_destroy_removes_product_and_its_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = $this->admin();
        $product = Product::factory()->create(['slug' => 'apagavel']);

        $this->actingAs($admin)->post(route('admin.products.screenshots.store', $product->id), [
            'screenshots' => [UploadedFile::fake()->image('print.jpg', 800, 600)],
        ])->assertSessionHasNoErrors();

        $screenshotPath = ProductScreenshot::query()->where('product_id', $product->id)->value('path');
        Storage::disk('public')->assertExists($screenshotPath);

        $downloadPath = 'downloads/apagavel/Setup-1.0.0-win-x64.exe';
        Storage::disk('local')->put($downloadPath, 'binario');
        ProductDownload::factory()->create([
            'product_id' => $product->id,
            'path' => $downloadPath,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseCount('product_screenshots', 0);
        $this->assertDatabaseCount('product_downloads', 0);
        Storage::disk('public')->assertMissing($screenshotPath);
        Storage::disk('public')->assertMissing('products/apagavel/screenshots');
        Storage::disk('local')->assertMissing($downloadPath);
    }

    public function test_screenshot_upload_is_resized_to_max_width_and_stored_on_public_disk(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['slug' => 'meu-app']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.screenshots.store', $product->id), [
                'screenshots' => [UploadedFile::fake()->image('print.jpg', 3000, 1500)],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.products.edit', $product->id));

        $shot = ProductScreenshot::query()->where('product_id', $product->id)->sole();

        $this->assertStringStartsWith('products/meu-app/screenshots/', $shot->path);
        $this->assertStringEndsWith('.jpg', $shot->path);
        Storage::disk('public')->assertExists($shot->path);

        if (extension_loaded('gd')) {
            [$width] = getimagesizefromstring(Storage::disk('public')->get($shot->path));
            $this->assertSame(1600, $width);
        }
    }

    public function test_png_upload_keeps_png_extension(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['slug' => 'png-app']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.screenshots.store', $product->id), [
                'screenshots' => [UploadedFile::fake()->image('print.png', 400, 300)],
            ])
            ->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.png', ProductScreenshot::query()->where('product_id', $product->id)->sole()->path);
    }

    public function test_non_image_file_is_rejected(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['slug' => 'app']);

        $this->actingAs($this->admin())
            ->from(route('admin.products.edit', $product->id))
            ->post(route('admin.products.screenshots.store', $product->id), [
                'screenshots' => [UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf')],
            ])
            ->assertSessionHasErrors('screenshots.0');

        $this->assertDatabaseCount('product_screenshots', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_image_over_5mb_is_rejected(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['slug' => 'app']);

        $this->actingAs($this->admin())
            ->from(route('admin.products.edit', $product->id))
            ->post(route('admin.products.screenshots.store', $product->id), [
                'screenshots' => [UploadedFile::fake()->image('grande.jpg', 800, 600)->size(5121)],
            ])
            ->assertSessionHasErrors('screenshots.0');

        $this->assertDatabaseCount('product_screenshots', 0);
    }

    public function test_screenshot_caption_move_and_delete(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $product = Product::factory()->create(['slug' => 'app']);

        $first = ProductScreenshot::factory()->create(['product_id' => $product->id, 'path' => 'products/app/screenshots/1.jpg', 'sort_order' => 0]);
        $second = ProductScreenshot::factory()->create(['product_id' => $product->id, 'path' => 'products/app/screenshots/2.jpg', 'sort_order' => 1]);
        Storage::disk('public')->put($first->path, 'x');
        Storage::disk('public')->put($second->path, 'y');

        $this->actingAs($admin)
            ->put(route('admin.products.screenshots.update', [$product->id, $first->id]), ['caption' => 'Tela inicial'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Tela inicial', $first->fresh()->caption);

        $this->actingAs($admin)
            ->post(route('admin.products.screenshots.move', [$product->id, $second->id]), ['direction' => 'up']);
        $this->assertSame($second->id, ProductScreenshot::query()->where('product_id', $product->id)->orderBy('sort_order')->value('id'));

        $this->actingAs($admin)
            ->delete(route('admin.products.screenshots.destroy', [$product->id, $first->id]))
            ->assertRedirect(route('admin.products.edit', $product->id));

        $this->assertDatabaseMissing('product_screenshots', ['id' => $first->id]);
        Storage::disk('public')->assertMissing($first->path);
        Storage::disk('public')->assertExists($second->path);
    }

    public function test_screenshot_of_another_product_is_not_found(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $owner = Product::factory()->create();
        $other = Product::factory()->create();
        $shot = ProductScreenshot::factory()->create(['product_id' => $owner->id]);

        $this->actingAs($admin)
            ->delete(route('admin.products.screenshots.destroy', [$other->id, $shot->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('product_screenshots', ['id' => $shot->id]);
    }

    public function test_dashboard_counts_only_published_products(): void
    {
        Product::factory()->published()->count(2)->create();
        Product::factory()->soon()->create();
        Product::factory()->create(['status' => Product::STATUS_DRAFT]);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertViewHas('stats', fn (array $stats) => $stats['products'] === 4 && $stats['published'] === 2);
    }
}
