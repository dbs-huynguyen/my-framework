@extends('layouts.main')

@section('content')
<h1><?= $title ?></h1>

<?php if ($message = flash('success')): ?>
<div style="background: #dcfce7;padding:12px;border-radius:6px;margin-bottom:20px;">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<a href="<?= route('users.create') ?>"><button>Thêm mới</button></a>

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
            <?php foreach($users as $i => $user): ?>
            <tr>
                <td><?= $user->id ?></td>
                <td><?= htmlspecialchars($user->name) ?></td>
                <td><?= htmlspecialchars($user->email) ?></td>
                <td>
                    <a href="<?= route('users.show', ['id' =>$user->id]) ?>"><button>Chi tiết</button></a>
                    <form action="<?= route('users.show', ['id' => $user->id]) ?>" method="post">
                        <input type="hidden" name="_method" value="delete">
                        <button type="submit" style="color:red;">Xóa</button>
                    </form>
                </td>
            </tr>            
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
@endsection