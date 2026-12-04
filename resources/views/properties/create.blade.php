@extends('layouts.app')

@section('title', 'Create Property')
@section('description', 'Add a new property to the estate management system.')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-crud.page-heading
        title="Create property"
        description="Enter the property details and submit them for approval."
        :back-url="route('properties.index')"
        back-label="Back to properties"
    />

    <x-crud.panel>
        <form action="{{ route('properties.store') }}" method="POST" class="space-y-5" enctype="multipart/form-data">
            @csrf

            @include('properties._form')

            <x-crud.form-actions
                :cancel-url="route('properties.index')"
                submit-label="Create property"
                loading-label="Creating property"
            />
        </form>
    </x-crud.panel>
</div>
@endsection