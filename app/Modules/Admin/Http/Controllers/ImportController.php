<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Admin\Import\RowImporter;
use App\Support\Admin\Import\TableImport;
use Florex\Admin\Http\Requests\ImportRequest;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

/**
 * Every list screen's import, once.
 *
 * Each screen registers its own route inside its own ability group in
 * `routes/admin.php`, naming its importer as a **route default** - so the
 * class comes from the route file, never from the request, and the import
 * carries the same `admin.can:` gate as the screen it belongs to.
 */
final class ImportController extends Controller
{
    public function __invoke(ImportRequest $request, TableImport $import): RedirectResponse
    {
        $importer = app($this->importerClass($request));

        $file = $request->spreadsheet();
        $result = $import->run($importer, (string) $file->getRealPath(), strtolower($file->getClientOriginalExtension()));

        if ($result->failed()) {
            $more = $result->errorCount > count($result->errors)
                ? [sprintf('...and %d more rows with problems.', $result->errorCount - count($result->errors))]
                : [];

            return back()->withErrors([
                'file' => ['Nothing was imported. Fix these rows and import the file again.', ...$result->errors, ...$more],
            ]);
        }

        return back()->with('status', sprintf(
            'Imported %d %s.',
            $result->saved,
            $result->saved === 1 ? 'row' : 'rows',
        ));
    }

    /**
     * @return class-string<RowImporter>
     */
    private function importerClass(ImportRequest $request): string
    {
        $class = $request->route()?->defaults['importer'] ?? null;

        if (! is_string($class) || ! is_subclass_of($class, RowImporter::class)) {
            throw new InvalidArgumentException('An import route must name a RowImporter as its `importer` default.');
        }

        return $class;
    }
}
