<?php declare(strict_types=1);
/**
 * @author Daniel Garcia-Briseno <daniel.garciabriseno@nasa.gov>
 */


use PHPUnit\Framework\TestCase;
use Helioviewer\Api\Sentry\Sentry;
use Helioviewer\Api\Sentry\ClientInterface as SentryClientInterface;

// File under test
include_once HV_ROOT_DIR.'/../src/Image/JPEG2000/JP2Image.php';
include_once HV_ROOT_DIR.'/../src/Helper/RegionOfInterest.php';

final class JP2ImageTest extends TestCase
{
    private const EUI = __DIR__ . '/test_data/solo_L3_eui-hrieuv174-image_20220401T103005920_V01.jp2';
    private const EUI_SIZE = 2048;

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/jp2image_'.uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') as $file) unlink($file);
        rmdir($this->dir);
        // Restore the disabled client tests/autoload.php sets up.
        Sentry::init(['enabled' => false]);
        Sentry::$contexts = [];
    }

	// Known answer test to confirm this function
	// detects the known resolution levels in certain files.
    public function test_getMaxReduction(): void
    {
		// file => Clevels
		$answers = array(
		    __DIR__ . '/test_data/solo_L3_eui-hrieuv174-image_20220401T103005920_V01.jp2' => 5,
			__DIR__ . '/test_data/2022_01_01__00_03_52_835__SDO_AIA_AIA_193.jp2' => 8
			);

		foreach ($answers as $file => $reduction) {
			// width, height, and scale are not used in this test.
			$jp2 = new Image_JPEG2000_JP2Image($file, 1024, 1024, 1);
			$result = $jp2->getMaxReduction();
			$this->assertEquals($result, $reduction);
		}
    }

    public function testSnapRegion(): void
    {
        $roi = ['left' => 737.81, 'top' => 1058.61, 'right' => 2298.2, 'bottom' => 2061.4];
        // Outward covers the float region.
        $this->assertSame(['top' => 1058, 'left' => 737, 'bottom' => 2062, 'right' => 2299],
            Image_JPEG2000_JP2Image::snapRegion($roi, 3040, 3072, 0));
        $this->assertSame(['top' => 1056, 'left' => 736, 'bottom' => 2064, 'right' => 2300],
            Image_JPEG2000_JP2Image::snapRegion($roi, 3040, 3072, 2));
        // Nearest rounds each edge to the 2^reduce grid.
        $this->assertSame(['top' => 1059, 'left' => 738, 'bottom' => 2061, 'right' => 2298],
            Image_JPEG2000_JP2Image::snapRegion($roi, 3040, 3072, 0, false));
        $this->assertSame(['top' => 1060, 'left' => 736, 'bottom' => 2060, 'right' => 2300],
            Image_JPEG2000_JP2Image::snapRegion($roi, 3040, 3072, 2, false));
        // An aligned region is unchanged by either mode at any lower reduce.
        $aligned = ['top' => 1056, 'left' => 736, 'bottom' => 2064, 'right' => 2300];
        foreach ([0, 1, 2] as $reduce) {
            $this->assertSame($aligned, Image_JPEG2000_JP2Image::snapRegion($aligned, 3040, 3072, $reduce));
            $this->assertSame($aligned, Image_JPEG2000_JP2Image::snapRegion($aligned, 3040, 3072, $reduce, false));
        }
        // Clamped to the image; a far edge stays at the image size even
        // when that size is not a multiple of 2^reduce.
        $this->assertSame(['top' => 0, 'left' => 0, 'bottom' => 3071, 'right' => 3041],
            Image_JPEG2000_JP2Image::snapRegion(['left' => -5, 'top' => -1, 'right' => 3041, 'bottom' => 3071], 3041, 3071, 2, false));
        // Never empty.
        $this->assertSame(['top' => 4, 'left' => 4, 'bottom' => 5, 'right' => 5],
            Image_JPEG2000_JP2Image::snapRegion(['left' => 4.4, 'top' => 4.4, 'right' => 4.6, 'bottom' => 4.6], 100, 100, 2, false));
    }

    public function testRegionString(): void
    {
        // From the kdu_expand v6.4.1 measurements: decodes exactly
        // (737,1058)-(2299,2062) of a 3040x3072 image.
        $this->assertSame('-region {0.34448242,0.24251645},{0.32674154,0.51373355}',
            Image_JPEG2000_JP2Image::regionString(
                ['left' => 737, 'top' => 1058, 'right' => 2299, 'bottom' => 2062], 3040, 3072));
        // The whole image never asks past its edge.
        $this->assertSame('-region {0.00012207,0.00012207},{0.99987793,0.99987793}',
            Image_JPEG2000_JP2Image::regionString(
                ['left' => 0, 'top' => 0, 'right' => 2048, 'bottom' => 2048], 2048, 2048));
    }

    /**
     * kdu_expand must decode exactly the requested integer region: the
     * expected size, and its first pixel at the full decode's
     * (left, top) / 2^reduce. A region decode is not bit-exact against the
     * full decode (about 1% of pixels differ by one level), so the origin is
     * located by the lowest mean absolute difference over an interior patch
     * among offsets within +-2 pixels.
     */
    public function testExtractRegionDecodesExactRegion(): void
    {
        $sentry = $this->createMock(SentryClientInterface::class);
        $sentry->expects($this->never())->method('message');
        Sentry::init(['enabled' => true, 'client' => $sentry]);

        $jp2 = new Image_JPEG2000_JP2Image(self::EUI, self::EUI_SIZE, self::EUI_SIZE, 1);
        // Odd start at reduce 0; aligned to 2 at reduce 1.
        $cases = [
            0 => ['left' => 737, 'top' => 1059, 'right' => 1500, 'bottom' => 1700],
            1 => ['left' => 736, 'top' => 1058, 'right' => 1500, 'bottom' => 1700],
        ];
        foreach ($cases as $reduce => $region) {
            $step = 1 << $reduce;
            $full = $this->dir."/full_r$reduce.pgm";
            $crop = $this->dir."/crop_r$reduce.pgm";
            $jp2->extractRegion($full, ['left' => 0, 'top' => 0, 'right' => self::EUI_SIZE, 'bottom' => self::EUI_SIZE], $reduce);
            $jp2->extractRegion($crop, $region, $reduce);

            $cropImage = new Imagick($crop);
            $this->assertSame((int) (ceil($region['right'] / $step) - ceil($region['left'] / $step)),
                $cropImage->getImageWidth(), "width at reduce $reduce");
            $this->assertSame((int) (ceil($region['bottom'] / $step) - ceil($region['top'] / $step)),
                $cropImage->getImageHeight(), "height at reduce $reduce");

            $scores = $this->originScores(new Imagick($full), $cropImage,
                intdiv($region['left'], $step), intdiv($region['top'], $step));
            asort($scores);
            $offsets = array_keys($scores);
            $this->assertSame('0,0', $offsets[0], "origin at reduce $reduce: ".json_encode(array_slice($scores, 0, 3)));
            $this->assertLessThan(0.2, $scores[$offsets[0]], "best match at reduce $reduce");
            $this->assertGreaterThan(1.0, $scores[$offsets[1]], "runner-up at reduce $reduce");
        }
    }

    /** Mean |crop - full| over crop rows/cols 2-50 with the crop at ($x+dx, $y+dy). */
    private function originScores(Imagick $full, Imagick $crop, int $x, int $y): array
    {
        $patch = $crop->exportImagePixels(2, 2, 48, 48, 'I', Imagick::PIXEL_CHAR);
        $scores = [];
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $window = $full->exportImagePixels($x + $dx + 2, $y + $dy + 2, 48, 48, 'I', Imagick::PIXEL_CHAR);
                $sum = 0;
                foreach ($patch as $i => $value) {
                    $sum += abs($value - $window[$i]);
                }
                $scores["$dx,$dy"] = $sum / count($patch);
            }
        }
        return $scores;
    }

    public function testVerifyExtractionReportsMismatchWithoutThrowing(): void
    {
        $contexts = [];
        $sentry = $this->createMock(SentryClientInterface::class);
        $sentry->method('setContext')->willReturnCallback(function ($name, $params) use (&$contexts) {
            $contexts[$name] = $params;
        });
        $sentry->expects($this->once())->method('message')
            ->with('kdu_expand decoded a different region than requested');
        Sentry::init(['enabled' => true, 'client' => $sentry]);

        $roi = new Helper_RegionOfInterest(-700, -650, -100, -150, 0.6);
        Image_JPEG2000_JP2Image::setClientRoiContext($roi);

        // A 10x10 image where the region asks for 20x30 at reduce 1.
        $output = $this->dir.'/wrong.pgm';
        $image = new Imagick();
        $image->newImage(10, 10, 'gray');
        $image->setImageFormat('pgm');
        $image->writeImage($output);
        $region = ['left' => 100, 'top' => 200, 'right' => 140, 'bottom' => 260];
        $regionString = Image_JPEG2000_JP2Image::regionString($region, 2048, 2048);

        $this->assertFalse(Image_JPEG2000_JP2Image::verifyExtraction(self::EUI, $output, $region, 1, $regionString));

        $this->assertSame([
            'jp2File' => self::EUI, 'left' => 100, 'top' => 200, 'right' => 140, 'bottom' => 260,
            'reduce' => 1, 'regionString' => $regionString,
            'expectedWidth' => 20, 'expectedHeight' => 30, 'actualWidth' => 10, 'actualHeight' => 10,
        ], $contexts['JP2 region extraction']);
        $this->assertEquals(-700, $contexts['Client region of interest']['x1']);
        $this->assertEquals(-650, $contexts['Client region of interest']['y1']);
        $this->assertEquals(-100, $contexts['Client region of interest']['x2']);
        $this->assertEquals(-150, $contexts['Client region of interest']['y2']);
        $this->assertEquals(0.6, $contexts['Client region of interest']['imageScale']);
        $this->assertEqualsWithDelta(1000, $contexts['Client region of interest']['pixelWidth'], 1e-9);
        $this->assertEqualsWithDelta(500 / 0.6, $contexts['Client region of interest']['pixelHeight'], 1e-9);
    }

    public function testVerifyExtractionNeverThrows(): void
    {
        // An unreadable output and a Sentry client that throws.
        $sentry = $this->createMock(SentryClientInterface::class);
        $sentry->method('setContext')->willThrowException(new RuntimeException('sentry down'));
        Sentry::init(['enabled' => true, 'client' => $sentry]);
        $region = ['left' => 0, 'top' => 0, 'right' => 10, 'bottom' => 10];
        $this->assertFalse(Image_JPEG2000_JP2Image::verifyExtraction(self::EUI, $this->dir.'/missing.pgm', $region, 0, ''));
        $output = $this->dir.'/wrong.pgm';
        $image = new Imagick();
        $image->newImage(3, 3, 'gray');
        $image->setImageFormat('pgm');
        $image->writeImage($output);
        $this->assertFalse(Image_JPEG2000_JP2Image::verifyExtraction(self::EUI, $output, $region, 0, ''));
        Image_JPEG2000_JP2Image::setClientRoiContext(new Helper_RegionOfInterest(0, 0, 10, 10, 1));
    }
}
