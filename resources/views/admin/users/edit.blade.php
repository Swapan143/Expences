@extends('layouts.admin')

@section('title', 'Edit user')
@section('page', 'Users')

@section('content')
    @include('admin.users.form', [
        'account' => $account,
        'heading' => 'Edit user',
        'submit' => 'Save changes',
    ])
@endsection
