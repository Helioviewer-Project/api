<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4: */
/**
 * Image_SubFieldImage class definition
 * Represents a JPEG 2000 sub-field image.
 *
 * The SubFieldImage class provides functionality for outputting a sub-section
 * of a JPEG 2000 image (possibly the entire image) in a common format such as
 * JPEG or PNG. Color tables and alpha masks can also be applied at this level.
 *
 * @TODO Switch to using a single "optional" array passed to initialize for
 *       color table, padding, etc?
 *
 * @category Image
 * @package  Helioviewer
 * @author   Jeff Stys <jeff.stys@nasa.gov>
 * @author   Keith Hughitt <keith.hughitt@nasa.gov>
 * @author   Jaclyn Beck <jaclyn.r.beck@gmail.com>
 * @author   Serge Zahniy <serge.zahniy@nasa.gov>
 * @license  http://www.mozilla.org/MPL/MPL-1.1.html Mozilla Public License 1.1
 * @link     https://github.com/Helioviewer-Project
 */

class Image_SubFieldImage {

    protected $jp2;
    protected $image;
    protected $outputFile;
    protected $roi;
    protected $imageSubRegion;
    protected $desiredScale;
    protected $desiredToActual;
    protected $scaleFactor;
    protected $subfieldWidth;
    protected $subfieldHeight;
    protected $subfieldRelWidth;
    protected $subfieldRelHeight;
    protected $jp2Width;
    protected $jp2Height;
    protected $jp2RelWidth;
    protected $jp2RelHeight;
    protected $offsetX;
    protected $offsetY;
    protected $options;
    protected $originalOffsetX;
    protected $originalOffsetY;
    protected $followViewport;
    protected $colorTable;
    protected $brightnessScalar;
    protected $imageOptions;
    protected $reduce;
    protected $padding;
    protected $affine;
    protected $blank = false;

