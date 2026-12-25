<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\AdjustVariantStockAction;
use Florex\Catalog\Http\Requests\Admin\AdjustStockRequest;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\StockLevels;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Stock of every variant, and one variant's stock with its history.
 */
final class StockController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog.stock.index');
    }

    public function show(ProductVariant $variant, StockLevels $levels): View
    {
        return view('admin.catalog.stock.show', [
            'variant' => $variant->load('product'),
            'level' => $levels->of($variant),
        ]);
    }

    /**
     * POST /admin/catalog/stock/{variant}
     */
    public function adjust(AdjustStockRequest $request, ProductVariant $variant, AdjustVariantStockAction $adjust): RedirectResponse
    {
        $saved = $adjust->handle(
            $variant->id,
            $request->adjustment(),
            $request->quantity(),
            $request->reason(),
            $request->remarks(),
        );

        return redirect()->route('admin.catalog.stock.show', $variant)
            ->with('status', "Stock saved. {$saved->sku} now has {$saved->stock} in stock.");
    }
}
