<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeOldInput
{
    /**
     * Fields that legitimately hold an array of scalars (checkbox groups).
     * Every other array value in flashed old input comes from a tampered or
     * malformed submission (e.g. first_name[]=x) and would crash Blade's
     * {{ old(...) }} output with a TypeError, masking the validation errors.
     */
    private const ARRAY_FIELDS = ['document_type_ids'];

    public function handle(Request $request, Closure $next): Response
    {
        $oldInput = $request->session()->get('_old_input');

        if (is_array($oldInput)) {
            $request->session()->put('_old_input', $this->clean($oldInput));
        }

        return $next($request);
    }

    private function clean(array $input): array
    {
        foreach ($input as $key => $value) {
            if (in_array($key, self::ARRAY_FIELDS, true)) {
                $input[$key] = is_array($value)
                    ? array_values(array_filter($value, fn ($item) => is_scalar($item) || $item === null))
                    : $value;
                continue;
            }

            if (is_array($value)) {
                $input[$key] = '';
            }
        }

        return $input;
    }
}
