<?php

namespace Database\Seeders;

use App\Models\KeyLabel;
use App\Models\Keys;
use App\Models\Project;
use Illuminate\Database\Seeder;

class LabelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $projects = Project::all();

        foreach ($projects as $project) {
            $this->seedProjectLabels($project);
        }

        $this->command->info('Created sample labels and assigned them to keys.');
    }

    private function seedProjectLabels(Project $project): void
    {
        $labels = $this->getLabelsForProject($project->name);

        foreach ($labels as $labelData) {
            $label = KeyLabel::create([
                'project_id' => $project->id,
                'name' => $labelData['name'],
                'color' => $labelData['color'],
                'description' => $labelData['description'] ?? null,
            ]);

            // Assign labels to matching keys
            if (isset($labelData['key_patterns'])) {
                $keys = Keys::where('project_id', $project->id)
                    ->where(function ($query) use ($labelData) {
                        foreach ($labelData['key_patterns'] as $pattern) {
                            $query->orWhere('key', 'LIKE', $pattern);
                        }
                    })
                    ->get();

                $label->keys()->attach($keys->pluck('id'));
            }
        }
    }

    private function getLabelsForProject(string $projectName): array
    {
        $commonLabels = [
            [
                'name' => 'UI',
                'color' => '#3b82f6', // blue
                'description' => 'User interface elements',
                'key_patterns' => ['common.%', 'nav.%', 'cta.%'],
            ],
            [
                'name' => 'Errors',
                'color' => '#ef4444', // red
                'description' => 'Error messages and alerts',
                'key_patterns' => ['errors.%'],
            ],
            [
                'name' => 'Notifications',
                'color' => '#f59e0b', // amber
                'description' => 'Push notifications and alerts',
                'key_patterns' => ['notifications.%', 'push.%'],
            ],
        ];

        return match ($projectName) {
            'E-commerce Platform' => array_merge($commonLabels, [
                [
                    'name' => 'Checkout',
                    'color' => '#10b981', // emerald
                    'description' => 'Checkout flow strings',
                    'key_patterns' => ['checkout.%'],
                ],
                [
                    'name' => 'Cart',
                    'color' => '#8b5cf6', // violet
                    'description' => 'Shopping cart related',
                    'key_patterns' => ['cart.%'],
                ],
                [
                    'name' => 'Products',
                    'color' => '#06b6d4', // cyan
                    'description' => 'Product pages and listings',
                    'key_patterns' => ['product.%'],
                ],
            ]),
            'Mobile App' => array_merge($commonLabels, [
                [
                    'name' => 'Onboarding',
                    'color' => '#8b5cf6', // violet
                    'description' => 'Onboarding flow screens',
                    'key_patterns' => ['onboarding.%'],
                ],
                [
                    'name' => 'Settings',
                    'color' => '#6b7280', // gray
                    'description' => 'Settings and preferences',
                    'key_patterns' => ['settings.%'],
                ],
            ]),
            'Marketing Website' => array_merge($commonLabels, [
                [
                    'name' => 'Hero',
                    'color' => '#ec4899', // pink
                    'description' => 'Hero section content',
                    'key_patterns' => ['hero.%'],
                ],
                [
                    'name' => 'Footer',
                    'color' => '#6b7280', // gray
                    'description' => 'Footer content',
                    'key_patterns' => ['footer.%'],
                ],
                [
                    'name' => 'Contact',
                    'color' => '#14b8a6', // teal
                    'description' => 'Contact form and info',
                    'key_patterns' => ['contact.%'],
                ],
            ]),
            default => $commonLabels,
        };
    }
}
