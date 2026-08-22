<?php

namespace App\Controllers;

use App\Models\Database\User;
use Core\Controller;
use Core\Http\Request;
use Core\Http\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::whereIn('id', [1,2,3,4])->orderBy('id', 'DESC')->paginate(2);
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

        User::create([
            'name' => $data['name'],
            'email' => str_replace(' ', '_', $data['email']) . time() . '@example.com',
        ]);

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
        $user->update([
            'name' => $newName,
            'email' => str_replace(' ', '_', $newName) . time() . '@example.com',
        ]);
        return redirect(route('users.index'));
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = User::find($id);
        $user->delete();
        return redirect(route('users.index'));
    }

}
