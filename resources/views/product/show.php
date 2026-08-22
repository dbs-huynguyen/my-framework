@extends('layouts.main')

@section('content')
<h1>{{$title}}</h1>

<div class="card">
    <form action="{{route('products.update', ['id' => $product->id])}}" method="post">
        {!! csrf_field() !!}
        {!! method_field('PUT') !!}
        <p>ID: <strong> {{$product->id}}</strong></p>
        <div>
            <label>Name: <input type="text" name="name" value="{{$product->name}}"></label>
        </div>
        <div>
            <label>Price: <input type="number" step="1000" name="price" value="{{$product->price}}"></label>
        </div>
        <button type="submit">Lưu thay đổi</button>
    </form>
</div>
@endsection