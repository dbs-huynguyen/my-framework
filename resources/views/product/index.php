@extends('layouts.main')

@section('content')
<h1>{{$title}}</h1>

<a href="{{route('products.create')}}"><button>Thêm mới</button></a>
<a href="{{route('products.sync')}}"><button>Đồng bộ từ API</button></a>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Price</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $i => $product): ?>
                <tr>
                    <td>{{$product->id}}</td>
                    <td>{{$product->name}}</td>
                    <td>{{$product->price}}</td>
                    <td>
                        <div style="display:flex;gap:10px;">
                            <a href="{{route('products.show', ['id' => $product->id])}}"><button>Chi tiết</button></a>
                            <form action="{{route('products.delete', ['id' => $product->id])}}" method="post">
                                {!! csrf_field() !!}
                                {!! method_field('DELETE') !!}
                                <button type="submit" style="color:red;">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
@endsection