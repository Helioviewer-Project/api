<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4: */

use Helioviewer\Api\Sentry\Sentry;

/**
 * Image_JPEG2000_JP2Image class definition
 * JPEG 2000 Image class
 *
 * @category Image
 * @package  Helioviewer
 * @author   Jeff Stys <jeff.stys@nasa.gov>
 * @author   Keith Hughitt <keith.hughitt@nasa.gov>
 * @author   Serge Zahniy <serge.zahniy@nasa.gov>
 * @license  http://www.mozilla.org/MPL/MPL-1.1.html Mozilla Public License 1.1
 * @link     https://github.com/Helioviewer-Project
 *
 * @TODO: Extend Exception class to create more useful objects.
 * @TODO: Use different name for intermediate PNG than final version.
 * @TODO: Forward request to secondary server if it fails for a valid tile?
 * @TODO: build up a "process log" string for each tile process which can be
 *        output to the log in case of failure.
 */
class Image_JPEG2000_JP2Image {

    private $_file;
    private $_width;
    private $_height;
    private $_scale;
    private $_maxReduction;

    /**
     * Creates a new Image_JPEG2000_JP2Image instance
     *
     * @param string $file   Location of the JPEG 2000 image to work with
     * @param int    $width  JP2 image width
     * @param int    $height JP2 image height
     * @param float  $scale  JP2 image plate-scale
     */
    public function __construct($file, $width, $height, $scale) {
        $this->_file   = $file;
        $this->_width  = $width;
        $this->_height = $height;
        $this->_scale  = $scale;
        $this->_maxReduction = null;
    }

    /**
     * Returns the JPEG 2000 image path
     *
     * @return string image path
     */
    public function getFilePath() {
        return $this->_file;
    }

    /**
     * Returns the JPEG 2000 image's native plate-scale
     *
     * @return float image scale
     */
    public function getScale() {
        return $this->_scale;
    }

    /**
     * Returns the JPEG 2000 image's native width
     *
     * @return int image width
     */
    public function getWidth() {
        return $this->_width;
    }

    /**
     * Returns the JPEG 2000 image's native height
     *
     * @return int image height
     */
    public function getHeight() {
        return $this->_height;
    }

	/**
	 * Analyzes the image to get the number of DWT compression
	 * layers. This is the highest number that will succeed when
	 * kdu_expand is called.
	 */
	public function getMaxReduction() {
        if ($this->_maxReduction) {
            // return from cache. Else proceed.
            return $this->_maxReduction;
        }
		// Create a tmp file to use for kdu_expand output
		$tmpfile = tempnam('/tmp', 'kdu_');
		// Execute kdu_expand with -record to get kdu to write file metadata to a file
		// -no_decode skips actually decoding the image, drastically speeds up the command
		// for just getting the record information
        $cmd = HV_KDU_EXPAND . ' -no_decode -record ' . $tmpfile . ' -i '.$this->_file;
		exec(escapeshellcmd($cmd) . " 2>&1", $out, $ret);
		// $tmpfile should now contain some metadata that tells us the number of
		// layers included in the image.
		$metadata = file_get_contents($tmpfile);
		// Find Clevels in the output
		// preg_match returns 1 if the pattern matches. We expect to find it always.
		if (preg_match("/Clevels=(\d+)/", $metadata, $matches) != 1) {
			// If result is 0, that's bad, it means Clevels wasn't found.
			$msg = "Couldn't determine the number of DWT levels in " . $this->_file;
			// Above $msg is public, add extra internal data to the error log.
			error_log($msg . " tmpfile is $tmpfile");
			throw new Exception($msg, 14);
		}
		// Now that command was successful, delete the tmpfile
		// Don't delete it earlier so we can debug in case something goes wrong.
		unlink($tmpfile);

		// The result from preg_match is the number of levels and cache the result.
        $this->_maxReduction = $matches[1];
		return $matches[1];
	}

