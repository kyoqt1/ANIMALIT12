<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SalesTransaction;
use App\Models\TransactionDetail;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use PDF; // Add this for PDF export (if using barryvdh/laravel-dompdf)

class SalesTransactionController extends Controller
{
    // List all transactions - FIXED: Only show transactions with valid relationships
    public function index()
    {
        $transactions = SalesTransaction::with(['customer', 'user', 'details.product'])
            ->whereHas('customer')
            ->whereHas('user')
            ->orderBy('transaction_ID', 'desc')
            ->get();
        
        return view('sales.index', compact('transactions'));
    }

    // Show create form
    public function create()
    {
        $customers = Customer::all();
        $products = Product::all();
        $users = User::all(); // Cashiers
        return view('sales.create', compact('customers', 'products', 'users'));
    }

    // Store a new transaction
    public function store(Request $request)
    {
        $request->validate([
            'Customer_ID' => 'required|exists:customers,Customer_ID',
            'User_ID' => 'required|exists:users,User_ID',
            'payment_method' => 'required|in:Cash,GCash',
            'products.*.Product_ID' => 'required|exists:products,Product_ID',
            'products.*.Quantity' => 'required|numeric|min:0.1',
            'products.*.Kilo' => 'required|numeric|min:0.1',
            'products.*.Price' => 'required|numeric|min:0',
        ]);

        // Calculate total based on Kilo × Price
        $total = 0;
        foreach ($request->products as $p) {
            $kilo = $p['Kilo'];
            $total += $kilo * $p['Price'];
        }

        // Create transaction
        $transaction = SalesTransaction::create([
            'Customer_ID' => $request->Customer_ID,
            'User_ID' => $request->User_ID,
            'transaction_date' => now(),
            'total_amount' => $total,
            'payment_method' => $request->payment_method,
            'receipt_number' => 'RCPT-' . time(),
            'status' => 'pending',
        ]);

        // Save transaction details and update stock
        foreach ($request->products as $p) {
            // FIXED: Use Kilo for pricing but Quantity for stock deduction
            $kilo = $p['Kilo'];
            $quantity = $p['Quantity']; // THIS deducts from stock
            
            TransactionDetail::create([
                'transaction_ID' => $transaction->transaction_ID,
                'Product_ID' => $p['Product_ID'],
                'Quantity' => $kilo, // Save kilo in the transaction detail
                'unit_price' => $p['Price'],
            ]);

            // CRITICAL FIX: Deduct by QUANTITY, not by Kilo
            $product = Product::find($p['Product_ID']);
            if ($product) {
                $product->decrement('Quantity_in_Stock', $quantity);
            }
        }

        return redirect()->route('sales.index')->with('success', 'Transaction recorded successfully.');
    }

    // Show edit form
    public function edit(SalesTransaction $sale)
    {
        $customers = Customer::all();
        $products = Product::all();
        $users = User::all();
        return view('sales.edit', compact('sale', 'customers', 'products', 'users'));
    }

    // Update transaction
    public function update(Request $request, SalesTransaction $sale)
    {
        $request->validate([
            'Customer_ID' => 'required|exists:customers,Customer_ID',
            'User_ID' => 'required|exists:users,User_ID',
            'payment_method' => 'required|in:Cash,GCash',
            'products.*.Product_ID' => 'required|exists:products,Product_ID',
            'products.*.Quantity' => 'required|numeric|min:0.1',
            'products.*.Kilo' => 'required|numeric|min:0.1',
            'products.*.Price' => 'required|numeric|min:0',
            'status' => 'nullable|in:pending,paid',
        ]);

        // First, restore old stock quantities
        foreach ($sale->details as $oldDetail) {
            $product = Product::find($oldDetail->Product_ID);
            if ($product) {
                // Restore the quantity that was previously deducted
                $product->increment('Quantity_in_Stock', $oldDetail->Quantity);
            }
        }

        // Update basic transaction info
        $sale->update([
            'Customer_ID' => $request->Customer_ID,
            'User_ID' => $request->User_ID,
            'payment_method' => $request->payment_method,
            'status' => $request->status ?? $sale->status,
        ]);

        // If products are being updated, handle transaction details
        if ($request->has('products')) {
            // Delete old details
            $sale->details()->delete();
            
            // Calculate new total
            $total = 0;
            
            // Create new details and deduct new stock
            foreach ($request->products as $p) {
                $kilo = $p['Kilo'];
                $quantity = $p['Quantity'];
                $lineTotal = $kilo * $p['Price'];
                $total += $lineTotal;
                
                TransactionDetail::create([
                    'transaction_ID' => $sale->transaction_ID,
                    'Product_ID' => $p['Product_ID'],
                    'Quantity' => $kilo, // Save kilo in transaction detail
                    'unit_price' => $p['Price'],
                ]);

                // CRITICAL FIX: Deduct by QUANTITY, not by Kilo
                $product = Product::find($p['Product_ID']);
                if ($product) {
                    $product->decrement('Quantity_in_Stock', $quantity);
                }
            }
            
            // Update total amount
            $sale->update(['total_amount' => $total]);
        }

        return redirect()->route('sales.index')->with('success', 'Transaction updated successfully.');
    }

