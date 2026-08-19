@extends('layouts.main')

@section('content')
<h1><?= $title ?></h1>

<div class="card">
    <form action="<?= route('users.store') ?>" method="post">
        <?= csrf_field() ?>
        <div>
            <label>Họ và tên: <input type="text" name="name" value="<?= htmlspecialchars(old('name')) ?>"></label>
            <?php if (has_error('name')): ?>
                <div style="color:red;"><?= errors('name')[0] ?></div>
            <?php endif; ?>
        </div>
        <div>
            <label>Địa chỉ email: <input type="text" name="email" value="<?= htmlspecialchars(old('email')) ?>"></label>
            <?php if (has_error('email')): ?>
                <div style="color:red;"><?= errors('email')[0] ?></div>
            <?php endif; ?>
        </div>
        <div>
            <button type="submit">Lưu</button>
        </div>
    </form>
</div>
@endsection