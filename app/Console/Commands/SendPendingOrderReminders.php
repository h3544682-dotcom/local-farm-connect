<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\SMSService;
use Carbon\Carbon;

class SendPendingOrderReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send SMS reminders to farmers for paid orders not accepted after 1 hour';

    /**
     * Execute the console command.
     */
    public function handle(SMSService $smsService)
    {
        $this->info('Starting pending order reminders job...');

        // Find orders that are 'paid', created over 1 hour ago, and haven't been reminded yet
        // We'll use a json column or an assumption that we haven't reminded if it's still 'paid' 
        // after 1 hour. To prevent spamming, we should ideally have a reminded_at flag on orders.
        // For now, to meet constraints without altering orders table, we will fetch orders
        // exactly between 1 and 2 hours ago.
        
        $orders = Order::where('status', 'paid')
            ->where('created_at', '<=', Carbon::now()->subHour())
            ->where('created_at', '>', Carbon::now()->subHours(2)) // Only remind once
            ->get();

        foreach ($orders as $order) {
            $farmer = $order->farmer;
            if ($farmer) {
                $message = "Reminder: You have a new order #{$order->order_number}. Please accept via USSD *384# or login to your dashboard.";
                $smsService->send($farmer->phone, $message);
                $this->info("Reminder sent to {$farmer->phone} for order {$order->order_number}");
            }
        }

        $this->info('Completed sending reminders.');
    }
}
