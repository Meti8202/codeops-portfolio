<?php

namespace App\Console\Commands;

use App\Models\Dish;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneDishImageOrphans extends Command
{
    protected $signature = 'storage:prune-dish-image-orphans';

    protected $description = 'Delete dish image files that are not referenced by a dish';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $referenced = Dish::query()
            ->whereNotNull('image_path')
            ->pluck('image_path')
            ->all();
        $referenced = array_fill_keys($referenced, true);
        $deleted = 0;

        foreach ($disk->allFiles('dishes') as $path) {
            if (! isset($referenced[$path])) {
                $disk->delete($path);
                $deleted++;
            }
        }

        $this->info("Removed {$deleted} orphaned dish image(s).");

        return self::SUCCESS;
    }
}
