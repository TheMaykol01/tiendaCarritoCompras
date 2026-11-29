<?php

namespace App\Http\Controllers;

use App\Actions\CancelOrder;
use App\Exceptions\OrderCannotBeCancelled;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Show the confirmation page of an order owned by the authenticated user.
     */
    public function show(Request $peticion, Order $pedido): View
    {
        abort_if($pedido->user_id !== $peticion->user()->id, 403);

        return view('pages.orders.show', [
            'pedido' => $pedido->load('items.product'),
        ]);
    }

    /**
     * Cancel an order owned by the authenticated user and restore its stock.
     */
    public function cancel(Request $peticion, Order $pedido, CancelOrder $cancelarPedido): RedirectResponse
    {
        abort_if($pedido->user_id !== $peticion->user()->id, 403);

        try {
            $cancelarPedido($pedido, $peticion->user());
        } catch (OrderCannotBeCancelled $excepcion) {
            return back()->with('order_error', $excepcion->getMessage());
        }

        return back()->with(
            'order_status',
            "Pedido #{$pedido->id} cancelado. El stock de sus productos volvió al inventario.",
        );
    }
}