    /**
     * Creates an Image_SubFieldImage instance
     *
     * @param string $jp2          Original JP2 image from which the subfield
     *                             should be derrived
     * @param array  $roi          Subfield region of interest
     * @param string $outputFile   Location to output the subfield image to
     * @param float  $offsetX      Offset of the center of the sun from the
     *                             center of the image on the x-axis
     * @param float  $offsetY      Offset of the center of the sun from the
     *                             center of the image on the y-axis
     *
     * @TODO: Add optional parameter "noResize" or something similar to allow
     *        return images which represent the same region, but may be at a
     *        different scale (e.g. tiles). The normal case (for movies, etc)
     *        would be to resize to the requested scale on the server-side.
     *
     * @TODO: Rename "jp2scale" syntax to "nativeImageScale" to get away from
     *        JP2-specific terminology
     *        ("desiredScale" -> "desiredImageScale" or "requestedImageScale")
     */
    public function __construct($jp2, $roi, $outputFile, $offsetX, $offsetY, $options) {

        $this->outputFile  = $outputFile;
        $this->jp2         = $jp2;
        $this->roi         = $roi;

        // Default settings
        $defaults = array(
            'bitdepth'    => 8,
            'compress'    => true,
            'interlace'   => true,
            'opacity'     => 100,
            'rescale'     => IMagick::FILTER_TRIANGLE,
            'movie'       => false,
            'size'        => 0,
            'originalOffsetX' => 0,
            'originalOffsetY' => 0,
            'followViewport' => false
        );

        $this->imageOptions = array_replace($defaults, $options);

        // Source image dimensions
        $jp2Width  = $jp2->getWidth();
        $jp2Height = $jp2->getHeight();
        $jp2Scale  = $jp2->getScale();

        // Desired image scale (normalized to 1au)
        $this->desiredScale    = $roi->imageScale();

        $this->desiredToActual = $this->desiredScale / $jp2->getScale();
        $this->scaleFactor     = log($this->desiredToActual, 2);
		// Make sure result >= 0 with max.
		// Make sure result <= maxReduction with min.
        $this->reduce          = min(max(0, floor($this->scaleFactor)), $jp2->getMaxReduction());

        $this->affine = null;
        $wcsHeader = $this->shouldUseWcsAffine($this->imageOptions, $jp2);

        if ($wcsHeader !== null) {
            $cd = $wcsHeader->getCDMatrix();
            $sun = $wcsHeader->getRefPixelCoords();

            // Use the same 1 AU normalization as the tile metadata. The
            // stored scalar scale is |CDELT1| * DSUN/AU, not a second WCS
            // transform.
            $factor = $jp2Scale / $wcsHeader->getImagePlateScale() / $roi->imageScale();
            $a = $cd[0][0] * $factor;
            $b = -$cd[1][0] * $factor;
            $c = -$cd[0][1] * $factor;
            $d = $cd[1][1] * $factor;
            $shift = $this->imageOptions['wcsViewportOffset'] ?? array(0, 0);

            // The canonical tile grid uses refPixelX and height-refPixelY.
            // Conjugating CD by the Y flip converts FITS Y-up to raster
            // Y-down. Keep this origin convention identical to the
            // interactive tile grid; neither CROTA nor another rotation is
            // applied after this affine.
            $tx = -$a * $sun[0] - $c * ($jp2Height - $sun[1])
                - $roi->left() / $roi->imageScale() - $shift[0];
            $ty = -$b * $sun[0] - $d * ($jp2Height - $sun[1])
                - $roi->top() / $roi->imageScale() - $shift[1];

            try {
                $this->computeAffineSubRegion($jp2Width, $jp2Height, $a, $b, $c, $d, $tx, $ty);
            } catch (RegionOutsideRasterException $e) {
                // The requested viewport doesn't overlap this raster at all.
                // Treat it like a blank/empty layer instead of aborting.
                $this->blank = true;
                $this->imageSubRegion = array(
                    'top'    => 0,
                    'left'   => 0,
                    'bottom' => 0,
                    'right'  => 0
                );
            }
        } else {
            // Convert region of interest from arc-seconds to pixels
            $this->imageSubRegion = $roi->getImageSubRegion($jp2Width, $jp2Height, $jp2Scale, $offsetX, $offsetY);
        }

        $this->subfieldWidth   = $this->imageSubRegion['right'] - $this->imageSubRegion['left'];
        $this->subfieldHeight  = $this->imageSubRegion['bottom'] - $this->imageSubRegion['top'];

        $this->subfieldRelWidth  = $this->subfieldWidth / $this->desiredToActual;
        $this->subfieldRelHeight = $this->subfieldHeight / $this->desiredToActual;

        $this->jp2RelWidth  = $jp2Width  / $this->desiredToActual;
        $this->jp2RelHeight = $jp2Height / $this->desiredToActual;

        $this->offsetX = $offsetX;
        $this->offsetY = $offsetY;
        $this->originalOffsetX = $this->imageOptions['originalOffsetX'];
        $this->originalOffsetY = $this->imageOptions['originalOffsetY'];
        $this->followViewport  = $this->imageOptions['followViewport'];
    }

    /**
     * Determines whether this image should be rendered through the
     * WCS-affine (PC/CD matrix) path instead of the scalar crop/scale path.
     *
     * Only screenshot/movie-frame composites set 'compositeWCS', so tiles
     * are never affected. The JP2 header must also carry usable WCS data.
     *
     * @param array $options Image options
     * @param Object $jp2    JP2 image object
     *
     * @return Image_JPEG2000_JP2ImageXMLBox|null The parsed header if the
     *         affine path should be used, otherwise null
     */
    protected function shouldUseWcsAffine($options, $jp2) {
        if (empty($options['compositeWCS'])) {
            return null;
        }

        require_once HV_ROOT_DIR.'/../src/Image/JPEG2000/JP2ImageXMLBox.php';
        $header = new Image_JPEG2000_JP2ImageXMLBox($jp2->getFilePath());

        if (!$header->hasUsableWCS()) {
            return null;
        }

        return $header;
    }

