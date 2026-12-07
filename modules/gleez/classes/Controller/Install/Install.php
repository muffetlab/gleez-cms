<?php

/**
 * Gleez Installer
 *
 * @package    Gleez\Install
 * @author     Gleez Team
 * @version    1.4.0
 * @copyright  (c) 2011-2014 Gleez Technologies
 */
class Controller_Install_Install extends Controller_Template
{
	/**
	 * Page template
	 * @var View
	 */
	public $template = 'install/template';

	/**
	 * All routes
	 * @var Route
	 */
	protected $_media;

	/**
	 * Current session data
	 * @var Session
	 */
	protected $_session;

	/**
	 * MySQL server version detected by the latest check_database call
	 * @var string
	 */
	private $mysqlVersion = '';

    /**
     * The before() method is called before controller action
     *
     * @throws Kohana_Exception
     * @uses  Session::destroy
     * @uses  Session::instance
     * @uses  Route::get
     */
	public function before()
	{
        if ($this->request->action() === 'media') {
			// Do not template media files
            $this->auto_render = false;
        } else {
			// Grab the necessary routes
			$this->_media = Route::get('install/media');
		}

		parent::before();

        if ($this->request->action() === 'index') {
			Session::instance('cookie')->destroy();
		}

        if ($this->auto_render) {
			$this->_session = Session::instance('cookie');
            $this->template->menu = [
                __('Welcome'),
                __('System Check'),
                __('Database'),
                __('Install'),
                __('Finish')
            ];
		}
	}

    /**
     * The after() method is called after controller action
     *
     * @throws Kohana_Exception
     * @uses  Route::uri
     */
	public function after()
	{
        if ($this->auto_render) {
			// Add styles
            $this->template->styles = [
                $this->_media->uri(['file' => 'css/bootstrap.min.css']) => 'screen',
                $this->_media->uri(['file' => 'css/install.css']) => 'screen',
            ];

            $this->template->logo = $this->_media->uri(['file' => 'images/logo.png']);
            $this->template->link = $this->_media->uri(['file' => 'icons/favicon.ico']);

			// Do some CSS magic to page class
            $classes = [];
			$classes[] = I18n::$lang;
			$classes[] = $this->request->controller();
			$classes[] = $this->request->action();

			$page_class = implode(' ', array_unique(array_map('trim', $classes)));

			// Bind the generic page variables
			$this->template->set('lang', I18n::$lang)
						->set('page_class', $page_class);

		}

		parent::after();
	}

    /**
     * ## First step of installation
     *
     * Welcome page
     *
     * @throws Kohana_Exception
     * @uses  Route::get
     * @uses  Route::uri
     * @uses  HTML::anchor
     */
	public function action_index()
	{
		$this->template->title = __('Install');

		$this->template->_activity = __('20');
        $this->template->menu = [
            HTML::anchor(Route::get('install')->uri(), __('Welcome')),
            __('System Check'),
            __('Database'),
            __('Install'),
            __('Finish')
        ];

		$this->template->content = new View('install/welcome');
	}

    /**
     * @throws View_Exception
     * @throws Kohana_Exception
     */
    public function action_systemcheck()
	{
		$this->template->title =  __('System Check');
		$this->template->_activity = __('40');
        $this->template->menu = [
            HTML::anchor(Route::get('install')->uri(), __('Welcome')),
            HTML::anchor(Route::get('install')->uri(['action' => 'systemcheck']), __('System Check')),
            __('Database'),
            __('Install'),
            __('Finish')
        ];

		!file_exists(APPPATH . "cache") && System::mkdir(APPPATH . "cache");
		!file_exists(APPPATH . "config") && System::mkdir(APPPATH . "config");
		!file_exists(APPPATH . "logs") && System::mkdir(APPPATH . "logs");
		!file_exists(APPPATH . "uploads") && System::mkdir(APPPATH . "uploads");
		!file_exists(APPPATH . "media") && System::mkdir(APPPATH . "media");
		!file_exists(APPPATH . "media/pictures") && System::mkdir(APPPATH . "media/pictures");
		!file_exists(DOCROOT . "media") && System::mkdir(DOCROOT . "media");
		!file_exists(DOCROOT . "media/css") && System::mkdir(DOCROOT . "media/css");
		!file_exists(DOCROOT . "media/js") && System::mkdir(DOCROOT . "media/js");

		$view = View::factory('install/systemcheck', System::check());

        if (
            $view->php_version
            && $view->mysqli
            && $view->system_directory
            && $view->application_directory
            && $view->modules_directory
            && $view->config_writable
            && $view->cache_writable
            && $view->pcre_utf8
            && $view->pcre_unicode
            && $view->reflection_enabled
            && $view->filters_enabled
            && $view->iconv_loaded
            && $view->spl_autoload_register
            && $view->simpleXml
            && $view->json_encode
            && $view->mbstring
            && $view->ctype_digit
            && $view->uri_determination
            && $view->gd_info
        ) {
            $this->request->redirect(Route::get('install')->uri(['action' => 'database']));

        } else {
			$this->template->error = __('Gleez may not work correctly with your environment.');
		}

		$this->template->content = $view;
	}

