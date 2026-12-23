@extends('layouts.app')

@section('title', 'Add owner')
@section('description', 'Create an owner record for use on property listings.')

@section('content')
<div class="mx-auto max-w-3xl">
    <a href="{{ route('role.owners.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to owners
    </a>
    <form action="{{ route('role.owners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @include('owners._form', ['owner' => null])
        <div class="flex justify-end gap-3">
            <a href="{{ route('role.owners.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary btn-owner-primary">Create owner</button>
        </div>
    </form>
</div>
@endsection
