@extends('layouts.app')

@section('title', 'Edit Property')
@section('description', 'Update property information.')

@section('content')
<div class="mx-auto max-w-4xl">
    <x-crud.page-heading
        title="Edit property"
        description="Update the property details."
        :back-url="route('properties.index')"
        back-label="Back to properties"
    />

    <x-crud.panel>
        <form action="{{ route('properties.update', $data->id) }}" method="POST" class="space-y-5" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('properties._form')

            <x-crud.form-actions
                :cancel-url="route('properties.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>

        @if ($data->media()->exists())
            <form
                action="{{ route('properties.image.destroy', $data->id) }}"
                method="POST"
                class="mt-4"
                onsubmit="return confirm('Are you sure you want to remove this property image?')"
            >
                @csrf
                @method('DELETE')

                <button
                    type="submit"
                    class="text-sm font-medium text-rose-600 hover:text-rose-700"
                >
                    Remove Image
                </button>
            </form>
        @endif

    </x-crud.panel>
</div>
@endsection