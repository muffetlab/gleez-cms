<?php

/**
 * Gleez Assets Manager
 *
 * ### Overview
 *
 * Gleez Assets Manager allows to include throughout the application different assets (CSS, JavaScript, etc.) with
 * dependencies support and use then later.
 *
 * Gleez Assets Manager makes sure all assets will be included in the correct order,
 * no matter what order they are defined in.
 *
 * ### Usage
 *
 * Call this anywhere in your application, most likely in a template controller:
 * ~~~
 * Assets::css('global', 'assets/css/global.css', array('grid', 'reset'), array('media' => 'screen', 'weight' => -10));
 * Assets::css('reset', 'assets/css/reset.css', null, array('weight' => -10));
 * Assets::css('grid', 'assets/css/grid.css', 'reset');
 *
 * Assets::js('jquery', 'https://ajax.googleapis.com/ajax/libs/jquery/1/jquery.min.js', null, false, array('weight' => -10));
 * Assets::js('global', 'assets/js/global.js', array('jquery'));
 * Assets::js('stats', 'assets/js/stats.js', null, true);
 *
 * Assets::codes('alert', 'alert(\'test\')', null, false, array('weight' => -10));
 *
 * Assets::settings('settings', 'settings');
 * ~~~
 *
 * In your view file:
 * ~~~
 * <html>
 *   <head>
 *     <title>Kohana Assets</title>
 *      <?php echo Assets::css() ?>
 *      <?php echo Assets::js() ?>
 *      <?php echo Assets::group('head') ?>
 *   </head>
 *   <body>
 *     <!-- Content -->
 *     <?php echo Assets::js(true) ?>
 *   </body>
 * </html>
 * ~~~
 *
 * @package    Gleez\Assets\Core
 * @author     Corey Worrell
 * @author     Gleez Team
 * @version    1.2.0
 * @copyright  (c) 2011-2018 Gleez Technologies
 */
class Assets
{
	/** Formats that compile can return */
	const FORMAT_TAG      = 'tag';
	const FORMAT_FILENAME = 'filename';
	const FORMAT_AJAX     = 'ajax';

	/**
	 * CSS assets
	 * @var array
	 */
    public static $css = [];

	/**
	 * Javascript assets
	 * @var array
	 */
    public static $js = [];

	/**
	 * Script blocks
	 * @var array
	 */
    public static $codes = [];

	/**
	 * Settings blocks
	 * @var array
	 */
    public static $settings = [];

	/**
	 * Other asset groups (meta data, links, etc...)
	 * @var array
	 */
    public static $groups = [];

    /**
     * CSS wrapper
     *
     * Gets or sets CSS assets
     *
     * @param string|null $handle Asset name
     * @param string|null $src Asset source
     * @param mixed $deps Dependencies
     * @param array|null $attrs An array of attributes for the <link> element
     * @param string $format Format that be returned
     * @return array|string|null Setting returns asset array, getting returns asset HTML
     * @throws Kohana_Exception
     * @throws Exception
     */
    public static function css(string $handle = null, string $src = null, $deps = null, array $attrs = null, string $format = self::FORMAT_TAG)
	{
		$config = Kohana::$config->load('media');

        if (Kohana::$environment === Kohana::PRODUCTION && $config->get('combine', false)) {
			$format = self::FORMAT_FILENAME;
		}

		// Return all CSS assets, sorted by dependencies
        if (is_null($handle)) {
			return self::all_css($format);
		}

		// Return individual asset
        if (is_null($src)) {
			return self::get_css($handle, $format);
		}

		// Set default media attribute
        if (!isset($attrs['media'])) {
			$attrs['media'] = 'all';
		}

        $weight = $attrs['weight'] ?? 0;

		// Unset weight attribute if its set, we processed it already
        if (isset($attrs['weight'])) {
			unset($attrs['weight']);
		}

        return self::$css[$handle] = [
            'src' => $src,
            'deps' => (array) $deps,
            'attrs' => (array) $attrs,
            'weight' => (int) $weight,
        ];
	}

