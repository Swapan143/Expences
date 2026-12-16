@extends('layouts.admin')

@section('title', 'Edit expense')
@section('page', 'Expenses')

@section('content')
    @include('admin.expenses.form', [
        'expense' => $expense,
        'categories' => $categories,
        'heading' => 'Edit expense',
        'submit' => 'Save changes',
    ])
@endsection
