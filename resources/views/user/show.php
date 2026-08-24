@extends('layouts.main')

@section('content')
<h1>{{$title}}</h1>

<div class="card">
    <form action="{{route('users.update', ['id' => $user->id])}}" method="post">
        {!!csrf_field()!!}
        {!!method_field('put')!!}
        <p>ID: <strong> {{$user->id}}</strong></p>
        <label>Name: <input type="text" name="name" value="{{$user->name}}"></label>
        <p>Email: <strong> {{$user->email}}</strong></p>
        <button type="submit">Lưu thay đổi</button>
    </form>
</div>
@endsection