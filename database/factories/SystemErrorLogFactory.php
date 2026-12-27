<?php

namespace Database\Factories;

use App\Models\SystemErrorLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemErrorLog>
 */
class SystemErrorLogFactory extends Factory
{
    protected $model = SystemErrorLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => 'error',
            'source' => 'exception',
            'message' => fake()->sentence(),
            'exception_class' => \RuntimeException::class,
            'file' => 'app/Services/Example.php',
            'line' => fake()->numberBetween(1, 200),
            'url' => fake()->url(),
            'http_method' => 'GET',
            'user_id' => User::factory(),
            'context' => ['sample' => true],
        ];
    }
}
