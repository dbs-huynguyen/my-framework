@extends('layouts.main')

@section('content')
<h1><?= $title ?></h1>

<div class="card">
    <form action="/users/<?= $user->id ?>" method="post">
        <input type="hidden" name="_method" value="put">
        <p>ID: <strong> <?= $user->id ?></strong></p>
        <label>Name: <input type="text" name="name" value="<?= $user->name ?>"></label>
        <p>Email: <strong> <?= htmlspecialchars($user->email) ?></strong></p>
        <button type="submit">Lưu thay đổi</button>
    </form>
</div>
@endsection