    /**
     * Computes the native-JP2 crop region and the affine matrix used to
     * render it into the requested viewport.
     *
     * Bounding box is computed with the crop-origin-0 affine, then the
     * affine is adjusted for the chosen crop origin and reduce level.
     *
     * @param int   $jp2Width  Native JP2 image width in pixels
     * @param int   $jp2Height Native JP2 image height in pixels
     * @param float $a         Affine matrix element
     * @param float $b         Affine matrix element
     * @param float $c         Affine matrix element
     * @param float $d         Affine matrix element
     * @param float $tx        Affine x translation
     * @param float $ty        Affine y translation
     *
     * @throws RegionOutsideRasterException If the viewport doesn't overlap
     *         this raster at all
     *
     * @return void
     */
    protected function computeAffineSubRegion($jp2Width, $jp2Height, $a, $b, $c, $d, $tx, $ty) {
        $region = $this->roi->getImageSubRegionForAffine(
            $jp2Width, $jp2Height, $a, $b, $c, $d, $tx, $ty
        );

        // Snap the crop outward to whole native pixels aligned to 2^reduce.
        // extractRegion() sends kdu_expand exactly this integer region, so
        // the decoded raster's first pixel is native (left, top), which at
        // this reduction is reduced pixel (left, top) / 2^reduce with no
        // remainder. The affine's translation uses the same integers, so it
        // matches the decoded raster's origin exactly.
        $this->imageSubRegion = Image_JPEG2000_JP2Image::snapRegion(
            $region, (int) $jp2Width, (int) $jp2Height, (int) $this->reduce
        );

        $scale    = pow(2, $this->reduce);
        $cropLeft = $this->imageSubRegion['left'];
        $cropTop  = $this->imageSubRegion['top'];

        $this->affine = array(
            $a * $scale,
            $b * $scale,
            $c * $scale,
            $d * $scale,
            $a * $cropLeft + $c * $cropTop + $tx,
            $b * $cropLeft + $d * $cropTop + $ty
        );
    }

    /**
     * Hook for subclasses to adjust the colorspace of the raw extracted
     * raster right after it is loaded. Default is a no-op.
     *
     * @param Object &$imagickImage An initialized Imagick object
     *
     * @return void
     */
    protected function prepareColorspace(&$imagickImage) {
    }

    /**
     * Sets parameters (gravity and size) for any padding which should be
     * applied to extracted subfield image
     *
     * @param array $padding An associative array containing the width,
     *                       height, and gravity values to use during padding.
     *
     * @return void
     */
    public function setPadding($padding) {
        $this->padding = $padding;
        // Allow browser to rescale tiles which are not larger than the
        // requested size
        /*if (!($padding && ($padding['width'] > $this->width))) {
            $this->setSkipResize(true);
        }*/
    }

    /**
     * Saves the new filepath
     *
     * @param string $filepath The new file path to the image
     *
     * @return void
     */
    public function setNewFilePath($filepath) {
        $this->outputFile = $filepath;
    }

    /**
     * Gets the SubfieldImage's output file
     *
     * @return string outputFile
     */
    public function outputFile() {
        return $this->outputFile;
    }

    /**
     * Getters that are needed for determining padding, as they must be
     * accessed from Tile or ImageLayer classes.
     *
     * @return int jp2RelWidth
     */
    public function jp2RelWidth() {
        return $this->jp2RelWidth;
    }

    /**
     * Gets the jp2 image's relative height
     *
     * @return int jp2RelHeight
     */
    public function jp2RelHeight() {
        return $this->jp2RelHeight;
    }

    /**
     * Gets the extracted image's relative width
     *
     * @return int subfieldRelWidth
     */
    public function subfieldRelWidth() {
        return $this->subfieldRelWidth;
    }

    /**
     * Gets the extracted image's relative height
     *
     * @return int subfieldRelHeight
     */
    public function subfieldRelHeight() {
        return $this->subfieldRelHeight;
    }

    /**
     * Builds a transparent placeholder image sized to the ROI, used when
     * the requested viewport doesn't overlap this raster at all.
     *
     * @return void
     */
    protected function buildTransparentImage() {
        $blankImage = new Imagick();
        $blankImage->newImage(
            round($this->roi->getPixelWidth()),
            round($this->roi->getPixelHeight()),
            new ImagickPixel('transparent')
        );
        $blankImage->setImageFormat('PNG');
        $this->setAlphaChannel($blankImage);
        $this->compressImage($blankImage);
        $this->image = $blankImage;
    }

