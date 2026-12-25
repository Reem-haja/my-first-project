<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // 1. ملخص الطلبات والقيم المالية
    public function ordersSummary(): JsonResponse
    {
        $counts = Order::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $shippedRevenue = Order::where('status', 'shipped')->sum('total_price');

        return response()->json([
            'status' => true,
            'data' => [
                'total_orders' => (int) $counts->sum(),
                'by_status' => [
                    'pending' => (int) ($counts['pending'] ?? 0),
                    'shipped' => (int) ($counts['shipped'] ?? 0),
                    'cancelled' => (int) ($counts['cancelled'] ?? 0),
                ],
                'shipped_total_price' => number_format((float) $shippedRevenue, 2, '.', ''),
            ],
        ]);
    }

    // 2. الكتب الأكثر استعارة (حسب الطلبات المشحونة shipped)
    public function topBorrowedBooks(): JsonResponse
    {
        $topBooks = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('books', 'order_items.book_id', '=', 'books.id')
            ->where('orders.status', 'shipped')
            ->select(
                'books.id',
                'books.title',
                'books.quantity as remaining_quantity',
                DB::raw('SUM(order_items.quantity) as total_borrowed')
            )
            ->groupBy('books.id', 'books.title', 'books.quantity')
            ->orderByDesc('total_borrowed')
            ->limit(10)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $topBooks,
        ]);
    }

    // 3. تنبيه انخفاض المخزون
    public function lowStock(): JsonResponse
    {
        $threshold = 3; // يمكنك تعديل الحد حسب حاجتك

        $lowStockBooks = Book::where('quantity', '<=', $threshold)
            ->orderBy('quantity')
            ->get(['id', 'title', 'quantity', 'price']);

        return response()->json([
            'status' => true,
            'threshold' => $threshold,
            'data' => $lowStockBooks,
        ]);
    }
}