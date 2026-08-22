<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{$title ?? 'Pure PHP Framework'}}</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
            line-height: 1.6;
            color: #333;
        }

        nav a {
            margin-right: 15px;
            text-decoration: none;
            color: #3b82f6;
        }

        nav a:hover {
            text-decoration: underline;
        }

        .card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <nav style="display:flex;">
        <a href="{{route('home')}}">Trang chủ</a>
        <?php if (auth()->check()): ?>
            <a href="{{route('products.index')}}">Danh sách sản phẩm</a>
            <a href="{{route('users.index')}}">Danh sách người dùng</a>
            <form action="{{route('logout')}}" method="post">
                {!!csrf_field()!!}
                {!!method_field('DELETE')!!}
                <button type="submit">Đăng xuất</button>
            </form>
        <?php else: ?>
            <a href="{{route('login')}}"><button>Đăng nhập</button></a>
            <a href="{{route('register')}}"><button>Đăng ký</button></a>
        <?php endif; ?>
    </nav>

    <hr>

    @yield('content')

    <hr>
    <footer style="color: #64748b; font-size: 0.9rem;">
        Pure PHP Framework &copy;
        <?= date('Y') ?>
    </footer>
</body>

</html>