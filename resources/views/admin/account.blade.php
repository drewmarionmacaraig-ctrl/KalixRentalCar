@extends('layouts.admin')

@section('header', 'Account & Password')

@section('content')
    <div class="max-w-xl space-y-6">
        @if($usesDefaultPassword)
            <div class="rounded-2xl bg-amber-50 border border-amber-300 p-4 text-xs text-amber-900 leading-relaxed">
                <strong class="block font-bold text-amber-950 mb-1">Security Warning: Default Password Active</strong>
                You are currently using the seeded default password (<code class="bg-amber-100 px-1 rounded">password</code>). Please set a strong unique password before deploying live.
            </div>
        @endif

        <form action="{{ route('admin.account.password.update') }}" method="POST" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
            @csrf @method('PUT')

            <div class="pb-3 border-b border-gray-100">
                <h2 class="text-sm font-bold text-gray-950">Signed-in Admin</h2>
                <p class="text-xs text-gray-500 mt-0.5">{{ $user->name }} &bull; {{ $user->email }}</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Current Password *</label>
                <input type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">New Password (min 8 characters) *</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Confirm New Password *</label>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition cursor-pointer">
                Update Password
            </button>
        </form>
    </div>
@endsection
