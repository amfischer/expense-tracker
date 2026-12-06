<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\Receipt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_id' => Expense::factory(),
            'user_id'    => function (array $attr) {
                return Expense::find($attr['expense_id'])->user_id;
            },
            'filename'   => Str::random(40) . '.jpg',
            'mimetype'   => 'image/jpeg',
            'size'       => $this->faker->numberBetween(1024, 2048000),
        ];
    }
}