	/**
	 * Get a single CSS asset
	 *
     * @param string $handle Asset name
     * @param string $format Format that be returned
     * @return string|null Asset HTML or null if not found
	 * @throws  Exception
	 * @uses    HTML::style
	 */
    public static function get_css(string $handle, string $format = self::FORMAT_TAG): ?string
    {
        if (!isset(self::$css[$handle])) {
            return null;
		}

		$asset = self::$css[$handle];

        switch ($format) {
			case self::FORMAT_TAG:
				return HTML::style($asset['src'], $asset['attrs']);
            case self::FORMAT_FILENAME:
			case self::FORMAT_AJAX:
				return $asset['src'];
            default:
				throw new Exception("Unknown format: $format.");
		}
	}

	/**
	 * Get all CSS assets, sorted by dependencies
	 *
     * @param string $format Format that be returned
     * @return string|array Asset HTML or array of filenames
	 * @throws  Exception
	 */
    public static function all_css(string $format = self::FORMAT_TAG)
	{
        if (empty(self::$css)) {
            return $format === self::FORMAT_AJAX ? [] : '';
		}

        $assets = [];

        foreach (self::_sort(self::$css) as $handle => $data) {
			$assets[] = self::get_css($handle, $format);
		}

        $assets = array_filter($assets);

        switch ($format) {
			case self::FORMAT_TAG:
                return empty($assets) ? '' : implode(PHP_EOL, $assets) . PHP_EOL;
            case self::FORMAT_FILENAME:
				return self::compile($assets, $format, 'css');
            case self::FORMAT_AJAX:
				return $assets;
            default:
				throw new Exception("Unknown format: $format.");
		}
	}

    /**
     * Javascript wrapper
     *
     * Gets or sets javascript assets
     *
     * @param mixed $handle Asset name if `string`, sets `$footer` if boolean
     * @param string|null $src Asset source
     * @param mixed $deps Dependencies
     * @param bool $footer Whether to show in header or footer
     * @param array|null $attrs An array of attributes for the <script> element
     * @param string $format Format that be returned
     * @return array|string|null Setting returns asset array, getting returns asset HTML
     * @throws Kohana_Exception
     * @throws Exception
     */
    public static function js($handle, string $src = null, $deps = null, bool $footer = false, array $attrs = null, string $format = Assets::FORMAT_TAG)
	{
		$config = Kohana::$config->load('media');

        if (Kohana::$environment === Kohana::PRODUCTION && $config->get('combine', false)) {
			$format = self::FORMAT_FILENAME;
		}

        if ($handle === true || $handle === false) {
			return self::all_js($handle, $format);
		}

        if (is_null($src)) {
			return self::get_js($handle, $format);
		}

        $weight = $attrs['weight'] ?? 0;

		// Unset weight attribute if its set, we processed it already
        if (isset($attrs['weight'])) {
			unset($attrs['weight']);
		}

        return self::$js[$handle] = [
            'src' => $src,
            'deps' => (array) $deps,
            'footer' => $footer,
            'attrs' => (array) $attrs,
            'weight' => (int) $weight,
        ];
	}

	/**
     * Get a single JavaScript asset.
	 *
     * @param string $handle Asset name
     * @param string $format Format that be returned
     * @return string|null Asset HTML or null if not found
	 * @throws  Exception
	 * @uses    HTML::script
	 */
    public static function get_js(string $handle, string $format = self::FORMAT_TAG): ?string
    {
        if (!isset(self::$js[$handle])) {
            return null;
		}

		$asset = self::$js[$handle];

        switch ($format) {
			case self::FORMAT_TAG:
				return HTML::script($asset['src']);
            case self::FORMAT_FILENAME:
			case self::FORMAT_AJAX:
				return $asset['src'];
            default:
				throw new Exception("Unknown format: $format.");
		}
	}

	/**
     * Get all JavaScript assets of section (header or footer).
	 *
     * @param bool $footer false for head, true for footer
     * @param string $format Format that be returned
     * @return string|array Asset HTML or array of filenames
	 * @throws  Exception
	 */
    public static function all_js(bool $footer = false, string $format = self::FORMAT_TAG)
	{
        if (empty(self::$js)) {
            return $format === self::FORMAT_AJAX ? [] : '';
		}

		self::_init_js();

        $assets = array_filter(self::$js, function ($data) use ($footer) {
            return $data['footer'] === $footer;
        });

        if (empty($assets)) {
            return $format === self::FORMAT_AJAX ? [] : '';
		}

        $sorted = [];

        foreach (self::_sort($assets) as $handle => $data) {
			$sorted[] = self::get_js($handle, $format);
		}

        $sorted = array_filter($sorted);

        switch ($format) {
			case self::FORMAT_TAG:
                return empty($sorted) ? '' : implode(PHP_EOL, $sorted) . PHP_EOL;
            case self::FORMAT_FILENAME:
				return self::compile($sorted);
            case self::FORMAT_AJAX:
				return $sorted;
            default:
				throw new Exception("Unknown format: $format.");
		}
	}

