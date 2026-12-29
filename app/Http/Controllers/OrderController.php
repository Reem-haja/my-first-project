<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    // عرض طلبات المستخدم الحالي (أو جميع الطلبات للأدمن)
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Order::with(['items.book', 'user'])->latest();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'status' => true,
            'data' => $query->get(),
        ]);
    }

    // عرض تفاصيل طلب محدد
    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        if ($user->role !== 'admin' && $order->user_id !== $user->id) {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بعرض هذا الطلب',
            ], 403);
        }

        return response()->json([
            'status' => true,
            'data' => $order->load(['items.book', 'user']),
        ]);
    }

    // إنشاء طلب جديد (سلة كتب) مع تحديد موعد الإرجاع لكل كتاب من قِبل المستعير
public function store(Request $request)
{
    $validated = $request->validate([
        'items' => ['required', 'array', 'min:1'],
        'items.*.book_id' => ['required', 'integer', 'exists:books,id'],
        'items.*.quantity' => ['required', 'integer', 'min:1'],
        'items.*.return_date' => ['required', 'date', 'after_or_equal:today'],
    ]);

    try {
        $order = DB::transaction(function () use ($request, $validated) {
            $totalPrice = 0;

            // تجميع إجمالي الكميات لكل كتاب للتحقق من المخزون (حتى لو تكرر الكتاب بتاريخ إرجاع مختلف)
            $requestedQuantities = [];
            foreach ($validated['items'] as $item) {
                $bookId = $item['book_id'];
                $requestedQuantities[$bookId] = ($requestedQuantities[$bookId] ?? 0) + $item['quantity'];
            }

            // قفل صفوف الكتب والتحقق من توفر الكميات المطلوبة
            $books = Book::whereIn('id', array_keys($requestedQuantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($requestedQuantities as $bookId => $qty) {
                $book = $books[$bookId];
                if ($book->quantity < $qty) {
                    throw new \RuntimeException("الكمية المطلوبة غير متوفرة للكتاب: {$book->title}");
                }
                $totalPrice += $book->price * $qty;
            }

            // إنشاء الطلب بحالة pending وغير مدفوع
            $order = Order::create([
                'user_id' => $request->user()->id,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'total_price' => $totalPrice,
            ]);

            // حفظ كل عنصر مع موعد الإرجاع الذي حدده المستعير
            foreach ($validated['items'] as $item)
          {
                $book = $books[$item['book_id']];
                OrderItem::create([
                    'order_id' => $order->id,
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'price' => $book->price,
                    'return_date' => $item['return_date'],
                ]);
            }

            return $order->load('items.book');
        });

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء الطلب بنجاح',
            'data' => $order,
        ], 201);
    } catch (\RuntimeException $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage(),
        ], 422);
    }
}

    // تحديث حالة الطلب (الأدمن) وخصم المخزون فقط عند التحويل إلى shipped
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['pending', 'shipped', 'cancelled'])],
        ]);
        try {
            $updatedOrder = DB::transaction(function () use ($order, $validated) {
                // قفل صف الطلب لمنع التضارب في الطلبات المتزامنة
                $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);
                $newStatus = $validated['status'];

                // خصم المخزون فقط عند الانتقال إلى shipped ولم يكن مشحوناً سابقاً
                if ($newStatus === 'shipped' && $lockedOrder->status !== 'shipped') {
                    foreach ($lockedOrder->items as $item) {
                        $book = Book::lockForUpdate()->findOrFail($item->book_id);

                        if ($book->quantity < $item->quantity) {
                            throw new \RuntimeException("المخزون غير كافٍ لشحن الكتاب: {$book->title}");
                        }

                        $book->decrement('quantity', $item->quantity);
                    }
                }

                $lockedOrder->update([
                    'status' => $newStatus,
                ]);

                return $lockedOrder->load(['items.book', 'user']);
            });

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث حالة الطلب بنجاح',
                'data' => $updatedOrder,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
    // تحديث حالة الدفع للطلب (الأدمن فقط)
   public function updatePaymentStatus(Request $request, Order $order)
{
    $validated = $request->validate([
        'payment_status' => ['required', 'string', Rule::in(['unpaid', 'paid'])],
    ]);

    $order->update([
        'payment_status' => $validated['payment_status'],
    ]);

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث حالة الدفع بنجاح',
        'data' => $order->fresh(['items.book', 'user']),
    ]);
}

    public function cancel(Request $request, Order $order)
{
    // التحقق من أن المستخدم هو صاحب الطلب أو أدمن
    if ($order->user_id !== $request->user()->id && $request->user()->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بإلغاء هذا الطلب.',
        ], 403);
    }

    return DB::transaction(function () use ($order) {
        $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

        if ($lockedOrder->status === 'cancelled') {
            return response()->json([
                'status' => true,
                'message' => 'الطلب ملغى مسبقاً.',
                'data' => $lockedOrder->load('items.book'),
            ]);
        }

        if ($lockedOrder->status !== 'pending') {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن إلغاء الطلب بعد شحنه أو إخراجه من حالة pending.',
            ], 422);
        }

        $lockedOrder->update(['status' => 'cancelled']);

        return response()->json([
            'status' => true,
            'message' => 'تم إلغاء الطلب بنجاح.',
            'data' => $lockedOrder->fresh('items.book'),
        ]);
    });
}
    public function myOrders(Request $request)
{
    $orders = Order::with('items.book')
        ->where('user_id', $request->user()->id)
        ->latest()
        ->get();

    return response()->json([
        'status' => true,
        'data' => $orders,
    ]);
}
}