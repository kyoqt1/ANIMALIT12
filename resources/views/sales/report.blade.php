@extends('layouts.app')

@section('page_title', 'Sales Report & Analytics')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-1">Sales Analytics</h1>
                    <p class="text-sm text-gray-500">Track and analyze your sales performance</p>
                </div>
                <button onclick="toggleFilters()" 
                        class="inline-flex items-center px-4 py-2.5 bg-gray-900 text-white rounded-lg hover:bg-gray-800 transition-colors duration-200 shadow-sm">
                    <i class="fas fa-filter mr-2"></i>
                    <span>Filters</span>
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div id="filterSection" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mb-6 hidden">
            <form method="GET" action="{{ route('sales.report') }}" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}" 
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}" 
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <option value="">All Status</option>
                            <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                        <select name="payment_method" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <option value="">All Methods</option>
                            <option value="Cash" {{ request('payment_method') == 'Cash' ? 'selected' : '' }}>Cash</option>
                            <option value="GCash" {{ request('payment_method') == 'GCash' ? 'selected' : '' }}>GCash</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Customer</label>
                        <select name="customer_id" class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <option value="">All Customers</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->Customer_ID }}" 
                                        {{ request('customer_id') == $customer->Customer_ID ? 'selected' : '' }}>
                                    {{ $customer->Customer_Name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" 
                            class="inline-flex items-center px-6 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200 shadow-sm font-medium">
                        <i class="fas fa-check mr-2"></i>
                        Apply Filters
                    </button>
                    <a href="{{ route('sales.report') }}" 
                       class="inline-flex items-center px-6 py-2.5 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors duration-200 font-medium">
                        <i class="fas fa-times mr-2"></i>
                        Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <!-- Total Sales Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-green-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-line text-green-600 text-xl"></i>
                    </div>
                </div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">Total Sales</h3>
                <p class="text-2xl font-bold text-gray-900 mb-1">₱{{ number_format($totalSales, 2) }}</p>
                <p class="text-xs text-gray-500">{{ $analytics['total_transactions'] }} transactions</p>
            </div>

            <!-- Today's Sales Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-day text-blue-600 text-xl"></i>
                    </div>
                </div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">Today's Sales</h3>
                <p class="text-2xl font-bold text-gray-900 mb-1">₱{{ number_format($todaySales, 2) }}</p>
                <p class="text-xs text-gray-500">{{ $analytics['today_transactions'] }} transactions</p>
            </div>

            <!-- Weekly Sales Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-purple-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-week text-purple-600 text-xl"></i>
                    </div>
                </div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">This Week</h3>
                <p class="text-2xl font-bold text-gray-900 mb-1">₱{{ number_format($weeklySales, 2) }}</p>
                <p class="text-xs">
                    Week to date
                </p>
            </div>

            <!-- Monthly Sales Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-amber-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-amber-600 text-xl"></i>
                    </div>
                </div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">This Month</h3>
                <p class="text-2xl font-bold text-gray-900 mb-1">₱{{ number_format($monthlySales, 2) }}</p>
                <p class="text-xs">
                    @if($analytics['growth_percentage'] >= 0)
                        <span class="text-green-600 font-medium">↑ {{ number_format($analytics['growth_percentage'], 1) }}%</span>
                    @else
                        <span class="text-red-600 font-medium">↓ {{ number_format(abs($analytics['growth_percentage']), 1) }}%</span>
                    @endif
                    <span class="text-gray-500">vs last month</span>
                </p>
            </div>

            <!-- Yearly Sales Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-200">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-orange-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar text-orange-600 text-xl"></i>
                    </div>
                </div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">This Year</h3>
                <p class="text-2xl font-bold text-gray-900 mb-1">₱{{ number_format($yearlySales, 2) }}</p>
                <p class="text-xs text-gray-500">Year to date</p>
            </div>
        </div>

        <!-- Analytics Cards Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <!-- Payment Methods -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-wallet text-gray-400 mr-2"></i>
                    Payment Methods
                </h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-money-bill-wave text-green-600 mr-3"></i>
                            <span class="text-sm font-medium text-gray-700">Cash</span>
                        </div>
                        <span class="text-lg font-bold text-green-600">₱{{ number_format($analytics['cash_total'], 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-mobile-alt text-blue-600 mr-3"></i>
                            <span class="text-sm font-medium text-gray-700">GCash</span>
                        </div>
                        <span class="text-lg font-bold text-blue-600">₱{{ number_format($analytics['gcash_total'], 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Transaction Status -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-tasks text-gray-400 mr-2"></i>
                    Transaction Status
                </h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-600 mr-3"></i>
                            <span class="text-sm font-medium text-gray-700">Paid</span>
                        </div>
                        <span class="text-lg font-bold text-green-600">{{ $analytics['paid_transactions'] }}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-amber-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-clock text-amber-600 mr-3"></i>
                            <span class="text-sm font-medium text-gray-700">Pending</span>
                        </div>
                        <span class="text-lg font-bold text-amber-600">{{ $analytics['pending_transactions'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Performance -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-chart-bar text-gray-400 mr-2"></i>
                    Performance
                </h3>
                <div class="space-y-4">
                    <div class="p-3 bg-purple-50 rounded-lg">
                        <div class="flex items-center mb-1">
                            <i class="fas fa-receipt text-purple-600 mr-2 text-sm"></i>
                            <span class="text-xs font-medium text-gray-600">Avg Transaction</span>
                        </div>
                        <span class="text-lg font-bold text-purple-600">₱{{ number_format($analytics['avg_transaction_value'], 2) }}</span>
                    </div>
                    <div class="p-3 bg-indigo-50 rounded-lg">
                        <div class="flex items-center mb-1">
                            <i class="fas fa-user-circle text-indigo-600 mr-2 text-sm"></i>
                            <span class="text-xs font-medium text-gray-600">Top Customer</span>
                        </div>
                        <span class="text-sm font-bold text-indigo-600 truncate block">
                            {{ $analytics['top_customer']->customer->Customer_Name ?? 'N/A' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                <i class="fas fa-trophy text-gray-400 mr-2"></i>
                Top 5 Products
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach($topProducts as $index => $product)
                    <div class="relative bg-gradient-to-br from-gray-50 to-white border border-gray-200 rounded-xl p-5 hover:shadow-md transition-all duration-200">
                        <div class="absolute -top-3 -left-3 w-10 h-10 bg-gradient-to-br from-green-500 to-green-600 rounded-full flex items-center justify-center text-white font-bold shadow-lg">
                            {{ $index + 1 }}
                        </div>
                        <div class="mt-3">
                            <h4 class="text-sm font-semibold text-gray-900 mb-2 line-clamp-2 min-h-[2.5rem]">
                                {{ $product->product->Product_Name ?? 'N/A' }}
                            </h4>
                            <div class="flex items-center text-xs text-gray-600 mb-2">
                                <i class="fas fa-box mr-1"></i>
                                <span>Qty: {{ number_format($product->total_quantity, 2) }}</span>
                            </div>
                            <div class="text-lg font-bold text-green-600">
                                ₱{{ number_format($product->total_revenue, 2) }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Print & Sales History Section -->
        <div class="flex justify-end mb-4">
            <button onclick="printSalesHistory()" 
                    class="inline-flex items-center px-4 py-2.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors duration-200 shadow-sm">
                <i class="fas fa-print mr-2"></i>
                Print Sales History
            </button>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Receipt #</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Customer</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Items</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Payment</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Total</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($sales as $sale)
                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-semibold text-gray-900">{{ $sale->receipt_number }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-600">{{ \Carbon\Carbon::parse($sale->transaction_date)->format('M d, Y') }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-medium text-gray-900">{{ $sale->customer->Customer_Name ?? 'N/A' }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $sale->total_items }} items
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $sale->payment_method }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($sale->status == 'Paid')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">{{ $sale->status }}</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800">{{ $sale->status }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-900">
                                    ₱{{ number_format($sale->total_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium space-x-2">
                                    <a href="{{ route('sales.printReceipt', $sale->transaction_ID) }}" 
                                       class="text-green-600 hover:text-green-800 transition-colors" 
                                       target="_blank"
                                       title="Print Receipt">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No sales found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
function toggleFilters() {
    const section = document.getElementById('filterSection');
    section.classList.toggle('hidden');
}

function printSalesHistory() {
    const tableContent = document.querySelector('.overflow-x-auto').innerHTML;
    const newWindow = window.open('', '', 'width=900,height=700');
    newWindow.document.write(`
        <html>
        <head>
            <title>Sales History</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
                th { background-color: #f5f5f5; }
                h2 { text-align: center; margin-bottom: 20px; }
            </style>
        </head>
        <body>
            <h2>Sales History</h2>
            <table>${tableContent}</table>
        </body>
        </html>
    `);
    newWindow.document.close();
    newWindow.focus();
    newWindow.print();
    newWindow.close();
}
</script>
@endsection
