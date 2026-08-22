@extends('layouts.main')

@section('content')
<h1>{{$title}}</h1>

<div class="card">
    <form action="{{route('products.store')}}" method="post">
        {!!csrf_field()!!}
        <div>
            <label>Tên sản phẩm: <input type="text" name="name" value="{{old('name')}}"></label>
            <?php if (has_error('name')): ?>
                <div style="color:red;">{{errors('name')[0]}}</div>
            <?php endif; ?>
        </div>
        <div>
            <label>Giá: <input type="number" name="price" value="{{old('price')}}"></label>
            <?php if (has_error('price')): ?>
                <div style="color:red;">{{errors('price')[0]}}</div>
            <?php endif; ?>
        </div>
        <div>
            <button type="submit">Lưu</button>
        </div>
    </form>
</div>
@endsection