@extends('layouts.admin')

@section('title', 'Edit category')
@section('page', 'Categories')

@section('content')
    @include('admin.categories.form', [
        'category' => $category,
        'heading' => 'Edit category',
        'submit' => 'Save changes',
    ])
@endsection
