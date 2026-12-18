<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DownloadTest extends TestCase
{
    use RefreshDatabase;

    private const UPLOAD_ID = 'aaaaaaaa-1111-2222-3333-444444444444';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::factory()->create(['must_change_password' => false]);
    }

    private function chunkUrl(Product $product): string
    {
        return route('admin.products.downloads.chunk', ['product' => $product->id]);
    }

    private function finishUrl(Product $product): string
    {
        return route('admin.products.downloads.finish', ['product' => $product->id]);
    }

    private function sendChunk(Product $product, int $index, int $total, string $content, string $filename = 'XQX Setup 1.2.exe', string $uploadId = self::UPLOAD_ID)
    {
        return $this->actingAs($this->admin)->post($this->chunkUrl($product), [
            'upload_id' => $uploadId,
            'index' => $index,
            'total' => $total,
            'filename' => $filename,
            'chunk' => UploadedFile::fake()->createWithContent('part.bin', $content),
        ], ['Accept' => 'application/json']);
    }

    private function finish(Product $product, array $overrides = [])
    {
        return $this->actingAs($this->admin)->post($this->finishUrl($product), array_merge([
            'upload_id' => self::UPLOAD_ID,
            'platform' => 'windows',
            'version' => '1.2.0',
            'filename' => 'XQX Setup 1.2.exe',
        ], $overrides), ['Accept' => 'application/json']);
    }

    public function test_chunks_are_assembled_into_a_private_download(): void
    {
        $product = Product::factory()->published()->create(['slug' => 'xqx-demo']);

        $this->sendChunk($product, 0, 2, 'AAAA')->assertOk();
        $this->sendChunk($product, 1, 2, 'BBBB')->assertOk();

        $this->finish($product)->assertCreated();

        $download = $product->downloads()->sole();

        $this->assertSame('XQX-Setup-1.2.exe', $download->original_name);
        $this->assertSame('windows', $download->platform);
        $this->assertSame('1.2.0', $download->version);
        $this->assertSame(8, $download->size);
        $this->assertSame(0, $download->downloads_count);
        $this->assertStringStartsWith('downloads/xqx-demo/', $download->path);

        Storage::disk('local')->assertExists($download->path);
        $this->assertSame('AAAABBBB', Storage::disk('local')->get($download->path));

        // Partes temporarias removidas ao final.
        Storage::disk('local')->assertMissing('tmp-uploads/'.self::UPLOAD_ID);
    }

    public function test_disallowed_extension_is_rejected_on_chunk_and_finish(): void
    {
        $product = Product::factory()->published()->create();

        $this->sendChunk($product, 0, 1, 'x', 'malware.sh')->assertStatus(422);

        $this->finish($product, ['filename' => 'malware.sh'])->assertStatus(422);

        $this->assertSame(0, $product->downloads()->count());
    }

    public function test_upload_id_with_path_traversal_is_rejected(): void
    {
        $product = Product::factory()->published()->create();

        $this->sendChunk($product, 0, 1, 'x', 'Setup.exe', '../../evil')->assertStatus(422);
        $this->sendChunk($product, 0, 1, 'x', 'Setup.exe', '..\\..\\evil')->assertStatus(422);

        $this->finish($product, ['upload_id' => '../../../etc/passwd'])->assertStatus(422);

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_filename_path_is_stripped_to_basename(): void
    {
        $product = Product::factory()->published()->create(['slug' => 'xqx-demo']);

        $this->sendChunk($product, 0, 1, 'AAAA', '../../../boot.exe')->assertOk();

        $this->finish($product, ['filename' => '../../../boot.exe'])->assertCreated();

        $download = $product->downloads()->sole();

        $this->assertSame('boot.exe', $download->original_name);
        $this->assertStringStartsWith('downloads/xqx-demo/', $download->path);
        Storage::disk('local')->assertExists($download->path);
    }

    public function test_finish_fails_when_a_part_is_missing(): void
    {
        $product = Product::factory()->published()->create();

        $this->sendChunk($product, 0, 3, 'AAAA')->assertOk();
        $this->sendChunk($product, 2, 3, 'CCCC')->assertOk();

        $this->finish($product)->assertStatus(422);

        $this->assertSame(0, $product->downloads()->count());
    }

    public function test_chunk_index_outside_total_is_rejected(): void
    {
        $product = Product::factory()->published()->create();

        $this->sendChunk($product, 3, 2, 'AAAA')->assertStatus(422);
    }

    public function test_update_changes_platform_and_version(): void
    {
        $product = Product::factory()->published()->create();
        $download = ProductDownload::factory()->for($product)->create(['platform' => 'windows', 'version' => '1.0.0']);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.downloads.update', ['product' => $product->id, 'download' => $download->id]), [
                'platform' => 'linux',
                'version' => '2.0.0',
            ])
            ->assertRedirect();

        $download->refresh();

        $this->assertSame('linux', $download->platform);
        $this->assertSame('2.0.0', $download->version);
    }

    public function test_destroy_deletes_file_and_record(): void
    {
        $product = Product::factory()->published()->create();
        $download = ProductDownload::factory()->for($product)->create(['path' => 'downloads/x/Setup.exe']);
        Storage::disk('local')->put($download->path, 'conteudo');

        $this->actingAs($this->admin)
            ->delete(route('admin.products.downloads.destroy', ['product' => $product->id, 'download' => $download->id]))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($download->path);
        $this->assertDatabaseMissing('product_downloads', ['id' => $download->id]);
    }

    public function test_download_of_another_product_cannot_be_changed(): void
    {
        $product = Product::factory()->published()->create();
        $other = Product::factory()->published()->create();
        $download = ProductDownload::factory()->for($other)->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.products.downloads.destroy', ['product' => $product->id, 'download' => $download->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('product_downloads', ['id' => $download->id]);
    }

    public function test_public_download_streams_file_and_counts(): void
    {
        $product = Product::factory()->published()->create(['slug' => 'xqx-demo']);
        $download = ProductDownload::factory()->for($product)->create([
            'original_name' => 'XQX-Setup-1.2.exe',
            'path' => 'downloads/xqx-demo/XQX-Setup-1.2.exe',
        ]);
        Storage::disk('local')->put($download->path, 'conteudo');

        $this->get(route('download.file', ['slug' => $product->slug, 'download' => $download->id]))
            ->assertOk()
            ->assertDownload('XQX-Setup-1.2.exe');

        $this->assertSame(1, $download->refresh()->downloads_count);
    }

    public function test_draft_product_returns_404_and_is_not_counted(): void
    {
        $product = Product::factory()->create(['slug' => 'rascunho']); // status draft
        $download = ProductDownload::factory()->for($product)->create([
            'path' => 'downloads/rascunho/Setup.exe',
        ]);
        Storage::disk('local')->put($download->path, 'conteudo');

        $this->get(route('download.file', ['slug' => $product->slug, 'download' => $download->id]))
            ->assertNotFound();

        $this->assertSame(0, $download->refresh()->downloads_count);
    }

    public function test_download_belonging_to_another_product_returns_404(): void
    {
        $product = Product::factory()->published()->create(['slug' => 'um']);
        $other = Product::factory()->published()->create(['slug' => 'dois']);
        $download = ProductDownload::factory()->for($other)->create([
            'path' => 'downloads/dois/Setup.exe',
        ]);
        Storage::disk('local')->put($download->path, 'conteudo');

        $this->get(route('download.file', ['slug' => $product->slug, 'download' => $download->id]))
            ->assertNotFound();

        $this->assertSame(0, $download->refresh()->downloads_count);
    }

    public function test_guest_cannot_upload_chunks(): void
    {
        $product = Product::factory()->published()->create();

        $this->post($this->chunkUrl($product), [
            'upload_id' => self::UPLOAD_ID,
            'index' => 0,
            'total' => 1,
            'filename' => 'Setup.exe',
            'chunk' => UploadedFile::fake()->createWithContent('part.bin', 'AAAA'),
        ], ['Accept' => 'application/json'])->assertStatus(401);
    }
}
