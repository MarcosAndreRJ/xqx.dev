<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Contagens calculadas via query builder e Schema::hasTable, para o painel
     * funcionar mesmo antes das tabelas de produtos existirem.
     */
    public function index(): View
    {
        $stats = [
            'products' => null,
            'published' => null,
            'downloads' => null,
        ];

        if (Schema::hasTable('products')) {
            $stats['products'] = DB::table('products')->count();
            $stats['published'] = DB::table('products')
                ->where('status', Product::STATUS_PUBLISHED)
                ->count();
        }

        if (Schema::hasTable('product_downloads')) {
            $stats['downloads'] = DB::table('product_downloads')->count();
        }

        return view('admin.dashboard', ['stats' => $stats]);
    }
}