    /**
     * Extract a region using kdu_expand
     *
     * @param string $outputFile  Location to output file to.
     * @param array  $roi         An array representing the rectangular
     *                            region of interest (roi).
     * @param int    $scaleFactor Difference between the JP2's natural
     *                            resolution and the requested resolution, if
     *                            the requested resolution is less than the
     *                            natural one.
     *
     * @TODO: Should precision of -reduce be limited in same manner as
     *        region strings? (e.g. MDI @ zoom-level 9)
     *
     * @return String - outputFile of the expanded region
     */
    public function extractRegion($outputFile, $roi, $scaleFactor=0) {
        $dirname = dirname($outputFile);
        if (!file_exists($dirname)) {
            mkdir($dirname, 0755, true);
        }

        $cmd = HV_KDU_EXPAND . ' -i '.$this->_file.' -o '.$outputFile.' ';

        // Case 1: JP2 image resolution = desired resolution
        // Nothing special to do...

        // Case 2: JP2 image resolution > desired resolution (use -reduce)
        if ( $scaleFactor > 0 ) {
            $maxReduction = $this->getMaxReduction();
            // Make sure the image can be reduced to the desired scale.
            if ($maxReduction < $scaleFactor) {
                // Warn that someone is doing something wrong.
                error_log("Desired reduction is too high for " . $this->_file . " using $maxReduction instead.");
                $scaleFactor = $maxReduction;
            }

            $cmd .= '-reduce '.$scaleFactor.' ';
        }

        // Case 3: JP2 image resolution < desired resolution
        // Don't do anything...

        // Add desired region, snapped to the nearest whole native pixels
        // aligned to the final reduction so kdu_expand decodes exactly that
        // region. Callers that pre-snap (the WCS path) are unaffected: a
        // region aligned to 2^r stays aligned at any lower reduction, and
        // rounding an aligned value leaves it unchanged. Callers that pass
        // floats and place the result at those floats (tiles, legacy
        // screenshots) get the decode closest to what they place.
        $reduce = (int) $scaleFactor;
        $region = self::snapRegion($roi, $this->_width, $this->_height, $reduce, false);
        $regionString = self::regionString($region, $this->_width, $this->_height);
        $cmd .= $regionString;

        $attempts = 0;

        // Attempt JP2 extraction. If the command fails, retry up to two times
        while ( $attempts < 3 ) {
            // Execute the command
            $result = exec(escapeshellcmd($cmd) . " 2>&1", $out, $ret);

            // Succesfull conversions should have return code 0 and 6 lines
            // of output. If either of these conditions are not true the
            // process has likely failed
            if ( $ret == 0 && sizeof($out) <= 6 ) {
                self::verifyExtraction($this->_file, $outputFile, $region, $reduce, $regionString);
                return;
            }
            $attempts += 1;
            usleep(200000); // wait 0.2s
        }

        // If the extraction fails after three attempts, log error
        $msg = sprintf(
                'Error extracting JPEG 2000 subfield region!' .
                "\n\nCOMMAND:\n%s\n\nRETURN VALUE:%d\n\nOUTPUT:\n%s",
                escapeshellcmd($cmd),
                $ret,
                implode("\n", $out) );

        throw new Exception($msg, 14);
    }

    /**
     * Snaps a float native-pixel region to whole pixels aligned to 2^reduce,
     * clamped to the image.
     *
     * Aligning to 2^reduce makes the decoded raster's origin, at the reduced
     * resolution, exactly left/2^reduce and top/2^reduce, so callers can
     * place the decoded raster at these integers with no sub-pixel error.
     *
     * Outward (floor the start, ceil the end) always covers the requested
     * region; use it when the caller places the decoded raster at the
     * snapped integers. Nearest rounds each edge, keeping the decode
     * centred on a float region for callers that place it at the floats.
     *
     * @param array $roi     top/left/bottom/right in native pixels
     * @param int   $width   Native JP2 width
     * @param int   $height  Native JP2 height
     * @param int   $reduce  kdu_expand -reduce level the region is decoded at
     * @param bool  $outward True to snap outward, false for nearest
     *
     * @return array top/left/bottom/right as integers
     */
    public static function snapRegion(array $roi, int $width, int $height, int $reduce = 0, bool $outward = true): array {
        $step = 1 << max(0, $reduce);
        $start = $outward ? 'floor' : 'round';
        $end   = $outward ? 'ceil'  : 'round';
        $left   = (int) ($start($roi['left']  / $step) * $step);
        $top    = (int) ($start($roi['top']   / $step) * $step);
        // An edge at the image's far side stays there even when the image
        // size is not a multiple of 2^reduce.
        $right  = $roi['right']  >= $width  ? $width  : (int) ($end($roi['right']  / $step) * $step);
        $bottom = $roi['bottom'] >= $height ? $height : (int) ($end($roi['bottom'] / $step) * $step);
        $left   = max(0, min($left, $width - 1));
        $top    = max(0, min($top, $height - 1));
        return [
            'top'    => $top,
            'left'   => $left,
            'bottom' => max($top + 1, min($bottom, $height)),
            'right'  => max($left + 1, min($right, $width)),
        ];
    }

