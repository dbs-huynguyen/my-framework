<?php

namespace App\Controllers;

use App\Models\Csv\Product;
use Core\Controller;
use Core\Http\Client\Http;
use Core\Http\Request;
use Core\Http\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $products = Product::all();
        return view('product.index', [
            'title' => 'Danh sách sản phẩm',
            'products' => $products,
        ]);
    }

    public function create(Request $request): Response
    {
        return view('product.create', [
            'title' => 'Thêm mới sản phẩm',
        ]);
    }

    public function store(Request $request): Response
    {
        $data = validate(
            data: $request->all(),
            rules: [
                'name' => 'required|min:3|max:50',
                'price' => 'required|numeric|min:1000|max:999999999',
            ],
            messages: [
                'name.required' => ':attribute không được bỏ trống.',
                'price.required' => ':attribute không được bỏ trống.',
            ],
            attributes: [
                'name' => 'Tên sản phẩm',
                'price' => 'Giá',
            ],
        );

        $product = new Product([
            'name' => $data['name'],
            'price' => $data['price'],
        ]);
        $product->save();

        flash('success', 'Tạo sản phẩm thành công!');
        return redirect(route('products.index'));
    }

    public function show(Request $request, int $id): Response
    {
        $product = Product::find($id);
        if ($product === null) {
            flash('error', 'Sản phẩm không tồn tại.');
            return redirect(route('products.index'));
        }
        return view('product.show', [
            'title' => 'Thông tin chi tiết',
            'product' => $product,
        ]);
    }

    public function update(Request $request, int $id): Response
    {
        $data = validate(
            data: $request->all(),
            rules: [
                'name' => 'required|min:3|max:50',
                'price' => 'required|numeric|min:1000|max:999999999',
            ],
            messages: [
                'name.required' => ':attribute không được bỏ trống.',
                'price.required' => ':attribute không được bỏ trống.',
            ],
            attributes: [
                'name' => 'Tên sản phẩm',
                'price' => 'Giá',
            ],
        );

        $product = Product::find($id);
        if ($product === null) {
            flash('error', 'Sản phẩm không tồn tại.');
            return redirect(route('products.index'));
        }
        $product->name = $data['name'];
        $product->price = $data['price'];
        $product->save();

        return redirect(route('products.index'));
    }

    public function destroy(Request $request, int $id): Response
    {
        $product = Product::find($id);
        if ($product === null) {
            flash('error', 'Sản phẩm không tồn tại.');
            return redirect(route('products.index'));
        }
        $product->delete();
        return redirect(route('products.index'));
    }

    public function sync(Request $request): Response
    {
        $response = Http::get('https://dummyjson.com/products?select=title,price&limit=200');

        if ($response->failed()) {
            flash('error', 'Không lấy được dữ liệu từ API');
            return redirect(route('login'));
        }

        $data = $response->json();

        $products = isset($data['products']) && is_array($data['products']) ? $data['products'] : [];

        if (count($products) > 0) {
            Product::truncate();
            foreach ($products as $product) {
                (new Product([
                    'name' => $product['title'],
                    'price' => $product['price'],
                ]))->save();
            }
        }

        return redirect(route('products.index'));
    }

}
