<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BookIssueFactory extends Factory
{
    protected $model = \App\Models\book_issue::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'issue_date' => now()->subDays(3),
            'return_date' => now()->addDays(17),
            'issue_status' => 'N',
        ];
    }
}
