<?php

namespace Database\Seeders;

use App\Modules\Constructions\Models\Construction;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Реальні фото проєктів, надані клієнтом одноразово в
 * public/assets/images/projects_new/{ЖК}/... (рендери + одне реальне фото
 * для Каховської). Для кожного проєкту кілька обраних кадрів ідуть на
 * перший екран (hero), решта файлів з тих самих тек — у галерею.
 *
 * Копіює обране у чисті ascii-шляхи public/assets/images/projects/{slug}/
 * {hero,gallery}/... (вихідні файли мають кирилицю, пробіли, дужки — не
 * годяться для прямих URL) і підключає до медіаколекцій.
 *
 * У наданих теках немає ЖК Ю. Шумського — його фото сідер не чіпає.
 */
class ProjectPhotosSeeder extends Seeder
{
    protected string $sourceRoot;

    public function run(): void
    {
        $this->sourceRoot = public_path('assets/images/projects_new');

        if (! is_dir($this->sourceRoot)) {
            $this->command?->warn('projects_new відсутня — фото проєктів не оновлено.');

            return;
        }

        foreach ($this->projects() as $slug => $config) {
            $this->importProject($slug, $config);
        }
    }

    /**
     * @return array<string, array{dirs: string[], hero: string[]}>
     */
    protected function projects(): array
    {
        return [
            'biography' => [
                'dirs' => ['Biography'],
                'hero' => ['001_BIRD1.jpg', '004_Main_2.jpg', '015_Banner_1.jpg'],
            ],
            'luxberry' => [
                'dirs' => ['Luxberry', 'Luxberry/Нові Luxberry'],
                'hero' => ['C7.jpg', 'photo_2026-07-02_16-25-21 (2).jpg'],
            ],
            'underhills' => [
                'dirs' => ['Under Hills'],
                'hero' => ['Cam25.2.jpg', 'Cam1.jpg'],
            ],
            'willbe' => [
                'dirs' => ['Willbe'],
                'hero' => ['Willbe_10_genplan.jpg', 'Willbe_01_facad.jpg'],
            ],
            'kakhovska' => [
                'dirs' => ['Kahovska'],
                'hero' => ['Каховська.png'],
            ],
        ];
    }

    protected function importProject(string $slug, array $config): void
    {
        $construction = Construction::query()->where('slug', $slug)->first();

        if (! $construction) {
            return;
        }

        $allFiles = [];

        foreach ($config['dirs'] as $dir) {
            $full = $this->sourceRoot . '/' . $dir;

            if (! is_dir($full)) {
                continue;
            }

            foreach (scandir($full) as $name) {
                if ($name === '.' || $name === '..') {
                    continue;
                }

                $path = $full . '/' . $name;

                if (is_file($path) && preg_match('/\.(jpe?g|png|webp)$/i', $name)) {
                    $allFiles[$name] = $path;
                }
            }
        }

        if (empty($allFiles)) {
            return;
        }

        $heroPaths = [];

        foreach ($config['hero'] as $name) {
            if (isset($allFiles[$name])) {
                $heroPaths[] = $allFiles[$name];
                unset($allFiles[$name]);
            }
        }

        ksort($allFiles, SORT_NATURAL | SORT_FLAG_CASE);
        $galleryPaths = array_values($allFiles);

        $heroDir = public_path("assets/images/projects/{$slug}/hero");
        $galleryDir = public_path("assets/images/projects/{$slug}/gallery");
        File::ensureDirectoryExists($heroDir);
        File::ensureDirectoryExists($galleryDir);

        $heroTargets = $this->copySequential($heroPaths, $heroDir, 'hero');
        $galleryTargets = $this->copySequential($galleryPaths, $galleryDir, 'photo');

        try {
            $construction->clearMediaCollection(MediaCollections::CONSTRUCTION_HERO);

            foreach ($heroTargets as $target) {
                $construction->addMedia($target)->preservingOriginal()->toMediaCollection(MediaCollections::CONSTRUCTION_HERO);
            }

            $construction->clearMediaCollection(MediaCollections::CONSTRUCTION_GALLERY);

            foreach ($galleryTargets as $target) {
                $construction->addMedia($target)->preservingOriginal()->toMediaCollection(MediaCollections::CONSTRUCTION_GALLERY);
            }
        } catch (\Throwable $e) {
            $this->command?->error("Не вдалося підключити фото для {$slug}: " . $e->getMessage());
        }
    }

    /**
     * @param  string[]  $sourcePaths
     * @return string[] шляхи скопійованих файлів
     */
    protected function copySequential(array $sourcePaths, string $targetDir, string $prefix): array
    {
        $targets = [];
        $i = 1;

        foreach ($sourcePaths as $source) {
            $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
            $target = "{$targetDir}/{$prefix}-{$i}.{$ext}";
            File::copy($source, $target);
            $targets[] = $target;
            $i++;
        }

        return $targets;
    }
}
