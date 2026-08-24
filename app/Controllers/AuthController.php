<?php

namespace App\Controllers;

use App\Models\Csv\User;
use Core\Controller;
use Core\Http\Request;
use Core\Http\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return view('auth.login');
    }

    public function login(Request $request): Response
    {
        $credentials = validate(
            $request->all(),
            [
                'email' => 'required|email',
                'password' => 'required|min:6|max:12',
            ],
            [
                'email.required' => ':attribute không được bỏ trống',
                'email.email' => ':attribute không hợp lệ',
                'password.required' => ':attribute không được bỏ trống',
                'password.min' => ':attribute không được ít hơn :min ký tự',
                'password.max' => ':attribute không được vượt quá :max ký tự',
            ],
            [
                'email' => 'Địa chỉ email',
                'password' => 'Mật khẩu',
            ],
        );

        if (auth()->attempt($credentials)) {
            flash('success', 'Đăng nhập thành công!');
            return redirect(route('home'));
        }

        flash('error', 'Email hoặc mật khẩu không đúng.');
        return redirect(route('login'));
    }

    public function showRegister(): Response
    {
        return view('auth.register');
    }

    public function register(Request $request): Response
    {
        $data = validate(
            $request->all(),
            [
                'name' => 'required|min:3|max:50',
                'email' => 'required|email',
                'password' => 'required|min:6|max:12|confirmed',
            ],
            [
                'name.required' => ':attribute không được bỏ trống',
                'name.min' => ':attribute không được ít hơn :min ký tự',
                'name.max' => ':attribute không được vượt quá :max ký tự',
                'email.required' => ':attribute không được bỏ trống',
                'email.email' => ':attribute không hợp lệ',
                'password.required' => ':attribute không được bỏ trống',
                'password.min' => ':attribute không được ít hơn :min ký tự',
                'password.max' => ':attribute không được vượt quá :max ký tự',
                'password.confirmed' => ':attribute không khớp',
            ],
            [
                'name' => 'Họ và tên',
                'email' => 'Địa chỉ email',
                'password' => 'Mật khẩu',
            ],
        );

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->save();
        User::commit();

        auth()->login($user);

        flash('success', 'Đăng ký thành công!');
        return redirect(route('home'));
    }

    public function logout(): Response
    {
        auth()->logout();
        flash('success', 'Đã đăng xuất.');
        return redirect(route('login'));
    }

}
