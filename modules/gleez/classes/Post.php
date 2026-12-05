<?php

/**
 * Core Post Class for handling content and content types
 *
 * This is the API for handling content, extend this for handling content types.
 * See blog model for example
 *
 * @package    Gleez\Post
 * @author     Gleez Team
 * @version    1.2.0
 * @copyright  (c) 2011-2015 Gleez Technologies
 *
 * @todo       This class does not do any permission checking
 */
class Post extends ORM_Versioned
{
    /**
     * Transient form field for comma-separated tags.
     *
     * Kept as a runtime-only property so ORM does not treat it as a database column while _tags() can still access it.
     *
     * @var string|null
     */
    public $formTags = null;

	/**
	 * Special tag for stopping widgets setting
     * @var string
	 */
	const NO_WIDGETS_TAG = '<!--nowidgets-->';

	/**
	 * Special tag for stopping teaser setting
     * @var string
	 */
	const TEASER_TAG = '<!--break-->';

	/**
	 * Table columns
	 * @var array
	 */
    protected $_table_columns = [
        'id' => ['type' => 'int'],
        'version' => ['type' => 'int'],
        'author' => ['type' => 'int'],
        'title' => ['type' => 'string'],
        'body' => ['type' => 'string'],
        'teaser' => ['type' => 'string'],
        'status' => ['type' => 'string'],
        'promote' => ['type' => 'int'],
        'moderate' => ['type' => 'int'],
        'sticky' => ['type' => 'int'],
        'type' => ['type' => 'string'],
        'format' => ['type' => 'int'],
        'created' => ['type' => 'int'],
        'updated' => ['type' => 'int'],
        'pubdate' => ['type' => 'int'],
        'password' => ['type' => 'string'],
        'comment' => ['type' => 'int'],
        'lang' => ['type' => 'string'],
        'layout' => ['type' => 'string'],
        'image' => ['type' => 'string'],
        'deleted' => ['type' => 'int'],
    ];

    /**
     * Soft-delete column configuration
     * @var array
     */
    protected $_deleted_column = [
        'column' => 'deleted',
        'format' => true
    ];

	/**
     * Autofill updated column
	 * @var array
	 */
    protected $_updated_column = [
        'column' => 'updated',
        'format' => true
    ];

	/**
	 * "Belongs to" relationships
	 * @var array
	 */
    protected $_belongs_to = [
        'user' => [
            'foreign_key' => 'author'
        ]
    ];

	/**
	 * "Has many" relationships
	 * @var array
	 */
    protected $_has_many = [
        'tags' => [
            'model' => 'Tag',
            'through' => 'posts_tags',
            'foreign_key' => 'post_id',
            'far_key' => 'tag_id'
        ],
        'terms' => [
            'model' => 'Term',
            'through' => 'posts_terms',
            'foreign_key' => 'post_id',
            'far_key' => 'term_id'
        ],
        'comments' => [
            'model' => 'Comment',
            'foreign_key' => 'post_id'
        ]
    ];

	/**
	 * Ignored columns
	 * @var array
	 */
    protected $_ignored_columns = [
        'author_name',
        'author_date',
        'author_pubdate',
        'path',
        'categories',
        'form_tags',
        'content'
    ];

	/**
	 * Post type
	 * @var string
	 */
	protected $_post_type  = 'post';

	/**
	 * Post table name
	 * @var string
	 */
	protected $_table_name = 'posts';

	/**
	 * Post primary image path
	 * @var string
	 */
	protected $_image_path;

	/**
	 * Post primary image url
	 * @var string
	 */
	protected $_image_url;

    /**
     * Constructs a new model and loads a record if given
     *
     * @param mixed $id Parameter for find or object to load
     * @throws Kohana_Exception
     */
    public function __construct($id = null)
	{
		// Set primary image defaults
		$this->_image_path = APPPATH.'media/posts/';
		$this->_image_url  = trim(URL::site('media/posts'), '/').'/';

		parent::__construct($id);
	}

