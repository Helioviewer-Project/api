<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Helioviewer\Api\Movie\FastMovie;

/**
 * FastMovie::layerRecipe(): every instrument Image_Factory can draw must also
 * resolve to a recipe, or FastMovie fails each frame with
 * "No image type for layer ...".
 */
final class FastMovieLayerRecipeTest extends TestCase
{
    private function layerRecipe(array $names): array
    {
        $movie  = (new ReflectionClass(FastMovie::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(FastMovie::class, 'layerRecipe');
        $method->setAccessible(true);
        $uiLabels = array_map(fn ($name) => ['label' => '', 'name' => $name], $names);
        return $method->invoke($movie, $uiLabels, '2026-12-01T00:00:00Z');
    }

    public static function ccorProvider(): array
    {
        return [
            'CCOR-2 on SOLAR-1' => [['SOLAR-1', 'CCOR-2', 'CCOR-2', 'white-light']],
            'CCOR-1 on GOES-19' => [['GOES-19', 'CCOR-1', 'CCOR-1', 'white-light']],
        ];
    }

    /** @dataProvider ccorProvider */
    public function testItShouldDrawCCORInGrayscale(array $names): void
    {
        $recipe = $this->layerRecipe($names);
        $this->assertFalse($recipe['colorTable']);
        $this->assertNull($recipe['mask']);
    }

    public function testItShouldRejectAnUnknownInstrument(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionCode(30);
        $this->layerRecipe(['NOPE', 'NOPE', 'NOPE']);
    }
}
