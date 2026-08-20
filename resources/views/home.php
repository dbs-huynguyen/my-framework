@extends('layouts.main')

@section('content')
<h1>Trang chủ</h1>
<p>Chào mừng bạn đến với <strong>Pure PHP Framework</strong>!</p>

<div class="card">
    <h3>Thông tin Request</h3>
    <ul>
        <li><strong>URI:</strong> {{$uri ?? ''}}</li>
        <li><strong>Method:</strong> {{$method ?? ''}}</li>
    </ul>
</div>
@endsection