    /**
     * Builds the requested subfield image.
     *
     * Normalizing request & native image scales:
     *
     * When comparing the requested or "desired" image scale for the subfield
     * image to the native or "actual" image scale of the source image, it is
     * convenient to create a variable called "desiredToActual" which
     * represents the ratio of the desired scale to the actual scale.
     *
     * There are three possible cases which may occur:
     *
     *     1) desiredToActual = 1
     *
     *          In this case the subfield requested is at the natural image
     *          scale. No resizing is necessary.
     *
     *     2) desiredToActual < 1
     *
     *          The subfield requested is at a lower image scale (HIGHER
     *          quality) than the source JP2.
     *
     *     3) desiredToActual > 1
     *
     *          The subfield requested is at a higher image scale (LOWER
     *          quality) than the source JP2.
     *
     * @TODO: Normalize quality scale.
     * @TODO: Create a cleanup array with names of files to be wiped after
     *        processing is complete?
     * @TODO: Move generation of intermediate file to separate method
     *
     * @return void
     */
    protected function build() {
        /*
         * Need to extend the time limit that writeImage() can use so it
         * doesn't throw fatal errors when movie frames are being made.
         * It seems that even if this particular instance of writeImage
         * doesn't take the  full time frame, if several instances of it are
         * running PHP will complain.
         */
        set_time_limit(600);

        try {
            if ($this->blank) {
                $this->buildTransparentImage();
                return;
            }

            // Choose extension to convert source image to
            if ($this->options['palettedJP2']) {
                $extension = '.bmp';
            }
            else {
                $extension = '.pgm';
            }

            $inputDiff = '';
            $input = substr($this->outputFile, 0, -4).rand().$extension;

            // Extract region (PGM)
            Image_JPEG2000_JP2Image::setClientRoiContext($this->roi);
            $this->jp2->extractRegion($input, $this->imageSubRegion, $this->reduce);

            // Apply colormap if needed
            if ( !$this->options['palettedJP2'] ) {

                // Convert to GD-readable format
                $grayscale = new IMagick($input);
                $this->prepareColorspace($grayscale);

				$applyColorTable = true;
				if(isset($this->imageOptions['jp2Difference']) && $this->imageOptions['jp2Difference'] instanceof Image_JPEG2000_JP2Image){
					$applyColorTable = false;
					$inputDiff = substr($this->imageOptions['jp2DiffPath'], 0, -4).rand().$extension;
					Image_JPEG2000_JP2Image::setClientRoiContext($this->roi);
					$this->imageOptions['jp2Difference']->extractRegion($inputDiff, $this->imageSubRegion, $this->reduce);
					$grayscaleDiff = new IMagick($inputDiff);

					$grayscale = $this->runningDifference($grayscaleDiff, $grayscale);

		            if(@file_exists($inputDiff)){
			            @unlink($inputDiff);
		            }
				}

                if ( isset($this->options['verifyGrayscale']) &&
                     $this->options['verifyGrayscale'] &&
                     $grayscale->getImageType()!=imagick::IMGTYPE_GRAYSCALE ) {

                    $this->colorTable = false;
                }

                $grayscale->setImageFormat('PNG');
                $grayscale->setImageDepth(8);
                // Fastest PNG compression setting
                $grayscale->setImageCompressionQuality(10);

                // Assume that no color table is needed
                $coloredImage = $grayscale;

                // Apply color table if one exists
                if ($this->colorTable && $applyColorTable) {
                    // Apply brightness correction if one is set
		    if(isset($this->brightnessScalar)){
                        $gammaScale = (($this->brightnessScalar - 1) / 2 ) + 1; //half the value of the brightness after the leading 1, ex 1.6 -> 1.3
                        $coloredImage->levelImage(0,$gammaScale,65535);
                        $coloredImage->modulateImage($this->brightnessScalar*100,100,100);
                    }
		    $clut = new IMagick($this->colorTable);
		    $coloredImage->clutImage($clut);
                }
            }
            else {
                $coloredImage = new IMagick($input);
                $this->prepareColorspace($coloredImage);
                if(isset($this->imageOptions['jp2Difference']) && $this->imageOptions['jp2Difference'] instanceof Image_JPEG2000_JP2Image){
					$inputDiff = substr($this->imageOptions['jp2DiffPath'], 0, -4).rand().$extension;
					Image_JPEG2000_JP2Image::setClientRoiContext($this->roi);
					$this->imageOptions['jp2Difference']->extractRegion($inputDiff, $this->imageSubRegion, $this->reduce);
					$grayscaleDiff = new IMagick($inputDiff);

					//$coloredImage->modulateImage(100,0,100);
					$coloredImage = $this->runningDifference($grayscaleDiff, $coloredImage);

		            if(@file_exists($inputDiff)){
			            @unlink($inputDiff);
		            }
				}
            }

            // Set alpha channel for images with transparent components
            $this->setAlphaChannel($coloredImage);

            // Apply compression and interlacing
            $this->compressImage($coloredImage);

            if ($this->affine !== null) {
                $coloredImage->setImageVirtualPixelMethod(Imagick::VIRTUALPIXELMETHOD_TRANSPARENT);
                $coloredImage->setImageBackgroundColor('transparent');
                $coloredImage->setImagePage(0, 0, 0, 0);
                $coloredImage->setImageArtifact('distort:viewport', sprintf('%dx%d+0+0',
                    round($this->roi->getPixelWidth()), round($this->roi->getPixelHeight())));
                // Match the legacy screenshot path's resizeImage() filter
                // and blur, so the affine distort resamples identically.
                $coloredImage->setImageArtifact('filter:filter', 'Triangle');
                $coloredImage->setImageArtifact('filter:blur', '0.6');
                $coloredImage->distortImage(Imagick::DISTORTION_AFFINEPROJECTION, $this->affine, false);
                $coloredImage->setImagePage(0, 0, 0, 0);
            } else {
                // Resize extracted image to correct size before padding.
                // This branch runs for tiles and for any composite whose
                // image lacks usable WCS data; the WCS-affine path above
                // already uses this same resize filter for both screenshots
                // and movie frames, so there is no reason for this legacy
                // path to treat them differently either.
                $rescaleBlurFactor = 0.6;

                $coloredImage->resizeImage(
                    round($this->subfieldRelWidth),
                    round($this->subfieldRelHeight),
                    $this->imageOptions['rescale'],
                    $rescaleBlurFactor
                );
                $coloredImage->setImageBackgroundColor('transparent');

                // Places the current image on a larger field of black if the final
                // image is larger than this one
                $imagickVersion = $coloredImage->getVersion();

                if ( $imagickVersion['versionNumber'] > IMAGE_MAGICK_662_VERSION_NUM) {
                    // ImageMagick 6.6.2-6 and higher
                    // Problematic change occurred in revision 6.6.4-2
                    // See: http://www.imagemagick.org/script/changelog.php
                    $coloredImage->extentImage(
                        $this->padding['width'], $this->padding['height'],
                        $this->padding['offsetX'], $this->padding['offsetY']
                    );
                }
                else {
                    // Imagick 3.0 and lower
                    $coloredImage->extentImage(
                         $this->padding['width'],    $this->padding['height'],
                        -$this->padding['offsetX'], -$this->padding['offsetY']
                    );
                }
            }

            $this->image = $coloredImage;

            // Check for PGM before deleting just in case another process
            // already removed it
            if ( @file_exists($input) ) {
                @unlink($input);
            }
        }
        catch(Exception $e) {
            // Clean-up intermediate files
            $this->_abort($this->outputFile);
            throw $e;
        }
    }

