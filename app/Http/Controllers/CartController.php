<?php

namespace App\Http\Controllers;

use App\Jobs\LowStockNotification;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(): Response
    {
        $cartItems = Cart::with('product')
            ->where('user_id', Auth::id())
            ->get();

        $total = $cartItems->sum(function ($item) {
            return $item->quantity * $item->product->price;
        });

        return Inertia::render('cart/index', [
            'cartItems' => $cartItems,
            'total' => $total,
        ]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($request->product_id);

        if ($product->stock_quantity < $request->quantity) {
            return back()->withErrors([
                'quantity' => 'Insufficient stock available.',
            ]);
        }

        $cart = Cart::firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $request->product_id,
        ]);

        if ($cart->exists) {
            $cart->quantity += $request->quantity;
        } else {
            $cart->quantity = $request->quantity;
        }

        $cart->save();

        // Check for low stock and dispatch job
        $product->refresh();
        if ($product->isLowStock()) {
            LowStockNotification::dispatch($product);
        }

        return redirect()->route('cart.index')->with('success', 'Product added to cart.');
    }

    public function update(Request $request, Cart $cart): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        if ($cart->user_id !== Auth::id()) {
            abort(403);
        }

        if ($cart->product->stock_quantity < $request->quantity) {
            return back()->withErrors([
                'quantity' => 'Insufficient stock available.',
            ]);
        }

        $cart->update(['quantity' => $request->quantity]);

        // Check for low stock
        $cart->product->refresh();
        if ($cart->product->isLowStock()) {
            LowStockNotification::dispatch($cart->product);
        }

        return redirect()->route('cart.index')->with('success', 'Cart updated.');
    }

    public function destroy(Cart $cart): \Illuminate\Http\RedirectResponse
    {
        if ($cart->user_id !== Auth::id()) {
            abort(403);
        }

        $cart->delete();

        return redirect()->route('cart.index')->with('success', 'Item removed from cart.');
    }

    public function checkout(): \Illuminate\Http\RedirectResponse
    {
        $cartItems = Cart::with('product')
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => 'Your cart is empty.']);
        }

        // Validate stock availability
        foreach ($cartItems as $cartItem) {
            if ($cartItem->product->stock_quantity < $cartItem->quantity) {
                return back()->withErrors([
                    'cart' => "Insufficient stock for {$cartItem->product->name}.",
                ]);
            }
        }

        DB::transaction(function () use ($cartItems) {
            $totalAmount = $cartItems->sum(function ($item) {
                return $item->quantity * $item->product->price;
            });

            $order = Order::create([
                'user_id' => Auth::id(),
                'total_amount' => $totalAmount,
            ]);

            foreach ($cartItems as $cartItem) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'price' => $cartItem->product->price,
                ]);

                // Update product stock
                $cartItem->product->decrement('stock_quantity', $cartItem->quantity);

                // Check for low stock
                $cartItem->product->refresh();
                if ($cartItem->product->isLowStock()) {
                    LowStockNotification::dispatch($cartItem->product);
                }
            }

            // Clear cart
            Cart::where('user_id', Auth::id())->delete();
        });

        return redirect()->route('cart.index')->with('success', 'Order placed successfully!');
    }
}
