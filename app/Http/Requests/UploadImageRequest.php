<?php

/*
 * UploadImageRequest — the server-side rules for level 64 (validate type and size).
 * Flow: POST /api/uploads/validated → Laravel runs rules() BEFORE UploadController@storeValidated.
 * Invalid? Laravel answers 422 with {"errors": {"image": ["..."]}} and Vue shows them under the fields.
 * Three fields (image + title + category), so this is a FormRequest, not inline validation.
 *
 * The browser checks the same things first for a friendly, instant message — but the browser
 * check is only a courtesy. Anyone can skip it (curl, Postman, devtools), so THESE rules are
 * the real protection. "image" + "mimes" check the file's real contents, not just its name:
 * a text file renamed to photo.jpg is still refused.
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadImageRequest extends FormRequest
{
    // Who may send this request? Everyone (local lab, like levels 1–44).
    // In a real app this is where "only the owner may upload" would go, or a policy (level 51).
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // max = kilobytes: 2 MB
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'category' => ['required', 'in:banner,avatar,gallery'],
        ];
    }

    // Friendlier error texts than the defaults, so the 422 reads well in the demo.
    public function messages(): array
    {
        return [
            'image.required' => 'Please choose an image first.',
            'image.image' => 'That file is not an image.',
            'image.mimes' => 'Only JPG, PNG or WebP images are allowed.',
            'image.max' => 'The image may not be larger than 2 MB.',
            'title.required' => 'Please give the image a title.',
            'category.in' => 'Category must be banner, avatar or gallery.',
        ];
    }
}
