<?php

namespace Tests\Feature;

use App\Traits\HandlesResponses;
use Illuminate\Http\RedirectResponse;
use Tests\TestCase;

class HandlesResponsesTest extends TestCase
{
    public function test_success_response_redirects_to_named_route_with_status_and_flash_data(): void
    {
        $helper = $this->makeTraitHelper();

        $response = $helper->callSuccess(
            message: 'Saved medicine.',
            route: 'inventory.index',
            flash: ['extra' => 'value'],
        );

        $this->assertSame(route('inventory.index'), $response->getTargetUrl());
        $this->assertSame('Saved medicine.', session('status'));
        $this->assertSame('value', session('extra'));
    }

    public function test_error_response_redirects_with_error_flash_and_error_bag(): void
    {
        $helper = $this->makeTraitHelper();

        $response = $helper->callError(
            message: 'Unable to process request.',
            errors: ['quantity' => 'Insufficient stock.'],
            route: 'inventory.index',
        );

        $this->assertSame(route('inventory.index'), $response->getTargetUrl());
        $this->assertSame('Unable to process request.', session('error'));
        $this->assertSame('Insufficient stock.', session('errors')->first('quantity'));
    }

    public function test_error_response_defaults_error_bag_to_message_when_errors_empty(): void
    {
        $helper = $this->makeTraitHelper();

        $response = $helper->callError(
            message: 'Something went wrong.',
            route: 'pos',
        );

        $this->assertSame(route('pos'), $response->getTargetUrl());
        $this->assertSame('Something went wrong.', session('error'));
        $this->assertSame('Something went wrong.', session('errors')->first('error'));
    }

    private function makeTraitHelper(): object
    {
        return new class
        {
            use HandlesResponses;

            /**
             * @param  array<string, mixed>  $flash
             */
            public function callSuccess(?string $message = null, ?string $route = null, array $flash = []): RedirectResponse
            {
                return $this->successResponse($message, $route, $flash);
            }

            /**
             * @param  array<string, string|list<string>>  $errors
             */
            public function callError(
                string $message = 'An error occurred. Please try again.',
                array $errors = [],
                ?string $route = null,
                string $errorKey = 'error',
            ): RedirectResponse {
                return $this->errorResponse($message, $errors, $route, $errorKey);
            }
        };
    }
}
