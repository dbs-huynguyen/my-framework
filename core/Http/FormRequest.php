<?php

namespace Core\Http;

use Core\Validation\Validator;
use Core\Validation\ValidationException;
use RuntimeException;

abstract class FormRequest extends Request
{
    /**
     * Tạo FormRequest từ Request hiện tại
     */
    public static function createFrom(Request $request): static
    {
        $form = new static(
            query: $request->query,
            request: $request->request,
            server: $request->server,
            cookies: $request->cookies,
            files: $request->files,
            content: $request->content,
        );

        return $form;
    }


    /**
     * Rules cần override ở class con
     */
    abstract public function rules(): array;

    /**
     * Custom messages (tùy chọn)
     */
    public function messages(): array
    {
        return [];
    }

    /**
     * Tùy chỉnh tên hiển thị của field (dùng cho :attribute)
     */
    public function attributes(): array
    {
        return [];
    }

    /**
     * Authorize (mặc định cho phép)
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate và trả về dữ liệu đã sạch
     * Tự động throw ValidationException nếu fail
     */
    public function validate(): array
    {
        if (!$this->authorize()) {
            throw new RuntimeException('This action is unauthorized.', 403);
        }

        $validator = Validator::make(
            $this->all(),
            $this->rules(),
            $this->messages(),
            $this->attributes(),
        );

        return $validator->validated();
    }

    public function validated(): array
    {
        return $this->validate();
    }

}
