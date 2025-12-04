@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header -->
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <h1 class="text-3xl font-extrabold text-green-700">Customers</h1>
    <div class="flex gap-3">
        <a href="{{ route('customers.create') }}" 
           class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg font-semibold shadow-md transition transform hover:scale-105">
            + Add Customer
        </a>
    </div>
</div>


    <!-- Success Message -->
    @if(session('success'))
    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-md animate-fade">
        {{ session('success') }}
    </div>
    @endif

    <!-- Customers Table -->
    <div class="overflow-x-auto bg-white rounded-2xl shadow-lg">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-green-700 text-white rounded-t-xl">
                <tr>
                    <th class="py-3 px-4 text-left text-sm font-semibold">Customer Name</th>
                    <th class="py-3 px-4 text-left text-sm font-semibold">Contact Number</th>
                    <th class="py-3 px-4 text-left text-sm font-semibold">Receipt</th>
                    <th class="py-3 px-4 text-left text-sm font-semibold">Total</th>
                    <th class="py-3 px-4 text-left text-sm font-semibold">Status</th>
                    <th class="py-3 px-4 text-left text-sm font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @foreach($customers as $customer)
                    @if($customer->sales && $customer->sales->count() > 0)
                        @foreach($customer->sales as $sale)
                            <tr class="hover:bg-green-50 transition">
                                <td class="py-3 px-4 text-sm text-gray-800">{{ $customer->Customer_Name }}</td>
                                <td class="py-3 px-4 text-sm text-gray-700">{{ $customer->Contact_Number }}</td>
                                <td class="py-3 px-4 text-sm text-gray-700">{{ $sale->receipt_number }}</td>
                                <td class="py-3 px-4 text-sm font-semibold text-gray-800">₱{{ number_format($sale->total_amount, 2) }}</td>
                                <td class="py-3 px-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $sale->status == 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                                        {{ ucfirst($sale->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 flex gap-3">
                                    <!-- View Button -->
                                    <a href="{{ route('customers.show', $customer->Customer_ID) }}" 
                                       class="text-blue-600 hover:text-blue-700 transition transform hover:scale-110"
                                       title="View">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    <!-- Edit Button -->
                                    <a href="{{ route('customers.edit', $customer->Customer_ID) }}" 
                                       class="text-yellow-600 hover:text-yellow-700 transition transform hover:scale-110"
                                       title="Edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.25 2.25 0 113.182 3.183L7.5 19.215 3 21l1.784-4.5 12.078-13.013z" />
                                        </svg>
                                    </a>

                                    <!-- Archive Button (Soft Delete) -->
                                    <form action="{{ route('customers.destroy', $customer->Customer_ID) }}" method="POST"
                                          onsubmit="return confirm('Are you sure you want to archive this customer? You can restore it later from the archive.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="text-orange-600 hover:text-orange-700 transition transform hover:scale-110"
                                                title="Archive">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr class="hover:bg-green-50 transition">
                            <td class="py-3 px-4 text-sm text-gray-800">{{ $customer->Customer_Name }}</td>
                            <td class="py-3 px-4 text-sm text-gray-700">{{ $customer->Contact_Number }}</td>
                            <td class="py-3 px-4 text-sm text-gray-400 italic" colspan="3">No purchases yet</td>
                            <td class="py-3 px-4 flex gap-3">
                                <!-- View Button -->
                                <a href="{{ route('customers.show', $customer->Customer_ID) }}" 
                                   class="text-blue-600 hover:text-blue-700 transition transform hover:scale-110"
                                   title="View">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>

                                <!-- Edit Button -->
                                <a href="{{ route('customers.edit', $customer->Customer_ID) }}" 
                                   class="text-yellow-600 hover:text-yellow-700 transition transform hover:scale-110"
                                   title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 3.487a2.25 2.25 0 113.182 3.183L7.5 19.215 3 21l1.784-4.5 12.078-13.013z" />
                                    </svg>
                                </a>

                                <!-- Archive Button (Soft Delete) -->
                                <form action="{{ route('customers.destroy', $customer->Customer_ID) }}" method="POST"
                                      onsubmit="return confirm('Are you sure you want to archive this customer? You can restore it later from the archive.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="text-orange-600 hover:text-orange-700 transition transform hover:scale-110"
                                            title="Archive">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                        </svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

</div>
@endsection