    /**
     * Returns the IMagick instance assocated with the image
     */
    public function getIMagickImage() {
        return $this->image;
    }

    /**
     * Saves the file using the specified output filename
     */
    public function save() {
		if (( !@file_exists($this->outputFile) && !is_null($this->image)) ||  $this->imageOptions['jp2Difference'] != false) {
			$this->image->writeImage($this->outputFile);
        }
    }

    /**
     * Sets compression for images that are not ImageLayers
     *
     * @param Object &$imagickImage An initialized Imagick object
     *
     * @return void
     */
    protected function compressImage(&$imagickImage) {
        // Get extension
        $parts = explode('.', $this->outputFile);
        $extension = end($parts);

        // Apply compression based on image type for those formats that
        // support it
        if ( $extension === 'png' ) {
            // Compression type
            $imagickImage->setImageCompression(IMagick::COMPRESSION_LZW);

            // Compression quality
            $quality = $this->imageOptions['compress'] ? PNG_HIGH_COMPRESSION : PNG_LOW_COMPRESSION;
            $imagickImage->setImageCompressionQuality($quality);

            // Interlacing
            if ( $this->imageOptions['interlace'] ) {
                $imagickImage->setInterlaceScheme(IMagick::INTERLACE_PLANE);
            }
        }
        else if ($extension === 'jpg') {
            // Compression type
            $imagickImage->setImageCompression(IMagick::COMPRESSION_JPEG);

            // Compression quality
            $quality = $this->imageOptions['compress'] ? JPG_HIGH_COMPRESSION : JPG_LOW_COMPRESSION;
            $imagickImage->setImageCompressionQuality($quality);

            // Interlacing
            if ( $this->imageOptions['interlace'] ) {
                $imagickImage->setInterlaceScheme(IMagick::INTERLACE_LINE);
            }
        } else {
            // Use high quality compression for whatever extension is currently set.
            $imagickImage->setImageCompressionQuality(100);
        }

        $imagickImage->setImageDepth($this->imageOptions['bitdepth']);
    }

