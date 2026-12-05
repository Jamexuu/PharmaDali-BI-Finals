<?php

namespace App\Traits;

trait NormalizesRequestInputs
{
    /**
     * Trim and uppercase the given input fields when present in the request.
     *
     * @param  list<string>  $fields
     */
    protected function normalizeUppercaseFields(array $fields): void
    {
        $normalized = [];

        foreach ($fields as $field) {
            if ($this->filled($field)) {
                $normalized[$field] = strtoupper(trim((string) $this->input($field)));
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
