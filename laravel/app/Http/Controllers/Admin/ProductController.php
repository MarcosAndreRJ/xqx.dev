<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->withCount(['screenshots', 'downloads'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.products.index', ['products' => $products]);
    }

    public function create(): View
    {
        return view('admin.products.create');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = ((int) Product::query()->max('sort_order')) + 1;

        $product = Product::create($data);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('status', 'Produto criado. Agora você pode enviar os prints.');
    }

    public function edit(Product $product): View
    {
        $product->load('screenshots');

        return view('admin.products.edit', ['product' => $product]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('status', 'Produto atualizado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $slug = $product->slug;
        $screenshotPaths = $product->screenshots()->pluck('path')->all();
        $downloadPaths = $product->downloads()->pluck('path')->all();

        // Registros saem primeiro (FK cascade); depois os arquivos de cada disco.
        $product->delete();

        Storage::disk('public')->delete($screenshotPaths);
        Storage::disk('public')->deleteDirectory('products/'.$slug.'/screenshots');
        Storage::disk('local')->delete($downloadPaths);

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Produto excluído, junto com seus prints e instaladores.');
    }

    /**
     * Sobe ou desce o produto na lista (direction = up | down).
     */
    public function move(Request $request, Product $product): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ])['direction'];

        $ids = Product::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->values()->all();
        $index = array_search($product->id, $ids, true);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($ids[$target])) {
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

            // Renumera tudo para evitar empates de sort_order.
            foreach ($ids as $position => $id) {
                Product::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        }

        return redirect()
            ->route('admin.products.index')
            ->with('status', 'Ordem atualizada.');
    }
}