    /**
     * JavaScript code wrapper.
     *
     * Gets or sets JavaScript code.
     *
     * @param mixed $handle Asset name if string, sets $footer if boolean
     * @param string|null $code Asset code/CSP nonce
     * @param mixed $deps Dependencies
     * @param bool $footer Whether to show in header or footer
     * @param array|null $attrs An array of attributes for the <script> element
     * @return array|string|null Setting returns asset array, getting returns asset HTML
     * @throws Kohana_Exception
     */
    public static function codes($handle, string $code = null, $deps = null, bool $footer = false, array $attrs = null)
	{
        if ($handle === true || $handle === false) {
			return self::all_codes($handle, $code);
		}

        if ($code === null) {
			return self::get_codes($handle);
		}

        $weight = $attrs['weight'] ?? 0;

		// Unset weight attribute if its set, we processed it already
        if (isset($attrs['weight'])) {
			unset($attrs['weight']);
		}

        return self::$codes[$handle] = [
            'code' => $code,
            'deps' => (array) $deps,
            'footer' => $footer,
            'attrs' => (array) $attrs,
            'weight' => (int) $weight,
        ];
	}

	/**
     * Get a single JavaScript code.
	 *
     * @param string $handle Asset name
     * @param string|null $nonce CSP nonce
     * @return string|null Asset HTML or null if not found
	 * @uses    HTML::attributes
	 */
    public static function get_codes(string $handle, string $nonce = null): ?string
    {
        if (!isset(self::$codes[$handle])) {
            return null;
		}

		$asset = self::$codes[$handle];

        return "<script" . HTML::attributes(['type' => 'text/javascript', 'nonce' => $nonce]) . '>
		<!--//--><![CDATA['.PHP_EOL.$asset['code'].PHP_EOL.'<!--//-->]]></script>';
	}

    /**
     * Get all JavaScript codes of section (header or footer).
     *
     * @param bool $footer false for head, true for footer
     * @param string|null $nonce CSP nonce
     * @return  string   Asset HTML
     * @throws Kohana_Exception
     */
    public static function all_codes(bool $footer = false, string $nonce = null): string
    {
        if (empty(self::$codes)) {
            return '';
		}

		self::_init_js();

        $assets = array_filter(self::$codes, function ($data) use ($footer) {
            return $data['footer'] === $footer;
        });

        if (empty($assets)) {
            return '';
		}

        $sorted = [];

        foreach (self::_sort($assets) as $handle => $data) {
			$sorted[] = self::get_codes($handle, $nonce);
		}

        $sorted = array_filter($sorted);

        return empty($sorted) ? '' : implode(PHP_EOL, $sorted) . PHP_EOL;
	}

	/**
     * JavaScript code settings wrapper.
	 *
     * Gets or sets JavaScript code.
	 *
	 * @param   mixed   $handle  Asset name if `string`, sets `$footer` if boolean
     * @param string|null $code Asset code
     * @return string|null Setting returns asset array, getting returns asset HTML
	 */
    public static function settings($handle, string $code = null): ?string
    {
		return self::$settings[$handle] = $code;
	}

	/**
	 * Group wrapper
	 *
     * @param string $group Group name
     * @param string|null $handle Asset name
     * @param string|null $content Asset content
     * @param mixed $deps Dependencies
     * @param array|null $attrs An array of attributes
     * @return array|string|null Setting returns asset array, getting returns asset content
	 */
    public static function group(string $group, string $handle = null, string $content = null, $deps = null, array $attrs = null)
	{
        if (is_null($handle)) {
			return self::all_groups($group);
		}

        if (is_null($content)) {
			return self::get_group($group, $handle);
		}

        $weight = $attrs['weight'] ?? 0;

		// Unset weight attribute if its set, we processed it already
        if (isset($attrs['weight'])) {
			unset($attrs['weight']);
		}

        return self::$groups[$group][$handle] = [
            'content' => $content,
            'deps' => (array) $deps,
            'attrs' => (array) $attrs,
            'weight' => (int) $weight,
        ];
	}

