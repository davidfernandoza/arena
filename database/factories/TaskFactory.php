<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_project' => Project::factory(),
            'id_status' => fn (array $attributes) => Status::create([
                'id_project' => $attributes['id_project'],
                'name' => 'Por hacer',
                'position' => 0,
            ])->id,
            'name' => 'Tarea '.fake()->unique()->numberBetween(1, 99999),
        ];
    }
}