	/**
	 * Rules for the post model
	 *
	 * @return  array  Rules
	 */
    public function rules(): array
    {
        return [
            'title' => [
                ['not_empty'],
            ],
            'body' => [
                ['not_empty'],
                ['min_length', [':value', 10]],
            ],
            'author' => [
                [[$this, 'is_valid'], ['author', ':validation', ':field']],
            ],
            'created' => [
                [[$this, 'is_valid'], ['created', ':validation', ':field']],
            ],
            'pubdate' => [
                [[$this, 'is_valid'], ['pubdate', ':validation', ':field']],
            ],
            'status' => [
                ['not_empty'],
                ['Post::valid_state', [':value']],
            ],
            'categories' => [
                [[$this, 'is_valid'], ['category', ':validation', ':field']],
            ],
        ];
	}

	/**
	 * Labels for fields in this model
	 *
	 * @return  array  Labels
	 */
    public function labels(): array
    {
        return [
            'title' => __('Title'),
            'body' => __('Body'),
            'teaser' => __('Teaser'),
            'image' => __('Primary Image'),
        ];
	}

	/**
	 * Validation callback
	 *
     * @param string $name Validation name
	 * @param   Validation  $validation  Validation object
     * @param string $field Field name
	 * @uses    Valid::numeric
	 * @uses    Config::get
	 */
    public function is_valid(string $name, Validation $validation, string $field)
	{
		// Make sure we have a valid term id set
        if ($name == 'category') {
            if (isset($this->categories) && is_array($this->categories)) {
                foreach ($this->categories as $term) {
                    if ($term == 'last' || !Valid::numeric($term)) {
                        $validation->error('categories', 'invalid', [$validation[$field]]);
					}
				}
			}
		}
        // Make sure we have a valid date is set, or current time
        elseif ($name == 'created') {
            if (!empty($this->author_date) && !($date = strtotime($this->author_date))) {
                $validation->error($field, 'invalid', [$this->author_date]);
            } else {
                if (isset($date)) {
					$this->created = $date;
				}
			}
		}
        // Make sure we have a valid author id set, or a guest id
        elseif ($name == 'author') {
            if (!empty($this->author_name) && !($account = User::lookup_by_name($this->author_name))) {
                $validation->error($field, 'invalid', [$this->author_name]);
            } else {
                if (isset($account)) {
					$this->author = $account->id;
				}
			}
		}
        // Make sure we have a valid date is set, or current time
        elseif ($name == 'pubdate') {
            if (!empty($this->author_pubdate) && !($date = strtotime($this->author_pubdate))) {
                $validation->error($field, 'invalid', [$validation[$field]]);
            } else {
                if (isset($date)) {
					$this->pubdate = $date;
				}
			}
		}
	}

	/**
	 * Make sure that the state is legal
	 *
     * @param string $value Status name
     * @return bool
	 * @uses    Post::status
	 */
    public static function valid_state(string $value): bool
    {
		return in_array($value, array_keys(Post::status()));
	}

    /**
     * Override this method to take certain actions before the data is saved.
     *
     * @throws Kohana_Exception
     * @throws ReflectionException
     * @uses  Upload::save
     * @uses  Debug::path
     * @uses  File::getUnique
     * @uses  System::mkdir
     */
	protected function before_save()
	{
        if (!empty($_FILES['image']['name'])) {
            // Validate image before saving
            $allowedTypes = Kohana::$config->load('media')->get('supported_image_formats', ['jpg', 'png', 'gif']);
            $validation = Validation::factory($_FILES)
                    ->rule('image', 'Upload::not_empty')
                    ->rule('image', 'Upload::valid')
                    ->rule('image', 'Upload::type', [':value', $allowedTypes]);

            if (!$validation->check()) {
                // Validation failed, don't save the image
                $errors = $validation->errors('upload');
                Kohana::$log->add(Log::WARNING, 'Image validation failed in before_save for :file. Errors: :errors', [
                        ':file' => $_FILES['image']['name'],
                        ':errors' => print_r($errors, true)
                ]);
                return;
            }

			// create directory if not
			System::mkdir($this->_image_path);

            // Delete previous image if exists, to clean up stale images
			$this->_delete_image();

			// generate a unique filename to avoid conflicts
			$filename = File::getUnique($_FILES['image']['name']);

            if (Upload::save($_FILES['image'], $filename, $this->_image_path)) {
				$this->image = $filename;
			}
		}
	}

