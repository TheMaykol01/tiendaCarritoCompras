<?php

namespace App\Http\Controllers;

use App\Actions\RegisterStockMovement;
use App\Enums\MovementType;
use App\Exceptions\InsufficientStock;
use App\Http\Requests\ProductStockRequest;
use App\Http\Requests\StockAdjustmentRequest;
use App\Models\Batch;
use App\Models\InventoryLog;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class InventoryController extends Controller
{
    /**
     * Show the barcode scanner and the latest movements.
     */
    public function index(): View
    {
        return view('pages.inventory.index', [
            'logs' => InventoryLog::with('batch.product')->latest()->limit(10)->get(),
        ]);
    }

    /**
     * Apply a stock movement for the batch matching the scanned barcode.
     */
    public function adjust(RegisterStockMovement $movement, StockAdjustmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $batch = Batch::where('barcode', $data['barcode'])->firstOrFail();

        try {
            $movement($batch, MovementType::from($data['type']), $data['quantity'], $request->user());
        } catch (InsufficientStock $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Inventario actualizado correctamente.',
            'batch' => $batch->batch_number,
            'quantity' => $batch->quantity,
        ]);
    }

    /**
     * Apply a stock movement made straight from a product card.
     */
    public function adjustProduct(RegisterStockMovement $movement, ProductStockRequest $request, Product $product): RedirectResponse
    {
        $batch = $product->stockBatch();
        $data = $request->validated();

        try {
            $movement($batch, MovementType::from($data['type']), $data['quantity'], $request->user());
        } catch (InsufficientStock $exception) {
            return back()->withErrors(['quantity' => $exception->getMessage()]);
        }

        return back()->with('status', "Inventario de {$product->name} actualizado.");
    }
}
