<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once HV_ROOT_DIR.'/../src/Image/Factory.php';

final class CCORFactoryTest extends TestCase
{
    /**
     * @dataProvider imageSources
     */
    public function testImageClassMapping(
        array $names,
        string $expected
    ): void {
        $image = [
            'uiLabels' => array_map(
                static fn($name) => ['name' => $name],
                $names
            )
        ];

        $class = Image_Factory::getImageClass($image);

        $this->assertSame($expected, $class);
        $this->assertTrue(class_exists($class));
    }

    public function imageSources(): array
    {
        return [
            'CCOR-1' => [
                ['GOES', 'CCOR-1', 'CCOR-1', 'white-light'],
                'Image_ImageType_CCORImage'
            ],
            'CCOR-2' => [
                ['SOLAR-1', 'CCOR-2', 'CCOR-2', 'white-light'],
                'Image_ImageType_CCORImage'
            ],
            'AIA' => [
                ['SDO', 'AIA', '304'],
                'Image_ImageType_AIAImage'
            ],
            'LASCO' => [
                ['SOHO', 'LASCO', 'C2', 'white-light'],
                'Image_ImageType_LASCOImage'
            ],
            'SPICE' => [
                ['SOLO', 'SPICE', 'intensity', '97.25'],
                'Image_ImageType_SPICEImage'
            ],
            'GONG' => [
                ['GONG', 'GONG', 'h-alpha', '6562'],
                'Image_ImageType_GONGImage'
            ],
            'SECCHI COR2' => [
                ['STEREO_A', 'SECCHI', 'COR2', 'white-light'],
                'Image_ImageType_CORImage'
            ]
        ];
    }
}