    /**
     * Updates or Creates the record depending on loaded()
     *
     * @param Validation|null $validation Validation object
     * @return  Post
     * @throws Cache_Exception
     * @throws Kohana_Exception
     * @throws ORM_Validation_Exception
     * @throws ReflectionException
     * @uses    User::active_user
     * @uses    Config::get
     * @uses    Cache::delete
     * @uses    URL::site
     */
    public function save(Validation $validation = null): Kohana_ORM
    {
		// Set some defaults
		$this->status  = empty($this->status)  ? 'draft' : $this->status;
		$this->promote = empty($this->promote) ? 0 : $this->promote;
		$this->sticky  = empty($this->sticky)  ? 0 : $this->sticky;
		$this->comment = empty($this->comment) ? 0 : $this->comment;

		$this->created = empty($this->created) ? time() : $this->created;
		$this->pubdate = empty($this->pubdate) ? time() : $this->pubdate;
		$this->updated = empty($this->updated) ? time() : $this->updated;

		//Ugly existing image check, not sure why empty behaves strange on $this->rawimage
        $image = $this->_original_values['image'] ?? false;

        $this->image = empty($image) ? null : $image;
		$this->type    = empty($this->type)     ? $this->_post_type : $this->type;
		$this->author  = empty($this->author)   ? User::active_user()->id : $this->author;
        $this->format = empty($this->format) ? Kohana::$config->load('input_filter')->get('default_format', 1) : $this->format;

        // Always save only raw text, unformatted text
		$this->teaser  = empty($this->rawteaser) ? $this->_teaser() : $this->rawteaser;
		$this->body    = $this->rawbody;

        $this->before_save();

		parent::save($validation);

        if ($this->loaded()) {
			// Add or remove terms
			$this->_terms();

			// Add or remove tags
			$this->_tags();

			// Add or remove path aliases
			$this->aliases();
		}

        Cache::instance()->delete($this->type . ':' . $this->type . '-' . $this->id);

		return $this;
	}