    // Mark pending transaction as paid
    public function markPaid(SalesTransaction $sale)
    {
        $sale->update(['status' => 'paid']);
        return redirect()->route('sales.printReceipt', $sale->transaction_ID);
    }

    // Print receipt
    public function printReceipt(SalesTransaction $sale)
    {
        $sale->load(['customer', 'user', 'details.product']);
        return view('sales.receipt', compact('sale'));
    }

    // Delete transaction and restore stock
    public function destroy(SalesTransaction $sale)
    {
        foreach ($sale->details as $detail) {
            $product = $detail->product;
            if ($product) {
                $product->increment('Quantity_in_Stock', $detail->Quantity);
            }
        }

        $sale->delete();

        return redirect()->route('sales.index')->with('success', 'Transaction deleted successfully.');
    }

    // Get transaction details for modal view
    public function details(SalesTransaction $sale)
    {
        $sale->load(['customer', 'user', 'details.product']);
        
        // Format the response
        $response = [
            'transaction_ID' => $sale->transaction_ID,
            'receipt_number' => $sale->receipt_number,
            'transaction_date' => $sale->transaction_date,
            'total_amount' => $sale->total_amount,
            'payment_method' => $sale->payment_method,
            'status' => $sale->status,
            'customer' => [
                'Customer_Name' => $sale->customer->Customer_Name ?? 'N/A'
            ],
            'user' => [
                'fname' => $sale->user->fname ?? 'N/A',
                'lname' => $sale->user->lname ?? ''
            ],
            'details' => $sale->details->map(function($detail) {
                return [
                    'Quantity' => $detail->Quantity,
                    'unit_price' => $detail->unit_price,
                    'product' => [
                        'Product_Name' => $detail->product->Product_Name . 
                            ($detail->product->variety ? ' - ' . $detail->product->variety : '')
                    ]
                ];
            })
        ];
        
        return response()->json($response);
    }

    // ============================================
    // UPGRADED SALES REPORT & ANALYTICS
    // ============================================

    /**
     * Display comprehensive sales report with filters and analytics
     */
    public function report(Request $request)
    {
        // Base query
        $query = SalesTransaction::with(['customer', 'user', 'details.product'])
            ->whereHas('customer')
            ->whereHas('user');

        // Apply filters
        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('customer_id')) {
            $query->where('Customer_ID', $request->customer_id);
        }

        // Get filtered sales with pagination
        $sales = $query->orderBy('transaction_date', 'DESC')->paginate(15);

        // Calculate Total Sales (all time)
        $totalSales = SalesTransaction::whereHas('customer')
            ->whereHas('user')
            ->sum('total_amount');

        // Calculate Today's Sales
        $todaySales = SalesTransaction::whereHas('customer')
            ->whereHas('user')
            ->whereDate('transaction_date', today())
            ->sum('total_amount');

