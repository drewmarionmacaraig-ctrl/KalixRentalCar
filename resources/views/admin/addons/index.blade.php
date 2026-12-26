@extends('layouts.admin')

@section('header', 'Add-ons')

@section('actions')
    <a href="{{ route('admin.addons.create') }}" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
        + Add add-on
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex flex-wrap items-center gap-2 text-xs font-semibold">
            @foreach([
                '' => 'All',
                'insurance' => 'Premium Insurance',
                'vehicle' => 'Vehicle-Specific',
                'global' => 'All Vehicles (Global)',
            ] as $val => $lbl)
                <a href="{{ route('admin.addons.index', array_filter(['filter' => $val])) }}"
                   class="px-3 py-1.5 rounded-lg {{ request('filter', '') === $val ? 'bg-gray-950 text-white' : 'bg-gray-100 text-gray-600' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#F8F9FA] text-xs font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3">Applies To</th>
                        <th class="px-5 py-3">Pricing Type</th>
                        <th class="px-5 py-3">Rate</th>
                        <th class="px-5 py-3">Active</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs">
                    @forelse($addons as $addon)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-gray-950">{{ $addon->name }}</span>
                                    @if($addon->is_mandatory)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">Mandatory</span>
                                    @endif
                                    @if($addon->is_delivery_fee)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Delivery Only</span>
                                    @endif
                                    @if($addon->is_insurance)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Insurance</span>
                                    @endif
                                </div>
                                @if($addon->description)
                                    <div class="text-gray-500 mt-0.5 line-clamp-2 max-w-md">{{ $addon->description }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if($addon->vehicle)
                                    <span class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 font-semibold border border-red-200">
                                        {{ $addon->vehicle->name }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-semibold">
                                        {{ $addon->scope_label }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3">{{ $addon->pricing_type === 'per_day' ? 'Per day' : 'Flat / One-time' }}</td>
                            <td class="px-5 py-3 font-bold text-gray-950">₱{{ number_format((float) $addon->price, 2) }}</td>
                            <td class="px-5 py-3">
                                <form action="{{ route('admin.addons.toggle', $addon) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-semibold cursor-pointer {{ $addon->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-500 border border-gray-200' }}">
                                        {{ $addon->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3 text-right space-x-3 whitespace-nowrap">
                                <a href="{{ route('admin.addons.edit', $addon) }}" class="font-semibold text-red-600 hover:underline">Edit</a>
                                <form action="{{ route('admin.addons.destroy', $addon) }}" method="POST" class="inline" onsubmit="return confirm('Delete this add-on?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="font-semibold text-gray-400 hover:text-red-600 cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-gray-400">No add-ons configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
