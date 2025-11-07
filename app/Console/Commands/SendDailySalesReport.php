<?php

namespace App\Console\Commands;

use App\Mail\DailySalesReportMail;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDailySalesReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sales:report-daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily sales report to admin';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now()->startOfDay();
        $endOfDay = now()->endOfDay();

        $orderItems = OrderItem::with(['product', 'order'])
            ->whereHas('order', function ($query) use ($today, $endOfDay) {
                $query->whereBetween('created_at', [$today, $endOfDay]);
            })
            ->get();

        $salesData = [
            'total_orders' => $orderItems->groupBy('order_id')->count(),
            'total_revenue' => $orderItems->sum(function ($item) {
                return $item->quantity * $item->price;
            }),
            'products_sold' => $orderItems->groupBy('product_id')->map(function ($items, $productId) {
                $product = $items->first()->product;
                return [
                    'name' => $product->name,
                    'quantity' => $items->sum('quantity'),
                    'revenue' => $items->sum(function ($item) {
                        return $item->quantity * $item->price;
                    }),
                ];
            })->values()->toArray(),
        ];

        // Find admin user (first user as admin)
        $admin = User::first();

        if ($admin) {
            Mail::to($admin->email)->send(new DailySalesReportMail($salesData));
            $this->info('Daily sales report sent to ' . $admin->email);
        } else {
            $this->error('No admin user found.');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