    /**
     * Builds the kdu_expand -region argument that decodes exactly the given
     * whole-pixel region, e.g. "-region {0.34448242,0.24251645},{...}".
     *
     * kdu_expand floors the start and decodes ceil(size) pixels from it
     * (measured on v6.4.1), so the start aims 1/4 pixel inside the first
     * pixel and the size is 1/4 pixel short: both stay well clear of the
     * pixel edges whatever the rounding of the fractions.
     *
     * @param array $px     Integer top/left/bottom/right (see snapRegion())
     * @param int   $width  Native JP2 width
     * @param int   $height Native JP2 height
     *
     * @return string A kdu_expand -region formatted sub-command.
     */
    public static function regionString(array $px, int $width, int $height): string {
        $w = $px['right'] - $px['left'];
        $h = $px['bottom'] - $px['top'];
        $top  = round(($px['top']  + 0.25) / $height, 8);
        $left = round(($px['left'] + 0.25) / $width, 8);
        $hgt  = min(round(($h - 0.25) / $height, 8), round(1 - $top, 8));
        $wid  = min(round(($w - 0.25) / $width, 8),  round(1 - $left, 8));
        return sprintf('-region {%.8f,%.8f},{%.8f,%.8f}', $top, $left, $hgt, $wid);
    }

    /**
     * Checks that kdu_expand decoded the size the region asks for at the
     * given reduction. A mismatch means the decoded raster is not where the
     * caller will place it, so it is reported to Sentry; the request still
     * carries on. Never throws.
     *
     * @param string $jp2File      JP2 that was decoded
     * @param string $outputFile   Decoded image
     * @param array  $region       Integer region that was requested
     * @param int    $reduce       -reduce level used
     * @param string $regionString -region argument that was sent
     *
     * @return bool True when the decoded size is the expected one
     */
    public static function verifyExtraction($jp2File, $outputFile, array $region, int $reduce, string $regionString): bool {
        try {
            $step = 1 << max(0, $reduce);
            $expectedWidth  = (int) ceil($region['right']  / $step) - (int) ceil($region['left'] / $step);
            $expectedHeight = (int) ceil($region['bottom'] / $step) - (int) ceil($region['top']  / $step);
            $image = new \Imagick();
            $image->pingImage($outputFile);
            $actualWidth  = $image->getImageWidth();
            $actualHeight = $image->getImageHeight();
            $image->clear();
            if ($actualWidth === $expectedWidth && $actualHeight === $expectedHeight) {
                return true;
            }
            Sentry::setContext('JP2 region extraction', [
                'jp2File'        => $jp2File,
                'left'           => $region['left'],
                'top'            => $region['top'],
                'right'          => $region['right'],
                'bottom'         => $region['bottom'],
                'reduce'         => $reduce,
                'regionString'   => $regionString,
                'expectedWidth'  => $expectedWidth,
                'expectedHeight' => $expectedHeight,
                'actualWidth'    => $actualWidth,
                'actualHeight'   => $actualHeight,
            ]);
            Sentry::message('kdu_expand decoded a different region than requested');
        } catch (\Throwable $e) {
            error_log('verifyExtraction failed: ' . $e->getMessage());
        }
        return false;
    }

    /**
     * Records the client's viewport so a later extraction mismatch report
     * (see verifyExtraction()) says which request produced it. Never throws.
     *
     * @param Helper_RegionOfInterest $roi Requested viewport
     *
     * @return void
     */
    public static function setClientRoiContext($roi): void {
        try {
            Sentry::setContext('Client region of interest', [
                'x1'          => $roi->left(),
                'y1'          => $roi->top(),
                'x2'          => $roi->right(),
                'y2'          => $roi->bottom(),
                'imageScale'  => $roi->imageScale(),
                'pixelWidth'  => $roi->getPixelWidth(),
                'pixelHeight' => $roi->getPixelHeight(),
            ]);
        } catch (\Throwable $e) {
            error_log('setClientRoiContext failed: ' . $e->getMessage());
        }
    }
}
?>
