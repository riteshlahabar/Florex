<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Http\FormRequest;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * No Form Request accessor may share a name with a method it inherits.
 *
 * The collision has two flavours and only one of them is testable. Saying
 * which is which is the point of this docblock, because the first draft of
 * this suite claimed to catch both and caught neither.
 *
 * **Signature-incompatible - needs no guard.** `date()`, `json()`, `user()`,
 * `input()`, `validated()`, `file()`, `cookie()`, `header()` all take optional
 * parameters, so an accessor of the same name is a fatal error at **class
 * load**. It cannot be shipped quietly: the process dies naming the file and
 * line. A reflection test cannot catch it either - reflecting the class is
 * what triggers the load - and attempting to simply kills the test run.
 * Verified: adding `json(): string` to a Form Request ends the suite with
 * "Premature end of PHP process", not a failed assertion.
 *
 * **Signature-compatible - silent, and what this suite is for.** Dozens of
 * inherited methods take no arguments, so an accessor with the same name and a
 * string or array return overrides them cleanly and nothing complains. The
 * realistic one is `method()`: an accessor returning the chosen payment method
 * is signature-compatible with `Request::method()`, so it would silently
 * replace the HTTP verb for every caller, middleware included. `keys()`,
 * `path()`, `url()`, `host()`, `ip()`, `session()`, `secure()`, `segments()`,
 * `toArray()`, `flush()` and `flash()` are all in the same position.
 *
 * `attributes()` is a third case, and the one Phase 4 actually hit. It is a
 * documented FormRequest hook - the custom validation attribute names - so a
 * name check cannot flag it and nothing fatals; overriding it with an accessor
 * just silently breaks every message using `:attribute`. It gets its own test
 * below, as a convention rather than a collision.
 */
class FormRequestAccessorNamesTest extends TestCase
{
    /**
     * Methods a FormRequest subclass is supposed to override.
     *
     * `attributes` is deliberately **absent**, though it is a real hook. It is
     * also a no-argument inherited method, so leaving it out means the
     * collision test below flags it too - two guards on the one case this
     * project has actually been bitten by, instead of one. Listing it here
     * would make the collision test permit the exact known defect, which is
     * the hole the first draft of this suite had.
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

    /**
     * Requests are discovered by glob, so one added later is covered without
     * anyone remembering to add it - the same reason `RouteSmokeTest`
     * enumerates the router rather than listing routes. The cost of globbing
     * is that a glob which stops matching makes this pass over an empty list,
     * which is what the discovery test below exists to catch.
     */
    public function test_no_accessor_silently_overrides_a_no_argument_inherited_method(): void
    {
        $risky = $this->noArgumentInheritedMethods();
        $hooks = array_map('strtolower', self::HOOKS);
        $collisions = [];

        foreach ($this->webFormRequests() as $class) {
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
            ."Nothing will error: the accessor simply replaces the inherited behaviour\n"
            ."for every caller, middleware included. Rename the accessor.\n\n  "
            .implode("\n  ", $collisions)
        );
    }

    /**
     * No storefront Form Request declares `attributes()`.
     *
     * A convention, not a collision check. These requests state a message per
     * field per rule in `messages()` and never interpolate `:attribute`, so
     * there is no reason for any of them to declare `attributes()` - and the
     * one reason it would appear is an accessor misnamed, which is precisely
     * the Phase 4 PIN-code bug. That override does not fatal and a name check
     * cannot distinguish it from a legitimate one, so the project forbids the
     * name here instead.
     *
     * If a storefront form ever genuinely needs attribute labels, this test is
     * the right thing to change - deliberately, with the accessor-collision
     * risk in mind.
     */
    public function test_no_storefront_form_request_declares_attributes(): void
    {
        $declared = [];

        foreach ($this->webFormRequests() as $class) {
            if (in_array('attributes', array_map('strtolower', $this->ownMethods($class)), true)) {
                $declared[] = class_basename($class);
            }
        }

        $this->assertSame(
            [],
            $declared,
            "These Form Requests declare attributes(), which is a FormRequest hook:\n  "
            .implode("\n  ", $declared)
            ."\n\nIf it is an accessor, rename it - overriding the hook silently breaks\n"
            ."every :attribute in a validation message. If the labels are genuinely\n"
            .'wanted, change this test deliberately.'
        );
    }

    /**
     * The guard is only as good as its discovery: a glob that stops matching
     * makes both tests above pass over an empty list. That is the closed-gate
     * failure in miniature, so the arrangement is asserted rather than assumed.
     */
    public function test_the_guard_actually_found_the_web_form_requests(): void
    {
        $classes = $this->webFormRequests();

        $this->assertGreaterThanOrEqual(
            8,
            count($classes),
            'Expected to discover the storefront Form Requests; the glob has stopped matching.'
        );

        foreach ($classes as $class) {
            $this->assertTrue(
                is_subclass_of($class, FormRequest::class),
                "[{$class}] was discovered but is not a FormRequest."
            );
            $this->assertNotSame(
                [],
                $this->ownMethods($class),
                "[{$class}] declares no methods of its own, which cannot be right."
            );
        }
    }

    /**
     * Inherited methods that take no arguments, mapped to their declaring
     * class. These are the ones an accessor can override without erroring.
     *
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
     * Methods declared on the class itself, ignoring everything inherited.
     *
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
     * @return array<int, class-string>
     */
    private function webFormRequests(): array
    {
        $classes = [];

        foreach (glob(base_path('app/Modules/*/Http/Requests/Web/*.php')) ?: [] as $file) {
            $source = (string) file_get_contents($file);

            if (preg_match('/^namespace (.+);$/m', $source, $matches) !== 1) {
                continue;
            }

            /** @var class-string $class */
            $class = $matches[1].'\\'.basename($file, '.php');

            if (class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
