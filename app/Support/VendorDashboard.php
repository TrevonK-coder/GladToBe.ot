<?php

namespace App\Support;

use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class VendorDashboard
{
    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\VendorProduct>
     */
    public static function products(User $user): Collection
    {
        return VendorProduct::query()
            ->where('user_id', $user->id)
            ->withCount('orders')
            ->withSum('orders as units_sold', 'quantity')
            ->withSum('orders as revenue_total', 'total_amount')
            ->orderByDesc('revenue_total')
            ->orderByDesc('orders_count')
            ->get();
    }

    public static function orders(User $user): Collection
    {
        return VendorOrder::query()
            ->where('user_id', $user->id)
            ->with('product')
            ->latest('placed_at')
            ->latest('id')
            ->get();
    }

    /**
     * @return array<string, int|float>
     */
    public static function stats(User $user): array
    {
        $productCount = VendorProduct::query()->where('user_id', $user->id)->count();

        $ordersQuery = VendorOrder::query()->where('user_id', $user->id);
        $unitsSold = (int) $ordersQuery->clone()->sum('quantity');
        $grossSales = (int) $ordersQuery->clone()->sum('total_amount');
        $ordersCount = (int) $ordersQuery->clone()->count();

        $monthStart = Carbon::now()->startOfMonth();
        $monthlyRevenue = (int) $ordersQuery->clone()->where('placed_at', '>=', $monthStart)->sum('total_amount');

        $avgOrderValue = $ordersCount > 0 ? round($grossSales / $ordersCount, 2) : 0.0;

        return [
            'products' => $productCount,
            'units_sold' => $unitsSold,
            'gross_sales' => $grossSales,
            'orders' => $ordersCount,
            'monthly_revenue' => $monthlyRevenue,
            'avg_order_value' => $avgOrderValue,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function salesRows(User $user): array
    {
        return VendorProduct::query()
            ->where('user_id', $user->id)
            ->withCount('orders')
            ->withSum('orders as units', 'quantity')
            ->withSum('orders as revenue', 'total_amount')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn (VendorProduct $product) => [
                'product_name' => $product->name,
                'category' => $product->category,
                'orders' => (int) ($product->orders_count ?? 0),
                'units' => (int) ($product->units ?? 0),
                'revenue' => (int) ($product->revenue ?? 0),
            ])
            ->all();
    }

    /**
     * @return array<int, array{label: string, revenue: int}>
     */
    public static function revenueSeries(User $user, int $days = 7): array
    {
        $days = max(3, min($days, 30));

        $start = Carbon::today()->subDays($days - 1);
        $sales = VendorOrder::query()
            ->where('user_id', $user->id)
            ->whereDate('placed_at', '>=', $start)
            ->get();

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $amount = (int) $sales
                ->filter(fn (VendorOrder $order) => $order->placed_at && $order->placed_at->isSameDay($day))
                ->sum('total_amount');

            $series[] = [
                'label' => $day->format('D'),
                'revenue' => $amount,
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function topProducts(User $user, int $limit = 5): array
    {
        return self::products($user)
            ->take($limit)
            ->map(fn (VendorProduct $product) => [
                'name' => $product->name,
                'category' => $product->category,
                'price' => (int) $product->price,
                'stock' => (int) $product->stock,
                'image' => $product->image_path,
                'orders_count' => (int) ($product->orders_count ?? 0),
                'units_sold' => (int) ($product->units_sold ?? 0),
                'revenue_total' => (int) ($product->revenue_total ?? 0),
            ])
            ->all();
    }
}
