<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductPageController extends Controller
{
    /** Status que aparecem no site público (draft fica de fora e vira 404). */
    private const VISIBLE = [Product::STATUS_PUBLISHED, Product::STATUS_SOON];

    /** @var array<string, array{0: string, 1: string}> plataforma => [rótulo, texto do botão] */
    private const PLATFORMS = [
        'windows' => ['Windows 64 bits', 'Baixar para Windows'],
        'android' => ['Android (APK)', 'Baixar para Android'],
        'linux' => ['Linux', 'Baixar para Linux'],
        'macos' => ['macOS', 'Baixar para macOS'],
    ];

    private const WA_NUMBER = '558179163315';

    public function index(): View
    {
        $products = Product::query()
            ->whereIn('status', self::VISIBLE)
            ->with('downloads')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('public.products', ['products' => $products]);
    }

    public function show(string $slug): View
    {
        $slug = Str::replaceEnd('.html', '', $slug);

        $product = Product::query()
            ->where('slug', $slug)
            ->whereIn('status', self::VISIBLE)
            ->with(['screenshots', 'downloads'])
            ->firstOrFail();

        $others = Product::query()
            ->published()
            ->where('id', '!=', $product->id)
            ->with('downloads')
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        $description = $product->tagline ?: Str::limit(trim(html_entity_decode(strip_tags((string) $product->description), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 155);
        if ($description === '') {
            $description = $product->name.': software da XQX Tech Solutions.';
        }

        $isSoon = $product->status === Product::STATUS_SOON;
        $title = $product->name.($isSoon ? ' - Em breve' : ' - Download').' | XQX Tech Solutions';

        $jsonLd = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => $product->name,
            'description' => $description,
            'url' => route('products.show', $product->slug),
            'operatingSystem' => $product->downloads
                ->map(fn ($d) => self::platform($d->platform)[0])
                ->unique()
                ->implode(', ') ?: null,
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'XQX Tech Solutions',
                'url' => url('/'),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);

        return view('public.product', [
            'product' => $product,
            'others' => $others,
            'description' => $description,
            'title' => $title,
            'jsonLd' => $jsonLd,
        ]);
    }

    /**
     * Cor vinda do banco: só aceita código hexadecimal (evita injeção no atributo style).
     */
    public static function safeColor(?string $color): string
    {
        return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', (string) $color) ? (string) $color : '#1747d6';
    }

    /**
     * @return array{0: string, 1: string} [rótulo da plataforma, texto do botão]
     */
    public static function platform(string $platform): array
    {
        return self::PLATFORMS[$platform] ?? [ucfirst($platform), 'Baixar'];
    }

    public static function whatsappUrl(string $message): string
    {
        return 'https://wa.me/'.self::WA_NUMBER.'?text='.rawurlencode($message);
    }

    /**
     * Ícones fixos do site (conteúdo constante, nunca vem do banco).
     */
    public static function icon(string $name): string
    {
        return match ($name) {
            'wa' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A11 11 0 0 0 3.2 17.3L2 22l4.8-1.2A11 11 0 0 0 21 12a10.9 10.9 0 0 0-.5-8.5zM12 20.2a9 9 0 0 1-4.6-1.3l-.3-.2-2.8.7.8-2.7-.2-.3A9 9 0 1 1 12 20.2zm5-6.7c-.3-.1-1.6-.8-1.9-.9-.3-.1-.5-.1-.7.1l-.9 1.1c-.2.2-.3.2-.6.1a7.4 7.4 0 0 1-3.7-3.2c-.3-.5.3-.5.8-1.5.1-.2 0-.4 0-.5l-.9-2.1c-.2-.5-.4-.5-.6-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.2 6.2 0 0 0 1.3 3.3 14 14 0 0 0 5.4 4.8c2 .8 2.8.9 3.8.7a3.2 3.2 0 0 0 2.1-1.5 2.6 2.6 0 0 0 .2-1.5c-.1-.1-.3-.2-.6-.3z"/></svg>',
            'dl' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>',
            default => '',
        };
    }
}
