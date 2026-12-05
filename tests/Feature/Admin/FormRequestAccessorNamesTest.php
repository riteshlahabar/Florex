<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Http\FormRequest;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * No admin or API Form Request accessor may silently override something it
 * inherits.
 *
 * This is the phase 3 session's guard, lifted onto the directories it did not
 * cover: `Requests/Admin/` and the API-level `Requests/`. Theirs is scoped to
 * `Requests/Web/` on purpose, so a failure in one lane does not redden the
 * other's suite - which is why this is a copy rather than a widening.
 *
 * It exists because of a bug in this lane: the PIN-code form's accessor was
 * named `attributes()`, which is a FormRequest hook, and nothing complained.
 *
 * The collision has three shapes and only one of them is catchable here:
 *
 * 1. **Signature-incompatible - needs no guard.** `date()`, `json()`, `user()`,
 *    `input()`, `validated()`, `file()`, `cookie()`, `header()` take optional
 *    parameters, so an accessor of that name is a fatal error at class load.
 *    It cannot ship quietly, and reflection cannot catch it because reflecting
 *    the class is what triggers the load.
 * 2. **Signature-compatible - silent, and what the first test below is for.**
 *    Dozens of inherited methods take no arguments. The realistic one for this
 *    lane is `method()`: an accessor returning a chosen payment or dispatch
 *    method is signature-compatible with `Request::method()` and would replace
 *    the HTTP verb for every caller, middleware included. `keys()`, `path()`,
 *    `url()`, `host()`, `ip()`, `session()`, `secure()`, `segments()`,
 *    `toArray()`, `flush()` and `flash()` sit in the same position.
 * 3. **A documented hook used by accident** - `attributes()`. No fatal, and a
 *    name check cannot tell a misnamed accessor from a legitimate override, so
 *    the second test forbids the name outright in these directories.
 */
class FormRequestAccessorNamesTest extends TestCase
{
    /**
     * Methods a FormRequest subclass is supposed to override.
     *
     * `attributes` is deliberately absent. Allow-listing it is what let the
     * PIN-code bug through the phase 3 session's first draft, and these
     * requests state a message per field per rule rather than interpolating
     * `:attribute`, so none of them needs it.
     *
     * @var array<int, string>
     */
    private const HOOKS = [
        'rules',
        'messages',
        'authorize',
        'prepareForValidation',
        'passedValidation',
        'withValidator',
        'failedValidation',
        'failedAuthorization',
        'validationData',
        'after',
        'errorBag',
        'redirectTo',
        'stopOnFirstFailure',
    ];

    public function test_no_accessor_silently_overrides_a_no_argument_inherited_method(): void
    {
        $risky = $this->noArgumentInheritedMethods();
        $hooks = array_map('strtolower', self::HOOKS);
        $collisions = [];

        foreach ($this->formRequests() as $class) {
            foreach ($this->ownMethods($class) as $method) {
                $name = strtolower($method);

                if (! isset($risky[$name]) || in_array($name, $hooks, true)) {
                    continue;
                }

                $collisions[] = sprintf(
                    '%s::%s() silently overrides %s::%s()',
                    class_basename($class),
                    $method,
                    class_basename($risky[$name]),
                    $method,
                );
            }
        }

        $this->assertSame(
            [],
            $collisions,
            "A Form Request accessor overrides an inherited no-argument method.\n"
            ."Nothing errors: the accessor replaces the inherited behaviour for every\n"
            ."caller, middleware included. Rename the accessor.\n\n  "
            .implode("\n  ", $collisions)
        );
    }

    /**
     * No admin or API Form Request declares `attributes()`.
     *
     * The PIN-code form did, as a misnamed accessor returning the writable
     * columns. It is `pincodeAttributes()` now; this stops it coming back.
     */
    public function test_no_form_request_declares_attributes(): void
    {
        $declared = [];

        foreach ($this->formRequests() as $class) {
            if (in_array('attributes', array_map('strtolower', $this->ownMethods($class)), true)) {
                $declared[] = class_basename($class);
            }
        }

        $this->assertSame(
            [],
            $declared,
            "These Form Requests declare attributes(), which is a FormRequest hook:\n  "
            .implode("\n  ", $declared)
            ."\n\nIf it is an accessor, rename it. Overriding the hook silently breaks\n"
            .'every :attribute in a validation message.'
        );
    }

    /**
     * The guard is only as good as its discovery: a glob that stops matching
     * makes both tests above pass over an empty list. That is the closed-gate
     * failure in miniature, so the arrangement is asserted rather than assumed.
     */
    public function test_the_guard_actually_found_the_form_requests(): void
    {
        $classes = $this->formRequests();

        $this->assertGreaterThanOrEqual(
            10,
            count($classes),
            'Expected to discover the admin and API Form Requests; the glob has stopped matching.'
        );

        foreach ($classes as $class) {
            $this->assertTrue(
                is_subclass_of($class, FormRequest::class),
                "[{$class}] was discovered but is not a FormRequest."
            );
        }
    }

    /**
     * @return array<string, string>
     */
    private function noArgumentInheritedMethods(): array
    {
        $methods = [];

        foreach ((new ReflectionClass(FormRequest::class))->getMethods(
            ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED
        ) as $method) {
            if ($method->getNumberOfParameters() === 0) {
                $methods[strtolower($method->getName())] = $method->getDeclaringClass()->getName();
            }
        }

        return $methods;
    }

    /**
     * @param  class-string  $class
     * @return array<int, string>
     */
    private function ownMethods(string $class): array
    {
        $own = [];

        foreach ((new ReflectionClass($class))->getMethods() as $method) {
            if ($method->getDeclaringClass()->getName() === $class) {
                $own[] = $method->getName();
            }
        }

        return $own;
    }

    /**
     * Admin requests and the API-level ones. `Requests/Web/` is excluded: it is
     * the phase 3 session's lane and has its own copy of this guard.
     *
     * @return array<int, class-string>
     */
    private function formRequests(): array
    {
        $patterns = [
            'app/Modules/*/Http/Requests/Admin/*.php',
            'app/Modules/*/Http/Requests/*.php',
        ];

        $classes = [];

        foreach ($patterns as $pattern) {
            foreach (glob(base_path($pattern)) ?: [] as $file) {
                $source = (string) file_get_contents($file);

                if (! preg_match('/namespace\s+([^;]+);/', $source, $namespace)) {
                    continue;
                }

                $class = trim($namespace[1]).'\\'.basename($file, '.php');

                if (class_exists($class) && is_subclass_of($class, FormRequest::class)) {
                    $classes[$class] = $class;
                }
            }
        }

        return array_values($classes);
    }
}
