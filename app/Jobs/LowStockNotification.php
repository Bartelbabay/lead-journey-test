<?php

namespace App\Jobs;

use App\Mail\LowStockMail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class LowStockNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Product $product
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Refresh product to get latest stock level
        $this->product->refresh();

        // Only send notification if still low stock
        if (!$this->product->isLowStock()) {
            return;
        }

        // Find admin user (first user as admin)
        $admin = User::first();

        if ($admin) {
            Mail::to($admin->email)->send(new LowStockMail($this->product));
        }
    }
}
