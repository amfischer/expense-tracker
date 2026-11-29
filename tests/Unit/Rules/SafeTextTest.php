<?php

use App\Rules\SafeText;
use Illuminate\Support\Facades\Validator;

it('accepts letters, numbers, spaces, and allowed punctuation', function (string $value) {
    $validator = Validator::make(['name' => $value], ['name' => [new SafeText]]);

    expect($validator->passes())->toBeTrue();
})->with([
    'Disney+',
    'AT&T + Verizon',
    "Café O'Brien, Inc.",
    'Coca-Cola 2',
]);

it('rejects disallowed characters', function (string $value) {
    $validator = Validator::make(['name' => $value], ['name' => [new SafeText]]);

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->first('name'))
        ->toBe("The name field may only contain letters, numbers, spaces, and common punctuation (. & - , ' +).");
})->with([
    '<script>',
    'foo; bar',
    '50%',
    'a=b',
]);
