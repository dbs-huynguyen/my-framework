@extends('layouts.main')

@section('content')
<h1>Đăng ký</h1>

<?php if ($msg = flash('error')): ?>
    <div style="color:red">{{$msg}}</div>
<?php endif; ?>

<form action="{{route('register')}}" method="post">
    {!!csrf_field()!!}
    <div>
        <label>Họ và tên <input type="text" name="name" value="{{old('name')}}" /></label>
        <?php if (has_error('name')): ?>
            <div style="color:red">{{errors('name')[0]}}</div>
        <?php endif; ?>
    </div>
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
    <div>
        <label>Nhập lại mật khẩu <input type="password" name="password_confirmation" value="{{old('password_confirmation')}}" /></label>
        <?php if (has_error('password_confirmation')): ?>
            <div style="color:red">{{errors('password_confirmation')[0]}}</div>
        <?php endif; ?>
    </div>
    <button type="submit">Đăng ký</button>
</form>

<p><a href="{{route('login')}}">Đã có tài khoản? Đăng nhập</a></p>
@endsection