@extends('layouts.main')

@section('content')
<h1>{{$title}}</h1>

@include('partials.alert', ['message' => 'hahahahahaha'])

<a href="{{route('users.create')}}"><button>Thêm mới</button></a>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users->items as $i => $user): ?>
                <tr>
                    <td>{{$user->id}}</td>
                    <td>{{$user->name}}</td>
                    <td>{{$user->email}}</td>
                    <td>
                        <a href="{{route('users.show', ['id' => $user->id])}}"><button>Chi tiết</button></a>
                        <form action="{{route('users.show', ['id' => $user->id])}}" method="post">
                            {!!csrf_field()!!}
                            {!!method_field('delete')!!}
                            <button type="submit" style="color:red;">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    {!!$users->links()!!}
</div>
@endsection