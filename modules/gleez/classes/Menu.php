<?php

/**
 * Core Menu Class
 *
 * This class can be used to easily build out a menu in the form
 * of an unordered list. You can add any attributes you'd like to
 * the list, and each list item has special classes to help you style it.
 *
 * @package    Gleez\Menu
 * @author     Gleez Team
 * @author     1.2.0
 * @copyright  (c) 2011-2015 Gleez Technologies
 */
class Menu
{
	/**
	 * Associative array of list items
	 * @var array
	 */
    protected $items = [];

	/**
	 * Associative array of attributes for list
	 * @var array
	 */
    protected $attributes = [];

    /**
     * Creates and returns a new menu object
     *
     * @param array|null $items Array of list items (instead of using add() method)
     * @return Menu
     */
    public static function factory(array $items = null): Menu
    {
		return new static($items);
	}

    /**
     * Constructor, globally sets $items array
     *
     * @param array|null $items Array of list items (instead of using add() method)
     */
    public function __construct(array $items = null)
	{
		$this->items   = $items;
	}

    /**
     * Add's a new list item to the menu. if parent_id is passed will add as child
     *
     * @param string $id Unique id
     * @param string $title Title of link
     * @param string $url URL (address) of link
     * @param string $descp Additional text of link
     * @param array|null $params Params of the item to handle logic
     * @param string|null $image Menu icon
     * @param string|null $parent_id Parent ID of the link
     * @param Menu|null $children Instance of class that contain children
     * @return Menu
     */
    public function add(string $id, string $title, string $url, string $descp = '', array $params = null, string $image = null, string $parent_id = null, Menu $children = null): Menu
    {
        if ($parent_id) {
			$this->items = static::add_child($parent_id, $this->items, $id, $title, $url, $descp, $params, $image, $children);
        } else {
            $this->items[$id] = [
                'title' => $title,
                'url' => $url,
                'children' => ($children instanceof Menu) ? $children->get_items() : null,
                'access' => true, // @todo
                'descp' => $descp,
                'params' => $params,
                'image' => $image
            ];
		}

		return $this;
	}

	/**
	 * Remove an item from the menu
	 *
     * @param string $target_id ID of link
     * @param bool $parent_id Parent ID of link
	 * @return  Menu
	 */
    public function remove(string $target_id, bool $parent_id = false): Menu
    {
        if ($parent_id) {
			$this->items = static::remove_child($target_id, $this->items);
        } elseif (isset($this->items[$target_id])) {
			unset($this->items[$target_id]);
		}

		return $this;
	}

	/**
	 * Change an item title of this menu
	 *
     * @param string $target_id ID of link item
     * @param string $title New Title for the item
     * @param bool $parent_id Parent ID of link
	 * @return  Menu
	 */
    public function set_title(string $target_id, string $title, bool $parent_id = false): Menu
    {
        if ($parent_id) {
			$this->items = static::change_title_url($target_id, $this->items, $title);
        } elseif (isset($this->items[$target_id])) {
            $this->items[$target_id]['title'] = $title;
		}

		return $this;
	}

	/**
     * Change an item URL of this menu.
	 *
     * @param string $target_id ID of link
     * @param string $url New URL of the item
     * @param bool $parent_id Parent ID of link
	 * @return  MENU
	 */
    public function set_url(string $target_id, string $url, bool $parent_id = false): Menu
    {
        if ($parent_id) {
			$this->items = static::change_title_url($target_id, $this->items, $url, 'url');
        } elseif (isset($this->items[$target_id])) {
            $this->items[$target_id]['url'] = $url;
		}

		return $this;
	}

