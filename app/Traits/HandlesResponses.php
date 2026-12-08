<?php

namespace App\Traits;

use Illuminate\Http\RedirectResponse;

trait HandlesResponses
{
    /**
     * Redirect with a success flash message and optional extra flash payload.
     *
     * @param  array<string, mixed>  $flash
     */
    protected function successResponse(
        ?string $message = null,
        ?string $route = null,
        array $flash = [],
    ): RedirectResponse {
        $redirect = $route !== null ? to_route($route) : back();

        if ($message !== null && $message !== '') {
            $redirect->with('status', $message);
        }

        foreach ($flash as $key => $value) {
            $redirect->with($key, $value);
        }

        return $redirect;
    }

    /**
     * Redirect with an error flash message and validation error bag entry.
     *
     * @param  array<string, string|list<string>>  $errors
     */
    protected function errorResponse(
        string $message = 'An error occurred. Please try again.',
        array $errors = [],
        ?string $route = null,
        string $errorKey = 'error',
    ): RedirectResponse {
        $redirect = $route !== null ? to_route($route) : back();

        $bagErrors = $errors !== [] ? $errors : [$errorKey => $message];

        return $redirect
            ->withErrors($bagErrors)
            ->with('error', $message);
    }
}
