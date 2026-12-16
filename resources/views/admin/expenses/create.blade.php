@extends('layouts.admin')

@section('title', 'New expense')
@section('page', 'Expenses')

@section('content')
    @include('admin.expenses.form', [
        'expense' => $expense,
        'categories' => $categories,
        'heading' => 'New expense',
        'submit' => 'Record expense',
    ])
@endsection