	/**
	 * Get a single group asset
	 *
     * @param string $group Group name
     * @param string $handle Asset name
	 * @return string|null Asset content or null if not found
	 */
    public static function get_group(string $group, string $handle): ?string
    {
        if (!isset(self::$groups[$group]) || !isset(self::$groups[$group][$handle])) {
			return null;
		}

		return self::$groups[$group][$handle]['content'];
	}

	/**
	 * Get all of a groups assets, sorted by dependencies
	 *
     * @param string $group Group name
	 * @return string  Assets content
	 */
    public static function all_groups(string $group): string
    {
        if (!isset(self::$groups[$group])) {
			return '';
		}

        $assets = [];

        foreach (self::_sort(self::$groups[$group]) as $handle => $data) {
			$assets[] = self::get_group($group, $handle);
		}

		$assets = array_filter($assets);

		return empty($assets) ? '' : implode(PHP_EOL, $assets) . PHP_EOL;
	}

	/**
	 * Sorts assets based on dependencies
	 *
     * @param array $assets Array of assets
	 * @return  array  Sorted array of assets
	 */
    protected static function _sort(array $assets): array
    {
        $sorted = System::sortDependencies($assets);

        // Sort the Assets so that it appears in the correct order.
        uasort($sorted, ['self', 'sort_assets']);

		return $sorted;
	}

	/**
	 * Custom sorting method for assets based on 'weight' key
	 *
     * @param array $a
     * @param array $b
     * @return int The sorted order for assets
	 */
    protected static function sort_assets(array $a, array $b): int
    {
        $a_weight = $a['weight'] ?? 0;
        $b_weight = $b['weight'] ?? 0;

        if ($a_weight == $b_weight) {
			return 0;
		}

		return ($a_weight > $b_weight) ? +1 : -1;
	}

    /**
     * @throws Kohana_Exception
     */
    public static function tableDrag()
	{
        self::js('jquery_once', 'media/js/jquery.once.min.js', ['jquery'], false, ['weight' => -10]);
        self::js('table-drag', 'media/js/greet.tableDrag.js');
        self::css('table-drag', 'media/css/greet.tableDrag.css');
	}

    /**
     * Initial JavaScript setting
     * @return  void
     * @throws Kohana_Exception
     * @uses    URL::base
     * @uses    JSON::encode
     */
	private static function _init_js()
	{
        if (isset(self::$js) || isset(self::$codes) || isset(self::$settings)) {
            self::js('jquery', 'media/js/jquery-2.2.4.min.js', null, false, ['weight' => -20]);
            self::js('gleez', 'media/js/gleez.js', ['jquery'], false, ['weight' => -5]);

            $data = Arr::merge([['basePath' => URL::base(true)]], self::$settings);

			$code = 'jQuery.extend(Gleez.settings, ' . JSON::encode(call_user_func_array('array_merge_recursive', $data)) . ');';

			self::codes('settings', $code);
		}
	}