    /**
     * Figures out where the extracted image lies inside the final image
     * if the final image is larger.
     *
     * @param Array $roi   The region of interest in arcseconds of the final
     *                     image.
     *
     * @return array with padding
     */
    public function computePadding() {
        $centerX = $this->jp2->getWidth()  / 2 + $this->offsetX;
        $centerY = $this->jp2->getHeight() / 2 + $this->offsetY;

        $leftToCenter = ($this->imageSubRegion['left'] - $centerX);
        $topToCenter  = ($this->imageSubRegion['top']  - $centerY);
        $scaleFactor  = $this->jp2->getScale() / $this->desiredScale;
        $relLeftToCenter = $leftToCenter * $scaleFactor;
        $relTopToCenter  = $topToCenter  * $scaleFactor;

        $left = ($this->roi->left() / $this->desiredScale) - $relLeftToCenter;
        $top  = ($this->roi->top()  / $this->desiredScale) - $relTopToCenter;

        // Rounding to prevent imprecision during later implicit integer
        // casting (Imagick->extentImage)
        // www.php.net/manual/en/language.types.float.php#warn.float-precision
        return array(
           'gravity' => 'northwest',
           'width'   => round($this->roi->getPixelWidth()),
           'height'  => round($this->roi->getPixelHeight()),
           'offsetX' => ($left < 0.001 && $left > -0.001)? 0 : round($left),
           'offsetY' => ($top  < 0.001 && $top  > -0.001)? 0 : round($top)
        );
    }

    /**
     * Default behavior for images is to just set their opacity.
     * LASCOImage.php and CORImage.php have an applyAlphaMaskCmd that
     * overrides this one and applies
     * an alpha mask and does some special commands for opacity
     *
     * @param Object &$imagickImage IMagick Object
     *
     * @return string
     */
    protected function setAlphaChannel(&$imagickImage) {
        // Using @ to mask setImageOpacity deprecation notice.
        // This can be removed if we upgrade to ImageMagick 7 and use
        // setImageAlpha instead of setImageOpacity.
        $opacity = $this->imageOptions['opacity'] / 100;
        try {
            @$imagickImage->setImageOpacity($opacity);
        } catch (Throwable $e) {
            $imagickImage->setImageAlpha($opacity);
        }
    }

    /**
     * Sets the subfield image color lookup table (CLUT)
     *
     * @param string $clut Location of the lookup table to use
     *
     * @return void
     */
    protected function setColorTable($clut) {
        $this->colorTable = $clut;
    }

    /**
     * Create new difference image from two iMagick images
     *
     * @param iMagickObject $oldImage Image to compare
     * @param iMagickObject $newImage Image to compare
     *
     * @return void
     */
	protected function runningDifference($oldImage, $newImage){
		ini_set('memory_limit', '8096M');
		ini_set('max_execution_time', 0);

		//Get Size of the image
		$width = $newImage->getImageWidth();
		$height = $newImage->getImageHeight();

		//Create empty IMagick image
		$resultImage = new Imagick();
		$resultImage->newImage($width, $height, 'gray');

		/* Export the image pixels */
		$pixelsOld = $oldImage->exportImagePixels(0, 0, $width, $height, 'I', Imagick::PIXEL_CHAR);
		$pixelsNew = $newImage->exportImagePixels(0, 0, $width, $height, 'I', Imagick::PIXEL_CHAR);

		$pixelsData = array();
		foreach($pixelsNew as $k => $v){
			//Subtract pixels
			if($pixelsNew[$k] != $pixelsOld[$k]){
				$color = $pixelsNew[$k] - $pixelsOld[$k];

				//Clip colors
				if($color < -64){
					$color = -64;
				}
				if($color > 63){
					$color = 63;
				}
				//Map colors
				$color = ($color + 64) * 2;
			}else{
				$color = 128;
			}
			//Assign new pixel color
			$pixelsNew[$k] = $color;
		}

		$resultImage->importImagePixels(0, 0, $width, $height, 'I', Imagick::PIXEL_CHAR, $pixelsNew);
		return $resultImage;
    }