    /**
     * Get teaser from the body either by delimiter or size.
     *
     * @param int $size Max teaser length in characters, defaults to 300
     * @return string Teaser
     * @throws Kohana_Exception
     * @uses Text::markup
     */
    protected function _teaser(int $size = 300): string
    {
		// Find where the delimiter is in the body
		$delimiter = strpos($this->rawbody, self::TEASER_TAG);

		// If the size is zero, and there is no delimiter, the entire body is teaser.
        if ($size == 0 && $delimiter === false) {
			return $this->rawbody;
		}

		// If a valid delimiter has been specified, use it to chop off the teaser.
        if ($delimiter !== false) {
			return substr($this->rawbody, 0, $delimiter);
		}

        // Limit plain text by characters: word-based limits cut HTML tags apart and fail for CJK text which has no word
        // boundaries
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags(Text::markup($this->rawbody, $this->format))));

        if (mb_strlen($text) <= $size) {
            return $text;
        }

        $teaser = mb_substr($text, 0, $size);

        // Trim a trailing partial Latin word; CJK has no word boundaries to preserve
        if (preg_match('/\p{Latin}+$/u', $teaser, $matches)
            && mb_strlen($matches[0]) < mb_strlen($teaser)
            && preg_match('/^\p{Latin}/u', mb_substr($text, $size))) {
            $teaser = rtrim(mb_substr($teaser, 0, -mb_strlen($matches[0])));
        }

        return $teaser . ' ...';
	}

    /**
     * Adds or deletes terms
     *
     * @throws Kohana_Exception
     */
	private function _terms()
	{
        if (!empty($this->categories)) {
			// Filter out empty terms
			$this->categories = array_filter($this->categories);
		}

        if (isset($this->categories) && is_array($this->categories)) {
			// Remove the previous terms relationship
			$this->remove('terms');

            foreach ($this->categories as $term) {
				// Add the term relationship
                if (!empty($term) && $term != 'last') {
                    $this->add('terms', (int) $term);
				}
			}
		}
	}

    /**
     * Adds or deletes terms
     *
     * @throws Kohana_Exception|ReflectionException
     * @uses    Tags::tagging
     */
	private function _tags()
	{
        if (isset($this->formTags)) {
            Tags::factory()->tagging($this->formTags, $this, $this->author, false);
		}
	}

	/**
	 * Adds or deletes path aliases
	 *
	 * @uses  Module::action
	 * @uses  Path::load
	 * @uses  Path::save
	 */
	protected function aliases()
	{
		// Create and save alias for the post
        $values = [];

		$path = Path::load($this->rawurl);

        if ($path) {
			$values['id'] = (int) $path['id'];
		}

		$alias = empty($this->path) ? $this->_object_plural.'/'.$this->title : $this->path;
		$values['source'] = $this->rawurl;
		$values['alias']  = Path::clean( $alias );
        $values['type'] = null;
		$values['action'] = empty($this->action) ? $this->type : $this->action;

		$values = Module::action('post_aliases', $values, $this);

        unset($values['type'], $values['action']);

		Path::save($values);
	}

	/**
	 * Deletes a single post or multiple posts, ignoring relationships
	 *
     * @param bool $soft Whether to perform a soft or hard delete. Defaults to hard.
	 * @return  Post
	 * @throws  Kohana_Exception
	 *
	 * @uses    Cache::delete
	 * @uses    Path::delete
	 */
    public function delete(bool $soft = false): Kohana_ORM
    {
        if ($soft) {
            Cache::instance()->delete($this->type . ':' . $this->type . '-' . $this->id);
            parent::delete($soft);
        } else {
            // Delete image if exists, to clean up stale images
			$this->_delete_image();

			$source = $this->rawurl;
            Cache::instance()->delete($this->type . ':' . $this->type . '-' . $this->id);
			parent::delete($soft);

			// Delete the path aliases associated with this object
            Path::delete(['source' => $source]);
			unset($source);
		}

		return $this;
	}

    /**
     * Reading data from inaccessible properties
     *
     * @param string $column
     * @return  mixed
     * @throws Kohana_Exception
     * @uses  Text::markup
     * @uses  HTML::links
     * @uses  Path::load
     * @uses  Route::get
     * @uses  Route::uri
     * @uses  HTML::chars
     */
    public function __get(string $column)
	{
        switch ($column) {
			case 'title':
                return HTML::chars(parent::__get('title'));
            case 'teaser':
				return Text::markup($this->rawteaser, $this->format);
            case 'body':
				return Text::markup($this->rawbody, $this->format);
            case 'terms_form':
				return $this->terms->find()->id;
            case 'tags_form':
                return $this->tags->find_all()->as_array('id', 'rawname');
            case 'taxonomy':
                return HTML::links($this->terms->find_all()->as_array(), ['class' => 'nav nav-pills pull-right']);
            case 'tagcloud':
                return HTML::links($this->tags->find_all()->as_array(), ['class' => 'nav nav-pills']);
            case 'links':
                return HTML::links($this->links(), ['class' => 'links inline']);
            case 'rawtitle':
                // Raw fields without markup. Usage: during edit or etc.!
				return parent::__get('title');
            case 'rawteaser':
                // Raw fields without markup. Usage: during edit or etc.!
                return parent::__get('teaser') ?: '';
            case 'rawbody':
                // Raw fields without markup. Usage: during edit or etc.!
                return parent::__get('body') ?: '';
            case 'rawurl':
                return Route::get($this->type)->uri(['id' => $this->id, 'action' => 'view']);
            case 'rawimage':
                // Raw fields without path. Usage: during edit or etc.!
				return parent::__get('image');
            case 'url':
				return ($path = Path::load($this->rawurl)) ? $path['alias'] : $this->rawurl;
            case 'edit_url':
                return Route::get($this->type)->uri(['id' => $this->id, 'action' => 'edit']);
            case 'delete_url':
                return Route::get($this->type)->uri(['id' => $this->id, 'action' => 'delete']);
            case 'image':
                return $this->rawimage ? $this->_image_url . $this->rawimage : null;
            case 'count_comments':
                return (int) DB::select([DB::expr('COUNT(*)'), 'count_comments'])
					->from('comments')
					->where('status', '=', 'publish')
					->where('post_id', '=', $this->id)
					->execute()
                    ->get('count_comments');
        }

        return parent::__get($column);
	}

	/**
	 * List of status
	 *
	 * @return  array  Statuses
	 * @uses    Module::action
	 */
    public static function status(): array
    {
        $states = [
            'archive' => __('Archive'),
            'draft' => __('Draft'),
            'private' => __('Private'),
            'publish' => __('Published'),
        ];

        return Module::action('post_status', $states);
	}

	/**
	 * List of links
	 *
	 * @return  array  Links
	 *
	 * @uses    Module::action
	 * @uses    Request::current
	 * @uses    Request::uri
	 */
    public function links(): array
    {
        $links = [
            'more' => ['link' => $this->url, 'name' => __('Read More')],
            'edit' => ['link' => $this->edit_url, 'name' => __('Edit')],
            'delete' => ['link' => $this->delete_url, 'name' => __('Delete')],
        ];

		// Unset read more link on full page view
        if (Request::current()->uri() == $this->url) {
			unset($links['more']);
		}

        return Module::action('post_links', $links);
	}

	/**
	 * Bulk actions
	 *
     * @param bool $list true for dropdown for bulk actions
     * @param string $type Type of post
	 * @return  mixed    States
	 * @uses    Post::bulk_update
	 * @uses    Post::bulk_convert
	 * @uses    Module::action
	 */
    public static function bulk_actions(bool $list = false, string $type = 'post')
	{
        $states = [
            'publish' => [
                'label' => __('Publish'),
                'callback' => 'Post::bulk_update',
                'arguments' => ['updates' => ['status' => 'publish']],
            ],
            'unpublish' => [
                'label' => __('Unpublish'),
                'callback' => 'Post::bulk_update',
                'arguments' => ['updates' => ['status' => 'draft']],
            ],
            'promote' => [
                'label' => __('Promote to front page'),
                'callback' => 'Post::bulk_update',
                'arguments' => ['updates' => ['status' => 'publish', 'promote' => 1]],
            ],
            'demote' => [
                'label' => __('Demote from front page'),
                'callback' => 'Post::bulk_update',
                'arguments' => ['updates' => ['promote' => 0]],
            ],
            'sticky' => [
                'label' => __('Make sticky'),
                'callback' => 'Post::bulk_update',
                'arguments' => ['updates' => ['sticky' => 1]],
            ],
            'unsticky' => [
                'label' => __('Remove stickiness'),
                'callback' => 'Post::bulk_update',
                'arguments' => ['updates' => ['sticky' => 0]],
            ],
            'delete' => [
                'label' => __('Delete'),
                'callback' => null,
            ],
            'ct_page' => [
                'label' => __('Convert to @page', ['@page' => __('Page')]),
                'callback' => 'Post::bulk_convert',
                'arguments' => ['actions' => ['page']],
            ],
            'ct_blog' => [
                'label' => __('Convert to @blog', ['@blog' => __('Blog')]),
                'callback' => 'Post::bulk_convert',
                'arguments' => ['actions' => ['blog']],
            ],
            'ct_forum' => [
                'label' => __('Convert to @forum', ['@forum' => __('Forum')]),
                'callback' => 'Post::bulk_convert',
                'arguments' => ['actions' => ['forum']],
            ],
        ];

		// Allow module developers to override
		$values = Module::action('post_bulk_actions', $states);

        if ($list) {
            $options = ['' => __('Bulk Options')];
            foreach ($values as $operation => $array) {
                if ($operation == "ct_$type") continue;
				$options[$operation] = $array['label'];
			}

			return $options;
		}

		return $values;
	}

    /**
     * Bulk update posts
     *
     * Usage:
     * ~~~
     * Post::bulk_update(array(1, 2, 3, ...), array('status' => 'publish', 'promote' => 1), 'blog');
     * ~~~
     *
     * @param array $ids Array of post id's
     * @param array $actions Array of post actions
     * @param string $type Type of post
     * @throws Kohana_Exception
     */
    public static function bulk_update(array $ids, array $actions, string $type = 'post')
	{
        $posts = ORM::factory(ucfirst($type))
			->where('id', 'IN', $ids)
			->find_all();

        foreach ($posts as $post) {
            foreach ($actions as $name => $value) {
				$post->$name = $value;
			}
			$post->save();
		}
	}

    /**
     * Bulk delete posts
     *
     * Example:
     * ~~~
     * Post::bulk_delete(array(1, 2, 3, ...), 'blog');
     * ~~~
     *
     * @param array $ids Array of post id's
     * @param string $type Type of post
     * @throws Kohana_Exception
     */
    public static function bulk_delete(array $ids, string $type = 'post')
	{
        $posts = ORM::factory(ucfirst($type))
			->where('id', 'IN', $ids)
			->find_all();

        foreach ($posts as $post) {
            /** @var Model_Post $post */
            $post->delete(true);
		}
	}

    /**
     * Bulk convert post type(s)
     *
     * Example:
     * ~~~
     * Post::bulk_convert(array(1, 2, 3, ...), 'blog');
     * ~~~
     *
     * @param array $ids Array of post id's
     * @param array $actions Array of post type (new type)
     * @param string $type Type of post
     * @uses    Path::delete
     * @throws Kohana_Exception
     */
    public static function bulk_convert(array $ids, array $actions, string $type)
	{
		$new_type = (string) $actions[0];

        $posts = ORM::factory(ucfirst($type))
			->where('id', 'IN', $ids)
			->find_all();

        foreach ($posts as $post) {
			// Delete the path aliases associated with this object
            Path::delete(['source' => $post->rawurl]);

			// Remove the previous terms relationship
			$post->remove('terms');

			// Remove the previous tags relationship
			$post->remove('tags');

			// Update the type column in comments
            DB::update('comments')
                ->set(['type' => $new_type])
                ->where('post_id', '=', $post->id)
                ->execute();

			// Set the post type to new type
			$post->type = $new_type;

			// Be sure unpublish the converted posts
			$post->status  = 'draft';
			$post->promote = 0;
			$post->sticky  = 0;

			// Finally update the object
			$post->save();
		}
	}

    /**
     * Display widgets inline of post body
     *
     * @param string $content The post content
     * @param string $region The widget's region name
     * @return  string  The replaced content with widgets
     * @throws Cache_Exception
     * @throws Kohana_Exception
     * @uses    Widgets::render
     */
    public static function widgets(string $content, string $region = 'post_inline'): string
    {
		// Save some cpu cycles, when the content is empty
        if (empty($content)) {
			return $content;
		}

		// We found special tag, so don't set widgets!
		// Just return the content
        if (strpos($content, self::NO_WIDGETS_TAG) !== false) {
			return $content;
		}

        $poses = [];
        $lastPos = -1;
        $repChar = "<p";

		// if we didn't find a p tag, try br tag
        if (strpos($content, "<p") === false) {
            $repChar = "<br";
		}

        while (strpos($content, $repChar, $lastPos + 1) !== false) {
            $lastPos = strpos($content, $repChar, $lastPos + 1);
            $poses[] = $lastPos;
		}

		// Cut the doc in half, so the widgets don't go past the end of the article.
        $pickMe = $poses[ceil(count($poses) / 2) - 1];

		$widgets     = Widgets::instance()->render($region);
        $replaceWith = $widgets ? '<div id="' . $region . '" class="clear-block">' . $widgets . '</div>' : null;
        $content = substr_replace($content, $replaceWith . $repChar, $pickMe, 2);

		// save some memory
        unset($poses, $lastPos, $repChar, $half, $pickMe, $widgets, $replaceWith);

		return $content;
	}

    /**
     * Dynamic per post cache for performance
     *
     * @param int $id The post ID
     * @param string $type The post type
     * @param object $config The post type config object
     * @return ORM $post The post object
     * @throws Cache_Exception
     * @throws HTTP_Exception
     * @throws Kohana_Exception
     * @throws View_Exception
     */
    public static function dynamicCache(int $id, string $type, $config): ORM
	{
        $cache = Cache::instance();
        $use_cache = (bool) $config->get('use_cache', false);
        $post = $use_cache ? $cache->get($type . ':' . $type . '-' . $id, false) : false;

        if (empty($post)) {
            $post = ORM::factory(ucfirst($type), $id);

            if (!$post->loaded()) {
				throw HTTP_Exception::factory(404, 'Attempt to access non-existent post.');
			}

			$post->content = View::factory($type."/body")->set('config', $config)->bind('post', $post)->render();

            if ($use_cache) {
                $data = [];
				$data['author']     = (int)$post->author;
				$data['status']     = $post->status;
				$data['title']      = $post->title;
				$data['comment']    = $post->comment;
				$data['rawurl']     = $post->rawurl;
				$data['url']        = $post->url;
				$data['edit_url']   = $post->edit_url;
				$data['delete_url'] = $post->delete_url;
				$data['id']         = (int)$post->id;
				$data['type']       = $post->type;
				$data['image']      = $post->image;
				$data['content']    = (string) $post->content;

                $cache->set($type . ':' . $type . '-' . $id, (object) $data, Date::WEEK);
			}
		}

		return $post;
	}

    /**
     * Gets recent articles (post, page, blog, etc.)
     *
     * Return false if articles not found
     *
     * @param array $args Array of arguments. Overrides defaults
     * @return  mixed
     * @throws Cache_Exception
     * @throws Kohana_Exception
     * @since   1.1.0
     * @uses    Post::status
     * @uses    System::parse_args
     * @uses    Cache::get
     * @uses    Cache::set
     */
    public static function recent_posts(array $args = [])
	{
        $default = [
            'limit' => 10,
            'offset' => 0,
            'type' => 'post',
            'orderBy' => 'created',
            'order' => 'DESC',
            'status' => implode(',', array_keys(Post::status())),
            'use_cache' => true,
            'as_array' => true,
        ];

		$params = (object) System::parse_args($args, $default);
        $cache = Cache::instance();
        $post = $params->use_cache ? $cache->get('post:recent_' . $params->type) : null;

        if (empty($post)) {
            $post = ORM::factory(ucfirst($params->type))
						->where('status', 'IN', $params->status)
                ->order_by($params->orderBy, $params->order)
						->limit($params->limit)
						->offset($params->offset)
						->find_all();

            if ($params->as_array) {
				$post->as_array();
			}

            if ($params->use_cache) {
                $cache->set('post:recent_' . $params->type, $post, Date::HOUR);
			}
		}

        return !empty($post) ? $post : false;
	}

	/**
	 * Deletes the primary image; used during upload and delete
	 *
	 * @return Post
	 */
    protected function _delete_image(): Post
    {
        if ($this->rawimage && file_exists($this->_image_path . $this->rawimage)) {
			@unlink($this->_image_path.$this->rawimage);
		}

		return $this;
	}
}