    /**
     * Rich text editor.
     *
     * By default, Gleez uses TinyMCE as its rich text editor and EasyMDE as its Markdown editor.
     *
     * The editors are not attached automatically: settings are exposed to `Gleez.settings.editor` and editor.js
     * attaches or detaches them depending on the selected text format of the form.
     *
     * @link https://www.tiny.cloud/tinymce/
     * @link https://github.com/Ionaru/easy-markdown-editor
     * @param string $name CSS class or ID of editable area
     * @param string $lang Language
     * @throws Kohana_Exception
     */
    public static function editor(string $name = '.textarea', string $lang = 'en-us')
	{
        $language = preg_replace_callback('/-([a-z]+)/', function ($matches) {
            return '_' . strtoupper($matches[1]);
        }, $lang === 'en-us' ? 'en' : $lang);

        self::js('tinymce', 'media/tinymce/tinymce.min.js', ['jquery'], false, ['weight' => 2]);
        self::js('easymde', 'media/js/easymde.min.js', ['jquery'], false, ['weight' => 2]);
        self::css('easymde', 'media/css/easymde.min.css');
        self::css('editor', 'media/css/editor.css', ['easymde']);
        self::js('editor', 'media/js/editor.js', ['jquery', 'gleez'], false, ['weight' => 3]);

        $settings = JSON::encode([
            'selector' => $name,
            'init' => [
                'height' => 500,
                'license_key' => 'gpl',
                'language_url' => URL::site('media/' . Theme::$active . '/tinymce/langs/' . $language . '.js'),
                'language' => $language,
                'plugins' => [
                    'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                    'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                    'insertdatetime', 'media', 'table', 'help', 'wordcount',
                ],
                'toolbar' => 'undo redo | blocks | '
                    . 'bold italic backcolor | alignleft aligncenter '
                    . 'alignright alignjustify | bullist numlist outdent indent | '
                    . 'removeformat | fullscreen',
                'promotion' => false,
                'branding' => false,
            ],
            'easymde' => [
                'toolbarButtonClassPrefix' => 'easymde',
                'toolbar' => [
                    'bold', 'italic', 'heading', '|',
                    'quote', 'code', '|',
                    'unordered-list', 'ordered-list', '|',
                    'link', 'image', 'table', '|',
                    'preview', 'side-by-side', 'fullscreen', '|',
                    'guide',
                ],
                'status' => ['lines', 'words'],
                'spellChecker' => false,
                'lineNumbers' => false,
            ],
        ]);

        self::codes('editor', 'jQuery.extend(Gleez.settings, {editor: ' . $settings . '});', ['gleez'], false, ['weight' => 1]);
	}

    /**
     * Paste google stats code
     *
     * Note: `"\t"` and `PHP_EOL` needed only for convenient output
     * @param string $ua User Agent ID
     * @param string $site Site URL without protocol, eg. gleez.com
     * @throws Kohana_Exception
     * @todo   DON'T WORK
     * @link   https://www.google.com/analytics/
     */
    public static function google_stats(string $ua, string $site)
	{
		self::codes('google-stats',
			"\t"."(function(i,s,o,g,r,a,m){i['GoogleAnalyticsObject']=r;i[r]=i[r]||function(){".PHP_EOL.
			"\t"."(i[r].q=i[r].q||[]).push(arguments)},i[r].l=1*new Date();a=s.createElement(o),".PHP_EOL.
			"\t"."m=s.getElementsByTagName(o)[0];a.async=1;a.src=g;m.parentNode.insertBefore(a,m)".PHP_EOL.
			"\t"."})(window,document,'script','//www.google-analytics.com/analytics.js','ga');".PHP_EOL.
			"\t"."ga('create', '".$ua."', '".$site."');".PHP_EOL.
			"\t"."ga('send', 'pageview');"
		);
	}

