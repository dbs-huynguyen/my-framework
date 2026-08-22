@extends('layouts.main')

@section('content')
<h1>Đăng nhập</h1>

<?php if ($msg = flash('error')): ?>
    <div style="color:red">{{$msg}}</div>
<?php endif; ?>

<form action="{{route('login')}}" method="post">
    {!!csrf_field()!!}
    <div>
        <label>Email <input type="email" name="email" value="{{old('email')}}" /></label>
        <?php if (has_error('email')): ?>
            <div style="color:red">{{errors('email')[0]}}</div>
        <?php endif; ?>
    </div>
    <div>
        <label>Mật khẩu <input type="password" name="password" value="{{old('password')}}" /></label>
        <?php if (has_error('password')): ?>
            <div style="color:red">{{errors('password')[0]}}</div>
        <?php endif; ?>
    </div>
    <button type="submit">Đăng nhập</button>
</form>

<p><a href="{{route('register')}}">Chưa có tài khoản? Đăng ký</a></p>
@endsection