    /**
     * @throws View_Exception
     * @throws Kohana_Exception
     */
    public function action_database()
	{
        $action = Route::get('install')->uri(['action' => 'database']);
		$view = View::factory('install/database')
					->bind('form', $form)
					->set('action', $action);

		$this->template->content = $view;

		$this->template->title = __('Database Configuration');
		$this->template->_activity = __('60');
        $this->template->menu = [
            HTML::anchor(Route::get('install')->uri(), __('Welcome')),
            HTML::anchor(Route::get('install')->uri(['action' => 'systemcheck']), __('System Check')),
            HTML::anchor(Route::get('install')->uri(['action' => 'database']), __('Database')),
            __('Install'),
            __('Finish')
        ];

        $form = [
            'user' => '',
            'pass' => '',
            'hostname' => 'localhost',
            'database' => 'gleezcms',
            'table_prefix' => 'gl_'
        ];

        if (isset($_POST['db'])) {
            $data = [
                'user' => $username = $_POST['user'],
                'pass' => $password = $_POST['pass'],
                'hostname' => $hostname = $_POST['hostname'],
                'database' => $database = $_POST['database'],
                'table_prefix' => $_POST['table_prefix']
            ];

            try {
				$this->check_database($username, $password, $hostname, $database);

				$this->_session->set('database_data', $data);

                $this->request->redirect(Route::get('install')->uri(['action' => 'install']));
            } catch (Exception $e) {
				$form = Arr::overwrite($form, $_POST);
				$error = $e->getMessage();

                switch ($error) {
					case 'access':
						$this->template->error = __('Wrong username or password');
					break;
					case 'unknown_host':
						$this->template->error = __('Could not find the host');
					break;
					case 'connect_to_host':
						$this->template->error = __('Could not connect to host');
					break;
					case 'select':
						$this->template->error = __('Could not select the database');
					break;
					case 'version':
                        $this->template->error = __(
                            'Gleez requires at least MySQL version 5.0.0. You\'re using version :version',
                            [':version' => $this->mysqlVersion]
                        );
					break;
					default:
						$this->template->error = $error;
				}
			}
		}
	}

    /**
     * @throws Kohana_Exception
     */
    public function action_install()
	{
		$config = $this->_session->get('database_data');

		$this->template->title = __('Install');
		$this->template->content = '';
		$this->template->_activity = __('80');
        $this->template->menu = [
            HTML::anchor(Route::get('install')->uri(), __('Welcome')),
            HTML::anchor(Route::get('install')->uri(['action' => 'systemcheck']), __('System Check')),
            HTML::anchor(Route::get('install')->uri(['action' => 'database']), __('Database')),
            HTML::anchor(Route::get('install')->uri(['action' => 'install']), __('Install')),
            __('Finish')
        ];

        try {
			$this->unpack_sql($config);
            $this->request->redirect(Route::get('install')->uri(['action' => 'finalize']));
        } catch (Exception $e) {
			$this->template->error = $e->getMessage();
			$this->template->content = __('Please fix the errors!');
		}

	}

    /**
     * @throws View_Exception
     * @throws Kohana_Exception
     */
    public function action_finalize()
	{
		$data = $this->_session->get('database_data');
		$this->template->_activity = __('80');
        $this->template->menu = [
            HTML::anchor(Route::get('install')->uri(), __('Welcome')),
            HTML::anchor(Route::get('install')->uri(['action' => 'systemcheck']), __('System Check')),
            HTML::anchor(Route::get('install')->uri(['action' => 'database']), __('Database')),
            HTML::anchor(Route::get('install')->uri(['action' => 'install']), __('Install')),
            HTML::anchor(Route::get('install')->uri(['action' => 'finalize']), __('Finish')),
        ];

        if (isset($data)) {
            if (!$this->create_database_config($data['user'], $data['pass'], $data['hostname'], $data['database'], $data['table_prefix'])) {
                $this->template->error = __("Couldn't create application/config/database.php");
			}

			$password = $this->add_user();
			chmod(APPPATH.'config/database.php', 0444);

            $admin_user = Route::get('admin/user')->uri(['action' => 'edit', 'id' => 2]);
            $admin_url = Route::get('user')->uri(['action' => 'login']) . URL::query(['destination' => $admin_user]);

			$this->template->title = __('Success!');
			$this->template->_activity = __('100');
            $this->template->content = View::factory('install/finalize', [
                'password' => $password,
                'admin_url' => $admin_url
            ]);
        } else {
			$this->request->redirect(Route::get('install')->uri());
		}
	}