    /**
     * Select2 jQuery plugin
     *
     * @link https://select2.org
     * @throws Kohana_Exception
     */
	public static function select2(string $name)
	{
        self::js('select2', 'media/js/select2/select2.min.js', ['jquery'], false, ['weight' => -10]);

        // Normalize language code for Select2 (e.g., pt-br -> pt-BR, zh-cn -> zh-CN)
        $lang = str_replace(['pt-br', 'sr-cyrl', 'zh-cn', 'zh-tw'], ['pt-BR', 'sr-Cyrl', 'zh-CN', 'zh-TW'], I18n::$lang);

        // Fallback to the primary language if the variant doesn't exist (e.g. en-us -> en)
        if (strpos($lang, '-') !== false && !Kohana::find_file('media', "js/select2/i18n/$lang", 'js')) {
            $lang = explode('-', $lang)[0];
        }

        self::js('select2.lang', "media/js/select2/i18n/$lang.js", ['select2'], false, ['weight' => -9]);

        Assets::codes('select2.' . $name, 'jQuery(document).ready(function ($) {
            var $el = $(\'[data-select2-provider="' . $name . '"]\');
            var options = {
                language: \'' . $lang . '\'
            };

            if ($el.hasClass(\'select-icons\')) {
                options.templateResult = Gleez.theme_icon;
                options.templateSelection = Gleez.theme_icon;
                options.escapeMarkup = function(m) {
                    return m;
                };
            }

            $el.select2(options);
        });', null, false, ['weight' => -8]);

        self::css('select2', 'media/css/select2.min.css');
	}

    /**
     * DataTables jQuery plugin
     *
     * @link  http://datatables.net/
     * @throws Kohana_Exception
     */
	public static function datatables()
	{
        self::js('datatables', 'media/js/datatables.min.js', ['jquery'], false, ['weight' => -10]);
        self::js('greet.dataTables', 'media/js/greet.dataTables.js', ['bootstrap'], false, ['weight' => -6]);
        self::css('datatables.bootstrap', 'media/css/dataTables.bootstrap.min.css', null, ['weight' => -2]);
	}

    /**
     * Sets CSS and JS assets for popup modal windows
     *
     * @throws Kohana_Exception
     */
	public static function popup()
	{
        self::css('form', 'media/css/form.css', ['weight' => 2]);
        self::css('greet.popup', 'media/css/greet.popup.css', ['bootstrap'], ['media' => 'screen', 'weight' => 15]);

        self::js('form', 'media/js/jquery.form.min.js', ['jquery'], false, ['weight' => 15]);
        self::js('greet.ajaxform', 'media/js/greet.ajaxform.js', null, false, ['weight' => 17]);
		self::js('greet.typeahead', 'media/js/greet.typeahead.js', 'gleez');
        self::js('greet.popup', 'media/js/greet.popup.js', ['bootstrap'], false, ['weight' => 20]);
	}

	/**
	 * Enforce static usage
	 */
	private function __construct() {}
	private function __clone() {}

	/**
	 * Compiles multiple files into one
	 *
     * @param array $files The files to compile
     * @param string $format The format to return the compiled files in
     * @param string $type The type js or css
	 * @return string
	 * @throws Exception
	 * @uses   HTML::style
	 * @uses   HTML::script
	 */
    public static function compile(array $files = [], string $format = self::FORMAT_TAG, string $type = 'js'): string
    {
		// Compiled contents of file
		$compiled = "";

		// Load config file
		$config = Kohana::$config->load('media');

		// If no files to compile, no tag necessary
        if (empty($files)) {
            return '';
		}

		// Get filename to save compiled files to
		$compiled_filename = self::get_filename($files, $config['public_dir'], $type);

		// If file doesn't exist already, files have changed, recompile them
        if (!file_exists($compiled_filename)) {
			// Loop through all files
            foreach ($files as $file) {
				$file = self::_get_file_path( $file, $type);

				// If file doesn't exist, log the fact and skip
                if (!file_exists($file)) {
                    Kohana::$log->add(Log::ERROR, 'Could not find file: [:file]', [':file' => $file]);
					continue;
				}

				// Get contents of file
				$contents = file_get_contents($file);

				// Append
				$compiled .= PHP_EOL.$contents;
			}

			// Write new file
			file_put_contents($compiled_filename, $compiled);
		}

        switch ($type) {
			case 'css':
				$result = HTML::style($compiled_filename);
				break;

			case 'js':
				$result = HTML::script($compiled_filename);
				break;

			// @todo less

			default:
				throw new Exception("Unknown format: $format.");
		}

		return $result;
	}

    /**
     * Get file path
     *
     * @param string $file File name
     * @param string $type File type
     * @return string
     * @uses Kohana::find_file
     */
    protected static function _get_file_path(string $file, string $type = '.php'): string
    {
		// @todo need to overwrite the assets set and get to fix this
        $file = str_replace(['media/', '.' . $type], '', $file);

		return Kohana::find_file('media', $file, $type);
	}

	/**
	 * Gets the filename that will be used to save these files
	 *
     * @param array $files The files to be compiled
     * @param string $path The path to save the compiled file to
     * @param string $type The mime type css or js to save the compiled file to
	 *
	 * @return string
	 */
    private static function get_filename(array $files, string $path, string $type): string
    {
		// Most recently modified file
		$last_modified = 0;

        foreach ($files as $file) {
			$raw_file = self::_get_file_path($file, $type);

			// Check if this file was the most recently modified
			$last_modified = max(filemtime($raw_file), $last_modified);
		}

        if (Theme::$is_admin) {
			$path = $path.DIRECTORY_SEPARATOR.'admin';
		}

        // Set unique filename based on criteria
        $filename = $path
            . DIRECTORY_SEPARATOR
            . $type
            . DIRECTORY_SEPARATOR
            . $type
            . '-'
            . md5(implode('|', $files))
            . $last_modified
            . '.'
            . $type;
		$directory = dirname($filename);

        if (!is_dir($directory)) {
			// Recursively create the directories needed for the file
            System::mkdir($directory);
		}

		return $filename;
	}

}
