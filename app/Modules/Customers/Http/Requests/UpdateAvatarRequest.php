<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use App\Support\Images\ImageStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A new profile photo: one image, JPG, PNG or WebP, under 2 MB.
 *
 * The rules and messages are ImageStore's, so the photo is held to the same
 * limits as every other upload in FLOREX.
 */
class UpdateAvatarRequest extends FormRequest
{
    /**
     * The route is behind auth:sanctum and a customer only ever changes their
     * own photo - the controller reads the authenticated user, never an id.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'photo' => ImageStore::rules(required: true),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ImageStore::messages('photo', 'Profile photo');
    }

    public function photo(): UploadedFile
    {
        /** @var UploadedFile $photo */
        $photo = $this->file('photo');

        return $photo;
    }
}