        // Calculate This Week's Sales
        $weeklySales = SalesTransaction::whereHas('customer')
            ->whereHas('user')
            ->whereBetween('transaction_date', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek()
            ])
            ->sum('total_amount');

        // Calculate This Month's Sales
        $monthlySales = SalesTransaction::whereHas('customer')
            ->whereHas('user')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('total_amount');

        // Calculate This Year's Sales
        $yearlySales = SalesTransaction::whereHas('customer')
            ->whereHas('user')
            ->whereYear('transaction_date', now()->year)
            ->sum('total_amount');

        // Additional Analytics
        $analytics = [
            // Transaction counts
            'total_transactions' => SalesTransaction::whereHas('customer')->whereHas('user')->count(),
            'today_transactions' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->whereDate('transaction_date', today())->count(),
            'pending_transactions' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->where('status', 'pending')->count(),
            'paid_transactions' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->where('status', 'paid')->count(),
            
            // Payment method breakdown
            'cash_total' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->where('payment_method', 'Cash')->sum('total_amount'),
            'gcash_total' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->where('payment_method', 'GCash')->sum('total_amount'),
            
            // Average transaction value
            'avg_transaction_value' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->avg('total_amount'),
            
            // Top customer
            'top_customer' => SalesTransaction::select('Customer_ID')
                ->selectRaw('SUM(total_amount) as total_spent')
                ->whereHas('customer')
                ->whereHas('user')
                ->groupBy('Customer_ID')
                ->orderByDesc('total_spent')
                ->with('customer')
                ->first(),
            
            // Recent growth (compare this month vs last month)
            'last_month_sales' => SalesTransaction::whereHas('customer')->whereHas('user')
                ->whereMonth('transaction_date', now()->subMonth()->month)
                ->whereYear('transaction_date', now()->subMonth()->year)
                ->sum('total_amount'),
        ];

        // Calculate growth percentage
        if ($analytics['last_month_sales'] > 0) {
            $analytics['growth_percentage'] = (($monthlySales - $analytics['last_month_sales']) / $analytics['last_month_sales']) * 100;
        } else {
            $analytics['growth_percentage'] = $monthlySales > 0 ? 100 : 0;
        }

        // Top 5 Products Sold
        $topProducts = TransactionDetail::select('Product_ID')
            ->selectRaw('SUM(Quantity) as total_quantity')
            ->selectRaw('SUM(Quantity * unit_price) as total_revenue')
            ->groupBy('Product_ID')
            ->orderByDesc('total_revenue')
            ->with('product')
            ->limit(5)
            ->get();

        // Get customers for filter dropdown
        $customers = Customer::orderBy('Customer_Name')->get();

        // Sales trend data for chart (last 7 days)
        $salesTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $salesTrend[] = [
                'date' => $date->format('M d'),
                'amount' => SalesTransaction::whereHas('customer')->whereHas('user')
                    ->whereDate('transaction_date', $date)
                    ->sum('total_amount')
            ];
        }

        return view('sales.report', compact(
            'sales', 
            'totalSales', 
            'todaySales', 
            'weeklySales',
            'monthlySales',
            'yearlySales',
            'analytics',
            'topProducts',
            'customers',
            'salesTrend'
        ));
    }

    /**
     * Export sales report as PDF with enhanced formatting
     */
    public function export(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $sales = SalesTransaction::with(['customer', 'user', 'details.product'])
            ->whereHas('customer')
            ->whereHas('user')
            ->whereBetween('transaction_date', [$request->start_date, $request->end_date])
            ->orderBy('transaction_date', 'DESC')
            ->get();

        // Calculate comprehensive summary
        $summary = [
            'total_sales' => $sales->sum('total_amount'),
            'total_transactions' => $sales->count(),
            'paid_amount' => $sales->where('status', 'paid')->sum('total_amount'),
            'pending_amount' => $sales->where('status', 'pending')->sum('total_amount'),
            'cash_sales' => $sales->where('payment_method', 'Cash')->sum('total_amount'),
            'gcash_sales' => $sales->where('payment_method', 'GCash')->sum('total_amount'),
            'avg_transaction' => $sales->avg('total_amount'),
            'paid_count' => $sales->where('status', 'paid')->count(),
            'pending_count' => $sales->where('status', 'pending')->count(),
        ];

        // Top products in this period
        $productSales = [];
        foreach ($sales as $sale) {
            foreach ($sale->details as $detail) {
                $productName = $detail->product->Product_Name ?? 'Unknown';
                if (!isset($productSales[$productName])) {
                    $productSales[$productName] = [
                        'quantity' => 0,
                        'revenue' => 0
                    ];
                }
                $productSales[$productName]['quantity'] += $detail->Quantity;
                $productSales[$productName]['revenue'] += $detail->Quantity * $detail->unit_price;
            }
        }

        // Sort by revenue
        arsort($productSales);
        $topProducts = array_slice($productSales, 0, 5, true);

        $pdf = PDF::loadView('sales.report_pdf', compact('sales', 'summary', 'topProducts', 'request'));

        return $pdf->download('sales_report_' . $request->start_date . '_to_' . $request->end_date . '.pdf');
    }

    /**
     * Get sales data for AJAX chart rendering
     */
    public function getSalesData(Request $request)
    {
        $period = $request->input('period', 'week'); // week, month, year

        $data = [];

        switch ($period) {
            case 'week':
                for ($i = 6; $i >= 0; $i--) {
                    $date = Carbon::now()->subDays($i);
                    $data[] = [
                        'label' => $date->format('D'),
                        'value' => SalesTransaction::whereHas('customer')->whereHas('user')
                            ->whereDate('transaction_date', $date)
                            ->sum('total_amount')
                    ];
                }
                break;

            case 'month':
                for ($i = 29; $i >= 0; $i--) {
                    $date = Carbon::now()->subDays($i);
                    $data[] = [
                        'label' => $date->format('M d'),
                        'value' => SalesTransaction::whereHas('customer')->whereHas('user')
                            ->whereDate('transaction_date', $date)
                            ->sum('total_amount')
                    ];
                }
                break;

            case 'year':
                for ($i = 11; $i >= 0; $i--) {
                    $date = Carbon::now()->subMonths($i);
                    $data[] = [
                        'label' => $date->format('M'),
                        'value' => SalesTransaction::whereHas('customer')->whereHas('user')
                            ->whereMonth('transaction_date', $date->month)
                            ->whereYear('transaction_date', $date->year)
                            ->sum('total_amount')
                    ];
                }
                break;
        }

        return response()->json($data);
    }
}