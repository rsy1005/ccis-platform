<?php

namespace App\Http\Requests\Upload;

use App\Http\Requests\BaseRequest;

/**
 * 证件图片上传参数（配合接口文档 01 §4.4.4：imageUrl 取自文件上传接口）。
 *
 * 类型白名单取 project.upload.image_extensions；大小上限取
 * project.upload.max_size_mb（.env UPLOAD_MAX_SIZE_MB，默认 20MB）。
 */
class IdCardImageUploadRequest extends BaseRequest
{
    public function rules(): array
    {
        $maxKilobytes = (int) config('project.upload.max_size_mb', 20) * 1024;
        $mimes = implode(',', (array) config('project.upload.image_extensions', ['jpg', 'jpeg', 'png']));

        return [
            'file' => ['required', 'file', 'image', 'mimes:'.$mimes, 'max:'.$maxKilobytes],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => '请选择要上传的证件图片',
            'file.file' => '上传内容必须是文件',
            'file.image' => '证件图片格式不正确',
            'file.mimes' => '证件图片仅支持：'.implode('/', (array) config('project.upload.image_extensions', ['jpg', 'jpeg', 'png'])),
            'file.max' => '证件图片不能超过 '.config('project.upload.max_size_mb', 20).'MB',
        ];
    }
}
