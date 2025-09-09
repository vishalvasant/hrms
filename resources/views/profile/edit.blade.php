@extends('layouts.admin')

@section('title', 'Profile')

@section('content')
<div class="space-y-6">
    <div class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Profile Information</h3>
        @include('profile.partials.update-profile-information-form')
    </div>

    <div class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Update Password</h3>
        @include('profile.partials.update-password-form')
    </div>

    <div class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Delete Account</h3>
        @include('profile.partials.delete-user-form')
    </div>
</div>
@endsection
