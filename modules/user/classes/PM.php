<?php

/**
 * Private Message Helper
 *
 *
 * @package    Gleez\Helpers
 * @author     Gleez Team
 * @version    1.0.0
 * @copyright  (c) 2011-2014 Gleez Technologies
 */
class PM
{
	/**
	 * Inbox virtual folder name.
	 * Can be used when determining the type of messages received.
     * @var int
	 */
	const INBOX = 0x01;

	/**
	 * Outbox virtual folder name.
	 * Can be used when determining the type of messages received.
     * @var int
	 */
	const OUTBOX = 0x02;

	/**
	 * Drafts virtual folder name.
	 * Can be used when determining the type of messages received.
     * @var int
	 */
	const DRAFTS = 0x03;

	/**
	 * Message status - read
     * @var string
	 */
	const STATUS_READ = 'read';

	/**
	 * Message status - unread
     * @var string
	 */
	const STATUS_UNREAD = 'unread';

	/**
	 * Message status - draft
     * @var string
	 */
	const STATUS_DRAFT = 'draft';

	/**
	 * Bulk Actions
	 *
     * @param bool $list true for dropdown for bulk actions
	 * @return  mixed
	 * @uses    Module::action
	 */
    public static function bulk_actions(bool $list = false)
	{
        $states = [
            'read' => [
                'label' => __('Mark as read'),
                'callback' => 'PM::bulk_update',
                'arguments' => ['updates' => ['status' => self::STATUS_READ]],
            ],
            'unread' => [
                'label' => __('Mark as unread'),
                'callback' => 'PM::bulk_update',
                'arguments' => ['updates' => ['status' => self::STATUS_UNREAD]],
            ],
            'delete' => [
                'label' => __('Delete'),
                'callback' => null,
            ]
        ];

		// Allow module developers to override
		$values = Module::action('message_bulk_actions', $states);

        if ($list) {
            $options = ['' => __('Bulk Actions')];

            foreach ($values as $operation => $array) {
				$options[$operation] = $array['label'];
			}

			return $options;
		}

		return $values;
	}

    /**
     * Bulk update messages
     *
     * Usage:
     * ~~~
     * PM::bulk_update(array(1, 2, 3, ...), array('status' => 'read'));
     * ~~~
     *
     * @param array $ids Array of mesage ids
     * @param array $actions Array of message actions
     * @throws Kohana_Exception
     */
	public static function bulk_update(array $ids, array $actions)
	{
        $messages = ORM::factory('Message')
			->where('id', 'IN', $ids)
			->find_all();

        foreach ($messages as $message) {
            if ($message->status == PM::STATUS_DRAFT && array_key_exists('status', $actions)) {
                // Drafts must not change status via bulk actions, it would send them silently
                continue;
            }

            foreach ($actions as $name => $value) {
                if (isset($message->$name)) {
					$message->$name = $value;
				}
			}

			$message->save();
		}
	}

    /**
     * Bulk delete messages.
     *
     * The message is only hidden from the active user, it is removed entirely once both participants have deleted it.
     *
     * Example:
     * ~~~
     * PM::bulk_delete(array(1, 2, 3, ...));
     * ~~~
     *
     * @param array $ids Array of message ID's
     * @throws Kohana_Exception
     * @uses User::active_user
     */
	public static function bulk_delete(array $ids)
	{
        if (!$ids) {
            return;
        }

        $user = User::active_user();

        $messages = ORM::factory('Message')
			->where('id', 'IN', $ids)
			->find_all();

        foreach ($messages as $message) {
            $message->hideFrom($user->id);
		}
	}
}
