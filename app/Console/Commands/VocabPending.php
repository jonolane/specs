<?php

namespace App\Console\Commands;

use App\Models\Bottle;
use App\Models\Ingredient;
use App\Models\SpecIngredient;
use Illuminate\Console\Command;

/**
 * Lists unverified custom ingredients/bottles that users have added, with how many specs and how many
 * distinct people use each — so the most-worth-promoting ones surface first. Read-only.
 */
class VocabPending extends Command
{
    protected $signature = 'vocab:pending {--limit=50 : Max rows per section}';

    protected $description = 'Show unverified custom ingredients and bottles awaiting review, by usage.';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');

        $this->section('Ingredients', Ingredient::class, 'ingredient_id', $limit);
        $this->newLine();
        $this->section('Bottles', Bottle::class, 'bottle_id', $limit);

        $this->newLine();
        $this->line('Promote one with:  <info>php artisan vocab:verify "Name"</info>'
            .'  (add <info>--bottle</info> for a bottle)');
        $this->line('Fix a typo with:   <info>php artisan vocab:merge "Typo" "Canonical"</info>');

        return self::SUCCESS;
    }

    private function section(string $label, string $model, string $fk, int $limit): void
    {
        $uses = SpecIngredient::selectRaw("$fk as id, count(*) as specs")
            ->whereNotNull($fk)->groupBy($fk)->pluck('specs', 'id');

        $users = SpecIngredient::join('specs', 'specs.id', '=', 'spec_ingredients.spec_id')
            ->whereNotNull("spec_ingredients.$fk")
            ->selectRaw("spec_ingredients.$fk as id, count(distinct specs.user_id) as people")
            ->groupBy("spec_ingredients.$fk")->pluck('people', 'id');

        $pending = $model::where('verified', false)->get()
            ->map(fn ($m) => [
                'name' => $m->name,
                'specs' => (int) ($uses[$m->id] ?? 0),
                'people' => (int) ($users[$m->id] ?? 0),
            ])
            ->sortByDesc('specs')->take($limit)->values();

        $this->info("Pending {$label} ({$pending->count()})");

        if ($pending->isEmpty()) {
            $this->line('  — none —');

            return;
        }

        $this->table(
            ['Name', 'Specs', 'People'],
            $pending->map(fn ($r) => [$r['name'], $r['specs'], $r['people']])->all()
        );
    }
}
