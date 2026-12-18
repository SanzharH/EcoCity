<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Изображения мероприятий (раздел 7.2): средствами GD из загруженного файла делаются
 * две версии 16:9 с обрезкой по центру — превью 400×225 и полноразмерная 1200×675 — в WebP.
 * Исходный файл не сохраняется, имя файла генерирует сервер.
 */
class EventImageService
{
    public const DIRECTORY = 'events';

    /** Суффикс в имени файла => [ширина, высота]. */
    public const SIZES = [
        '400' => [400, 225],
        '1200' => [1200, 675],
    ];

    private const QUALITY = 82;

    /** @return string базовое имя (без суффикса и расширения), сохраняется в events.image */
    public function store(UploadedFile $file): string
    {
        // Тип уже проверен по содержимому в Form Request; GD повторно разбирает файл как изображение
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source instanceof GdImage) {
            throw new RuntimeException('Не удалось прочитать изображение.');
        }

        $name = Str::lower((string) Str::ulid());
        $disk = Storage::disk('public');

        foreach (self::SIZES as $suffix => [$width, $height]) {
            $disk->put($this->path($name, $suffix), $this->render($source, $width, $height));
        }

        return $name;
    }

    public function delete(?string $name): void
    {
        if ($name === null) {
            return;
        }

        Storage::disk('public')->delete(array_map(
            fn (string $suffix) => $this->path($name, $suffix),
            array_keys(self::SIZES),
        ));
    }

    public function path(string $name, string $suffix): string
    {
        return self::DIRECTORY.'/'.$name.'-'.$suffix.'.webp';
    }

    /** Обрезка по центру до 16:9 и масштабирование до заданного размера; результат — WebP. */
    private function render(GdImage $source, int $width, int $height): string
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $ratio = $width / $height;

        if ($srcW / $srcH > $ratio) {
            // Слишком широкое — обрезаем по бокам
            $cropH = $srcH;
            $cropW = (int) round($srcH * $ratio);
        } else {
            // Слишком высокое — обрезаем сверху и снизу
            $cropW = $srcW;
            $cropH = (int) round($srcW / $ratio);
        }
        $srcX = intdiv($srcW - $cropW, 2);
        $srcY = intdiv($srcH - $cropH, 2);

        $target = imagecreatetruecolor($width, $height);
        // Прозрачность PNG/WebP сохраняется
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, $srcX, $srcY, $width, $height, $cropW, $cropH);

        ob_start();
        imagewebp($target, null, self::QUALITY);

        return (string) ob_get_clean();
    }
}