    /**
     * @throws Exception
     */
    public function check_database($username, $password, $hostname, $database): bool
    {
        try {
            // Connect in exception mode so failures behave the same on every supported PHP version
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $link = mysqli_connect($hostname, $username, $password);
        } catch (mysqli_sql_exception $e) {
            // Classify by error code: localized server messages may be garbled on the utf-8 page
            switch ($e->getCode()) {
                case 1044:
                case 1045:
                    throw new Exception('access');
                case 2005:
                    throw new Exception('unknown_host');
                default:
                    // DNS resolution failures report 2002 with a getaddrinfo message on some platforms
                    if (strpos($e->getMessage(), 'getaddrinfo') !== false) {
                        throw new Exception('unknown_host');
                    }
                    // 2002 and 2003 (server unreachable) and any other driver failure
                    throw new Exception('connect_to_host');
            }
        } finally {
            // Restore the legacy return-value mode for the remaining calls below
            mysqli_report(MYSQLI_REPORT_OFF);
        }

        $this->mysqlVersion = $this->mysql_version($link);

        if (!version_compare($this->mysqlVersion, '5.0.0', '>=')) {
			throw new Exception('version');
		}

        if (mysqli_select_db($link, $database)) {
            return true;
        } else {
            mysqli_query($link, "CREATE DATABASE `$database`");

            if (!mysqli_select_db($link, $database)) {
				throw new Exception('select');
			}
		}

        return true;
	}

    /**
     * @throws View_Exception
     */
    public function create_database_config($username, $password, $hostname, $database, $table_prefix): bool
    {
		$config = new View('install/config');

		$config->type	  = 'MySQLi';
		$config->user     = $username;
		$config->password = $password;
		$config->host     = $hostname;
		$config->dbname   = $database;
		$config->prefix   = $table_prefix;
		$config->port     = '';

		return file_put_contents(APPPATH.'config/database.php', $config->render()) !== false;
	}

	private function mysql_version($link)
	{
		$result = mysqli_query($link, "SHOW VARIABLES WHERE variable_name = \"version\"");
		$row = mysqli_fetch_object($result);

		return $row->Value;
	}

    /**
     * @throws Exception
     */
    private function unpack_sql($config): void
    {
        $prefix = $config['table_prefix'];
		$buf = null;
        $version = serialize(Gleez::VERSION);

        $link = mysqli_connect($config['hostname'], $config['user'], $config['pass']);
        mysqli_select_db($link, $config['database']);

        $sql_file = MODPATH . 'gleez/sql/install.sql';

        foreach (file($sql_file) as $line) {
			$buf .= trim($line);
            if (preg_match("/;$/", $buf)) {
                // Replace the version token before table prefix expansion
                $sql = str_replace('{version}', $version, $buf);

                if (!mysqli_query($link, $this->prepend_prefix($prefix, $sql))) {
                    throw new Exception(mysqli_error($link));
                }
				$buf = "";
			}
		}
    }

	private function prepend_prefix($prefix, $sql)
	{
        return preg_replace("#{([a-zA-Z0-9_]+)}#", $prefix . '$1', $sql);
	}

    /**
     * @throws Kohana_Exception
     */
    private function add_user(): string
    {
		$config = $this->_session->get('database_data');
        $link = mysqli_connect($config['hostname'], $config['user'], $config['pass']);

        mysqli_select_db($link, $config['database']);

        $prefix = trim($config['table_prefix']);
		$time   = time();

		// Gleez Private Key
		$key  = sha1(uniqid(mt_rand(), true)) . md5(uniqid(mt_rand(), true));
		$skey = serialize($key);
		$sql  = "UPDATE `{$prefix}config` SET `config_value` = '$skey' WHERE `group_name` = 'site' AND `config_key` = 'gleez_private_key'";
		mysqli_query($link, $sql);

		// Auth Hash Key
		$aKey  = sha1(uniqid(mt_rand(), true)) . md5(uniqid(mt_rand(), true));
		$aSkey = serialize($aKey);
		$aSql  = "UPDATE `{$prefix}config` SET `config_value` = '$aSkey' WHERE `group_name` = 'site' AND `config_key` = 'auth_hash_key'";
		mysqli_query($link, $aSql);

		// Update user
        $algo = Kohana::$config->load('auth')->get('hash_method', '');
        $password = Text::random('alnum');
        $pass = hash_hmac($algo, $password, $aKey);
		mysqli_query($link, "UPDATE `{$prefix}users` SET `pass` = '$pass', `created` = $time, `updated` = $time WHERE `id` = 2");

		return $password;
	}

}