    /**
     * Renders the HTML output for the menu
     *
     * @param array|null $attributes Associative array of html attributes
     * @param array|null $items The parent item's array, only used internally
     * @return  string  HTML unordered list
     * @throws Kohana_Exception
     */
    public function render(array $attributes = null, array $items = null): string
    {
		static $i;

		$items = empty($items) ? $this->items : $items;
		$attributes = empty($attributes) ? $this->attributes : $attributes;

        if (empty($items)) {
            return '';
        }

		$i++;

		//This attribute detects we're in nav or widget for styling
		$is_widget	= isset($attributes['widget']);
		if($is_widget) unset($attributes['widget']);

		$attributes['class'] = empty($attributes['class']) ? 'level-'.$i : $attributes['class'].' level-'.$i;
		$menu = '<ul'.HTML::attributes($attributes).'>';
		$num_items = count($items);
		$_i = 1;

        foreach ($items as $key => $item) {
            $has_children = count($item['children'] ?? []);
            $classes = null;
            $attributes = [];
            $caret = null;

			// Add first, last and parent classes to the list of links to help out themers.
			if ($_i == 1)          $classes[] = 'first';
			if ($_i == $num_items) $classes[] = 'last';
            if ($has_children) {
				$classes[] = 'parent dropdown';
				$attributes[] = 'dropdown-toggle collapsed';
				if($i == 2) $classes[] = 'dropdown-submenu';
			}

			// Check if the menu item URI is or contains the current URI
            $active = HTML::is_active($item['url']);
            if (!$active && $has_children) {
                $active = static::hasActiveChild($item['children']);
            }

            if ($active) {
				$classes[] = 'active';
				$attributes[] = 'active';
            }

            if (!empty($classes)) {
                $classes = HTML::attributes(['class' => implode(' ', $classes)]);
			}

            if (!empty($attributes)) {
                $attributes = ['class' => implode(' ', $attributes)];
			}

            $id = HTML::attributes(['id' => 'menu-' . $key]);

			//Twitter bootstrap attributes
            $class = '';
            if ($has_children) {
				$attributes['data-toggle'] = 'dropdown';
				$item['url'] = '#';
				$caret = ($i == 2) ? '': '<b class="caret"></b>';
				$class = 'dropdown-menu';
			}

            // Twitter bootstrap use collapse for widget menu children.
            if ($has_children && $is_widget) {
				$attributes['data-toggle'] = 'collapse';
				$attributes['data-parent'] = '#menu-'.$key;
				$item['url'] ='#collapse-'.$key;
				$class = 'panel-collapse collapse';
                $caret = ($i == 2) ? '' : '<i class="fa fas fa-chevron-down submenu"></i>';
			}

			//set title
            $title = isset($item['image']) ? '<i class="fa fa-fw ' . $item['image'] . '"></i>' : '';
			// localize item menu
            $title .= '<span>' . HTML::chars(__($item['title'])) . $caret . '</span>';

            if (!empty($item['descp'])) {
				// localize item desc
                $title .= '<span class="menu-descp">' . HTML::chars(__($item['descp'])) . '</span>';
				
			}

			$menu .= '<li'.$classes.'  ' .$id. '>'.HTML::anchor($item['url'], $title, $attributes);

            if ($has_children) {
                $menu .= $this->render(['class' => $class, 'id' => 'collapse-' . $key], $item['children']);
			}

			$_i++;
			$menu .= '</li> ';
		}

		$menu .= '</ul>';
		$i--;

		return $menu;
	}

	/**
	 * Renders the HTML output for menu without any attributes or active item
	 *
	 * @return   string
	 */
	public function __toString()
	{
        try {
			return $this->render();
        } catch (Exception $e) {
			return $e->getMessage();
		}
	}

	/**
	 * Nicely outputs contents of $this->items for debugging info
	 *
	 * @return   string
	 */
    public function debug(): string
    {
		return Debug::vars($this->items);
	}

	/**
	 * Nicely outputs contents of $this->items as array
	 *
	 * @return array
	 */
    public function get_items(): ?array
    {
		return $this->items;
	}

    /**
     * Static method to display menu based on its unique name.
     *
     * @param string $name The name of the menu
     * @param array $attr The CSS class or ID array
     * @return string
     * @throws Kohana_Exception
     */
    public static function links(string $name, array $attr = ['class' => 'menus']): ?string
    {
        $menu = static::buildMenu($name);

        if (!$menu) {
            return null;
        }

		// Enable developers to override menu
		Module::event('menus', $menu);
        Module::event("menus_$name", $menu);

		return $menu->render( $attr );
	}

    /**
     * Static method to return menu object based on its unique name.
     *
     * @param string $name The name of the menu
     * @return object Menu
     * @throws Kohana_Exception
     */
    public static function items(string $name)
	{
        $menu = static::buildMenu($name);

        if (!$menu) {
            return null;
        }

		// Enable developers to override menu
		Module::event('menus_items', $menu);
        Module::event("menus_items_$name", $menu);

		return $menu;
	}

