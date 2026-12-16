@extends('layouts.admin')

@section('title', 'New user')
@section('page', 'Users')

@section('content')
    @include('admin.users.form', [
        'account' => $account,
        'heading' => 'New user',
        'submit' => 'Create account',
    ])
@endsection
