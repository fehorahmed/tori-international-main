@extends('layouts.app')
@section('title', 'Manage Branches')
@section('content')
<div class="card">
    <div class="card-header"><h3>Manage Branches: {{ $product->name }}</h3></div>
    <form method="POST" action="{{ route('product.branches.update', $product) }}">
        @csrf
        @method('PUT')
        <div class="card-body">
            @foreach($errors->all() as $error)
                <div class="alert alert-danger">{{ $error }}</div>
            @endforeach
            @foreach($branches as $branch)
                <div class="form-check">
                    <input class="form-check-input" id="branch-{{ $branch->id }}" type="checkbox"
                        name="branches[]" value="{{ $branch->id }}" @checked(in_array($branch->id, $assigned))>
                    <label class="form-check-label" for="branch-{{ $branch->id }}">{{ $branch->name }}</label>
                </div>
            @endforeach
        </div>
        <div class="card-footer"><button class="btn btn-primary">Save branches</button></div>
    </form>
</div>
@endsection
