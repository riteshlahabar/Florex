<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A spreadsheet uploaded to a list screen's import.
 *
 * Checked by **extension and by content type**: `mimes` alone trusts the
 * file's own bytes guessing, and `extensions` alone trusts the name. A
 * spreadsheet has to pass both, and the reader is then chosen from the
 * validated extension - never from anything the file claims about itself.
 */
class ImportRequest extends FormRequest
{
    public const MAX_KILOBYTES = 5120;

    public function authorize(): bool
    {
        // The route's own `admin.can:` middleware has already checked the
        // ability this screen needs; this only refuses a guest.
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required', 'file', 'max:'.self::MAX_KILOBYTES,
                'extensions:csv,xlsx,xls',
                'mimes:csv,txt,xlsx,xls,zip,bin',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a CSV, XLSX or XLS file to import.',
            'file.uploaded' => 'That file could not be uploaded - it is probably too large for the server. Split it into smaller parts and try again.',
            'file.max' => 'Import files can be up to 5 MB. Split a larger sheet into parts.',
            'file.extensions' => 'Import files must be CSV, XLSX or XLS.',
            'file.mimes' => 'That file is not a spreadsheet. Save it as CSV, XLSX or XLS.',
        ];
    }

    public function spreadsheet(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');

        return $file;
    }
}
