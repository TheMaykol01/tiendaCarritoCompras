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
            'movimientos' => InventoryLog::with('batch.product')->latest()->limit(10)->get(),
        ]);
    }

    /**
     * Apply a stock movement for the batch matching the scanned barcode.
     */
    public function adjust(RegisterStockMovement $movimiento, StockAdjustmentRequest $peticion): JsonResponse
    {
        $datos = $peticion->validated();
        $lote = Batch::where('barcode', $datos['barcode'])->firstOrFail();

        try {
            $movimiento($lote, MovementType::from($datos['type']), $datos['quantity'], $peticion->user());
        } catch (InsufficientStock $excepcion) {
            return response()->json(['message' => $excepcion->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Inventario actualizado correctamente.',
            'batch' => $lote->batch_number,
            'quantity' => $lote->quantity,
        ]);
    }

    /**
     * Apply a stock movement made straight from a product card.
     */
    public function adjustProduct(RegisterStockMovement $movimiento, ProductStockRequest $peticion, Product $producto): RedirectResponse
    {
        $lote = $producto->stockBatch();
        $datos = $peticion->validated();

        try {
            $movimiento($lote, MovementType::from($datos['type']), $datos['quantity'], $peticion->user());
        } catch (InsufficientStock $excepcion) {
            return back()->withErrors(['quantity' => $excepcion->getMessage()]);
        }

        return back()->with('status', "Inventario de {$producto->name} actualizado.");
    }
}
