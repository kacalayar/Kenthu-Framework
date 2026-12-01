<?php

declare(strict_types=1);

namespace Tests;

use Kenthu\Validation\ValidationException;
use Kenthu\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidDataPasses(): void
    {
        $validated = Validator::validate(
            ['email' => 'dev@kenthu.test', 'age' => '25'],
            ['email' => 'required|email', 'age' => 'required|numeric']
        );

        $this->assertSame(['email' => 'dev@kenthu.test', 'age' => '25'], $validated);
    }

    public function testInvalidDataThrowsValidationException(): void
    {
        try {
            Validator::validate(['email' => 'not-an-email', 'name' => 'ab'], [
                'email' => 'required|email',
                'name' => 'required|min:3',
            ]);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('email', $errors);
            $this->assertArrayHasKey('name', $errors);
        }
    }
}
