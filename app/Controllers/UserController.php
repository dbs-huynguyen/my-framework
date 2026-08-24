<?php

namespace App\Controllers;

use App\Models\Csv\User;
use Core\Controller;
use Core\Http\Request;
use Core\Http\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()->paginate(1);
        return view('user.index', [
            'title' => 'Danh sách người dùng',
            'users' => $users,
        ]);
    }

    public function create(Request $request): Response
    {
        return view('user.create', [
            'title' => 'Thêm mới người dùng',
        ]);
    }

    public function store(Request $request): Response
    {
        $data = validate(
            data: $request->all(),
            rules: [
                'name' => 'required|min:3|max:50',
                'email' => 'required|min:3|max:50',
            ],
            messages: [
                'name.required' => ':attribute không được bỏ trống.',
                'email.required' => ':attribute không được bỏ trống.',
            ],
            attributes: [
                'name' => 'Họ và tên',
                'email' => 'Địa chỉ email',
            ],
        );

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        $user->save();

        flash('success', 'Tạo user thành công!');
        return redirect(route('users.index'));
    }

    public function show(Request $request, string $id): Response
    {
        $user = User::find($id);
        return view('user.show', [
            'title' => 'Thông tin chi tiết',
            'user' => $user,
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $newName = $request->input('name', 'DEFAULT');
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Người dùng không tồn tại.');
            return redirect(route('users.index'));
        }
        $user->name = $newName;
        $user->email = str_replace(' ', '_', $newName) . time() . '@example.com';
        $user->save();
        return redirect(route('users.index'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Người dùng không tồn tại.');
            return redirect(route('users.index'));
        }
        $user->delete();
        return redirect(route('users.index'));
    }

}