    /**
     * Build menu from cache or database.
     *
     * @param string $name The name of the menu
     * @return Menu|null
     * @throws Kohana_Exception
     */
    private static function buildMenu(string $name): ?Menu
    {
        $cache = Cache::instance();

        if (!$items = $cache->get('menus:' . $name)) {
            $menu = ORM::factory('Menu')->where('name', '=', $name)->find()->as_array();
            if (!$menu) {
                return null;
            }

            $menuItems = ORM::factory('Menu')
                ->where('lft', '>', $menu['lft'])
                ->where('rgt', '<', $menu['rgt'])
                ->where('scp', '=', $menu['scp'])
                ->where('active', '=', 1)
                ->order_by('lft', 'ASC')
                ->find_all();

            $items = [];
            foreach ($menuItems as $item) {
                $items[] = $item->as_array();
            }

            if (empty($items)) {
                return null;
            }

            $cache->set('menus:' . $name, $items, Date::DAY);
        }

        // Initiate menu object
        $menu = static::factory();

        // Start with an empty $right stack
        $stack = [];

        foreach ($items as &$item) {
            // Check if we should remove a node from the stack
            while (count($stack) > 0 && $stack[count($stack) - 1]['rgt'] < $item['rgt']) {
                array_pop($stack);
            }

            if (count($stack) > 0) {
                $menu->add($item['name'], $item['title'], $item['url'], $item['descp'], $item['params'], $item['image'], $stack[count($stack) - 1]['name']);
            } else {
                $menu->add($item['name'], $item['title'], $item['url'], $item['descp'], $item['params'], $item['image']);
            }

            $stack[] = &$item;
        }

        // Unset the stack array to free up memory
        unset($stack);

        return $menu;
    }

    /**
     * Check whether any descendant menu item matches the current request.
     *
     * @param array $items The child items to inspect
     * @return bool
     * @throws Kohana_Exception
     */
    private static function hasActiveChild(array $items): bool
    {
        foreach ($items as $item) {
            if (!empty($item['children']) && static::hasActiveChild($item['children'])) {
                return true;
            }

            if (HTML::is_active($item['url'])) {
                return true;
            }
        }

        return false;
    }

	/**
	 * Private method to change menu based on its unique name
	 *
     * @param string $needle The name of the menu
	 * @param   array    $array  The array of items
     * @param string $string The new value
     * @param string $op The action title/url to change
	 *
	 * @return  array
	 */
    private static function change_title_url(string $needle, array $array, string $string, string $op = 'title'): array
    {
        foreach ($array as $key => $value) {
			# Check for val
            if ($key == $needle) {
                if ($op == 'title') $array[$key]['title'] = $string;
                if ($op == 'url') $array[$key]['url'] = $string;

				return $array;
			}

            if (isset($value['children'])) {
				$array[$key]['children'] = static::change_title_url($needle, $value['children'], $string, $op);
			}
		}

		return $array;
	}

    /**
     * Private method to add menu based on its parent's unique name
     *
     * @param string $needle The parent unique name of the menu
     * @param array $array The array of items
     * @param string $id The new id of menu
     * @param string $title The new title
     * @param string $url The new url
     * @param string|bool $descp The additional text of url
     * @param array|null $params The new params
     * @param string|null $image The image or icon of url
     * @param Menu|null $children The new children
     * @return array
     */
    private static function add_child(string $needle, array $array, string $id, string $title, string $url, $descp = false, array $params = null, string $image = null, Menu $children = null): array
    {
        foreach ($array as $key => $value) {
            if ($key == $needle) {
                $array[$key]['children'][$id] = [
                    'title' => $title,
                    'url' => $url,
                    'children' => ($children instanceof Menu) ? $children->get_items() : null,
                    'access' => true, // @todo
                    'descp' => $descp,
                    'params' => $params,
                    'image' => $image
                ];

				return $array;
			}

            if (isset($value['children'])) {
				$array[$key]['children'] = static::add_child($needle, $value['children'], $id, $title, $url, $descp, $params, $image, $children);
			}
		}

		return $array;
	}

	/**
	 * private method to remove a child menu based on its unique name
	 *
     * @param string $needle The name of the menu
	 * @param   array    $array  The array of items
	 * @return  array
	 */
    private static function remove_child(string $needle, array $array): array
    {
        foreach ($array as $key => $value) {
            if ($key == $needle) {
				unset($array[$key]);

				return $array;
			}

            if (isset($value['children'])) {
				$array[$key]['children'] = static::remove_child($needle, $value['children']);
			}
		}

		return $array;
	}

}