    /**
     * Sets the image brightness scalar to use when correcting for SDO AIA sensor decay
     *
     * @param float $scalar
     *
     * @return void
     */
    protected function setImageBrightnessScalar($scalar){
        $this->brightnessScalar = $scalar;
    }

    /**
     * Handles clean-up in case something goes wrong to avoid mal-formed tiles
     * from being displayed
     *
     * @param string $filename Filename for aborted subfield image
     *
     * @TODO: Close any open IM/GD file handlers
     *
     * @return void
     */
    private function _abort($filename) {
        $files = glob(substr($filename, 0, -3).'*');

        if ($files) {
            foreach($files as $file) {
                @unlink($file);
            }
        }
    }

    /**
     * Applies the specified color lookup table to the image using GD
     * Override this in any ImageType class that doesn't have a color
     * table, i.e. MDI and AIA (for now)
     *
     * Note: input and output are usually the same file.
     *
     * @param string &$input  Location of input image
     *
     * @return String binary string representation of image after processing
     */
    protected function setColorPalette(&$input) {
        $clut = $this->colorTable;

        // Read in image string
        $gd = imagecreatefromstring($input);

        if (!$gd) {
            throw new Exception('Unable to apply color-table: ' . $input . ' is not a valid image.', 32);
        }

        $ctable = imagecreatefrompng($clut);

        // Apply color table
        for ($i = 0; $i <= 255; $i++) {
            $rgb = imagecolorat($ctable, 0, $i);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8)  & 0xFF;
            $b =  $rgb        & 0xFF;
            imagecolorset($gd, $i, $r, $g, $b);
        }

        // Write new image string
        ob_start();

        imagepng($gd, NULL);
        $blob = ob_get_contents();

        ob_end_clean();

        // Clean up
        imagedestroy($gd);
        imagedestroy($ctable);

        return $blob;
    }

    /**
     * Displays the image on the page
     *
     * @return void
     */
    public function display() {

        //header('Cache-Control: public, max-age=' . $lifetime * 60);
        if ( function_exists('apache_request_headers') ) {
            $headers = apache_request_headers();
        }

        // Enable caching of images served by PHP
        // http://us.php.net/manual/en/function.header.php#61903
        $lastModified = 'Last-Modified: ' . gmdate('D, d M Y H:i:s',
            @filemtime($this->outputFile)) . ' GMT';

        if ( isset($headers['If-Modified-Since']) &&
             (strtotime($headers['If-Modified-Since']) ==
                @filemtime($this->outputFile))) {

            // Cache is current (304)
            header($lastModified, true, 304);
        }
        else {
            // Image not in cache or out of date (200)
            header($lastModified, true, 200);

            header('Content-Length: '.@filesize($this->outputFile));

            // Set content-type
            $fileinfo = new finfo(FILEINFO_MIME);
            $mimetype = $fileinfo->file($this->outputFile);
            header('Content-type: '.$mimetype);

            // Filename & Content-length
            $filename = basename($this->outputFile);

            header('Content-Disposition: inline; filename="'.$filename.'"');

            // Attempt to read in from cache and display
            $attempts = 0;

            while ($attempts < 3) {
                // If read is successful, we are finished
                if ( @readfile($this->outputFile) ) {
                    return;
                }
                $attempts += 1;
                usleep(500000); // wait 0.5s
            }

            // If the image fails to load after 3 tries, display an error
            // message
            throw new Exception('Unable to read image from cache: '.$filename, 33 );
        }
    }

    /**
     * Destructor
     *
     * @return void
     */
    public function __destruct() {
        // Destroy IMagick object
        if ( isset($this->image) ) {
            $this->image->destroy();
        }
    }
}
?>
