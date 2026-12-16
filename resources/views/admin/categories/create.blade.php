@extends('layouts.admin')

@section('title', 'New category')
@section('page', 'Categories')

@section('content')
    @include('admin.categories.form', [
        'category' => $category,
        'heading' => 'New category',
        'submit' => 'Create category',
    ])
@endsection
