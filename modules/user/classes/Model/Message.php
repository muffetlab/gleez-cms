<?php

/**
 * Message Model Class
 *
 * @package    Gleez\ORM\Message
 * @author     Gleez Team
 * @version    1.0.0
 * @copyright  (c) 2011-2015 Gleez Technologies
 */
class Model_Message extends Gleez_Model
{
	/**
	 * Sort mode of messages - ascending
     * @var string
	 */
	const ASC = 'ASC';

	/**
	 * Sort mode of messages - descending
     * @var string
	 */
	const DESC = 'DESC';

	/**
     * Autofill created column
	 * @var array
	 */
    protected $_created_column = [
        'column' => 'created',
        'format' => true
    ];

	/**
	 * "Belongs to" relationships
	 * @var array
	 */
    protected $_belongs_to = [
        'user' => [
            'foreign_key' => 'sender'
        ],
        'recipient_user' => [
            'model' => 'User',
            'foreign_key' => 'recipient'
        ]
    ];

	/**
	 * Sets the rules for Contact form
	 *
	 * @return  array
	 *
	 * @uses    Config::get
	 */
	public function rules(): array
    {
        return [
            'recipient' => [
                [[$this, 'toExists'], [':validation', ':field']],
            ],
            'subject' => [
                ['max_length', [':value', 128]],
            ],
            'body' => [
                ['not_empty'],
                ['min_length', [':value', 2]],
            ]
        ];
	}

	/**
	 * Sets the labels for Message form
	 *
	 * @return array
	 */
	public function labels(): array
    {
        return [
            'recipient' => __('Recipient'),
            'subject' => __('Subject'),
            'body' => __('Body'),
            'format' => __('Format'),
            'draft' => __('Draft')
        ];
	}

    /**
     * Reading data from inaccessible properties.
     *
     * @param string $column
     * @return mixed
     * @throws Kohana_Exception
     * @uses  Text::markup
     * @uses  Route::get
     * @uses  Route::uri
     * @uses  HTML::chars
     */
    public function __get(string $column)
	{
        switch ($column) {
			case 'subject':
                return HTML::chars($this->get('subject') ?? '');
			case 'body':
				return Text::markup($this->rawbody, $this->format);
			case 'rawsubject':
                // Raw fields without markup. Usage: during edit or etc.!
                return $this->get('subject');
			case 'rawbody':
                // Raw fields without markup. Usage: during edit or etc.!
                return $this->get('body') ?? '';
			case 'url':
                return Route::get('user/message')->uri(['id' => $this->id, 'action' => 'view']);
            case 'edit_url':
                return Route::get('user/message')->uri(['id' => $this->id, 'action' => 'edit']);
			case 'delete_url':
                return Route::get('user/message')->uri(['id' => $this->id, 'action' => 'delete']);
			default:
                return $this->get($column);
		}
	}

    /**
     * Load messages list
     *
     * Example:
     * ~~~
     * // Get all messages from inbox. Sorting mode is ascending
     * ORM::factory('Message')->load(PM::INBOX, 'asc');
     *
     * // Get all messages from outbox. Sorting mode is descending
     * ORM::factory('Message')->load(PM::OUTBOX);
     *
     * // Get all draft messages. Sorting mode is descending
     * ORM::factory('Message')->load(PM::DRAFTS);
     *
     * // Get all messages from inbox, outbox and drafts
     * // Sorting mode is descending
     * ORM::factory('Message')->load();
     * ~~~
     *
     * [!!] Note: The $direction may be 'asc' for ascending sort mode,
     *            or 'desc' for descending sort mode.
     *
     * For message type constants see [PM] class
     *
     * @param int $type Message type, eg. PM::INBOX, PM::OUTBOX, PM::DRAFTS
     * @param string $direction Sort mode of messages
     * @return Model_Message
     * @throws Kohana_Exception
     * @todo Cache
     */
    public function load(int $type = 0, string $direction = self::DESC): Model_Message
    {
        if (!$this->loaded()) {
			$this->order_by('created', $direction);

			$user = User::active_user();

            switch ($type) {
				case PM::INBOX:
                    $this->where_open()
                        ->where('recipient', '=', $user->id)
                        ->and_where('recipient_deleted', '=', 0)
                        ->and_where('status', '!=', PM::STATUS_DRAFT)
                        ->where_close();
				break;
				case PM::OUTBOX:
                    $this->where_open()
                        ->where('sender', '=', $user->id)
                        ->and_where('sender_deleted', '=', 0)
                        ->and_where('status', '!=', PM::STATUS_DRAFT)
                        ->where_close();
				break;
				case PM::DRAFTS:
                    $this->where_open()
                        ->where('sender', '=', $user->id)
                        ->and_where('sender_deleted', '=', 0)
                        ->and_where('status', '=', PM::STATUS_DRAFT)
                        ->where_close();
				break;
				default:
                    $this->where_open()
                        ->where_open()
                        ->where('sender', '=', $user->id)
                        ->and_where('sender_deleted', '=', 0)
                        ->where_close()
                        ->or_where_open()
                        ->where('recipient', '=', $user->id)
                        ->and_where('recipient_deleted', '=', 0)
                        ->and_where('status', '!=', PM::STATUS_DRAFT)
                        ->where_close()
                        ->where_close();
			}
		}

		return $this;
	}

    /**
     * Load inbox messages
     *
     * Example:
     * ~~~
     * ORM::factory('Message')->loadInbox();
     * ~~~
     *
     * [!!] Note: The $direction may be 'asc' for ascending sort mode,
     *            or 'desc' for descending sort mode.
     *
     * @param string $direction Sort mode of messages
     * @return Model_Message
     * @throws Kohana_Exception
     */
    public function loadInbox(string $direction = self::DESC): Model_Message
    {
		return $this->load(PM::INBOX, $direction);
	}

    /**
     * Load outbox messages
     *
     * Example:
     * ~~~
     * ORM::factory('Message')->loadInbox();
     * ~~~
     *
     * [!!] Note: The $direction may be 'asc' for ascending sort mode,
     *            or 'desc' for descending sort mode.
     *
     * @param string $direction Sort mode of messages
     * @return Model_Message
     * @throws Kohana_Exception
     */
    public function loadOutbox(string $direction = self::DESC): Model_Message
    {
		return $this->load(PM::OUTBOX, $direction);
	}

    /**
     * Load draft messages
     *
     * Example:
     * ~~~
     * ORM::factory('Message')->loadDrafts();
     * ~~~
     *
     * [!!] Note: The $direction may be 'asc' for ascending sort mode,
     *            or 'desc' for descending sort mode.
     *
     * @param string $direction Sort mode of messages
     * @return Model_Message
     * @throws Kohana_Exception
     */
    public function loadDrafts(string $direction = self::DESC): Model_Message
    {
		return $this->load(PM::DRAFTS, $direction);
	}

	/**
	 * Get one message
	 *
	 * When receiving a message changes its status if message is unread
	 *
	 * Example:
	 * ~~~
     * ORM::factory('Message', $id)->getOne();
	 * ~~~
	 *
	 * @return  Model_Message
	 *
	 * @throws  HTTP_Exception_404
	 */
    public function getOne(): Model_Message
    {
        if (!$this->loaded()) {
			throw new HTTP_Exception_404('Message not found!');
		}

		return $this;
	}

    /**
     * Hide the message from one participant.
     *
     * Sets the delete flag of the given user. The row is removed entirely once both participants have deleted it.
     * Drafts are only visible to their sender and are therefore removed right away.
     *
     * @param int $userId ID of the user performing the deletion
     * @return void
     * @throws Kohana_Exception|ReflectionException
     */
    public function hideFrom(int $userId)
    {
        if (!$this->loaded()) {
            return;
        }

        if ($this->status == PM::STATUS_DRAFT) {
            if ($this->sender == $userId) {
                $this->delete();
            }
            return;
        }

        if ($this->sender == $userId) {
            $this->sender_deleted = 1;
        }

        if ($this->recipient == $userId) {
            $this->recipient_deleted = 1;
        }

        if ($this->sender_deleted && $this->recipient_deleted) {
            $this->delete();
            return;
        }

        $this->save();
    }

    /**
     * Filter message ids down to those visible to the active user.
     *
     * A message is visible to the user who sent it or who is addressed by it, as long as that user has not deleted it
     * yet.
     *
     * @param array $ids Array of message ids
     * @return array Array of ids the active user may act on
     * @throws Kohana_Exception
     * @uses User::active_user
     * @uses DB::select
     */
    public function ownedIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $user = User::active_user();

        return DB::select('id')
            ->from('messages')
            ->where('id', 'IN', $ids)
            ->and_where_open()
            ->where_open()
            ->where('sender', '=', $user->id)
            ->and_where('sender_deleted', '=', 0)
            ->where_close()
            ->or_where_open()
            ->where('recipient', '=', $user->id)
            ->and_where('recipient_deleted', '=', 0)
            ->where_close()
            ->and_where_close()
            ->execute()
            ->as_array(null, 'id');
    }

    /**
     * Checks whether the recipient user exists.
     *
     * Validation callback. Empty recipient values are skipped by the validation engine, so the controller must reject
     * missing recipients before saving.
     *
     * @param Validation $validation An validation object
     * @param string $field Field name
     * @return void
     * @throws Kohana_Exception
     */
    public function toExists(Validation $validation, string $field)
	{
        if ($this->status == PM::STATUS_DRAFT) {
            // Drafts may be saved without a valid recipient
            return;
        }

        if (!$this->exists((int) $validation[$field])) {
            $validation->error($field, 'exists', [$validation[$field]]);
		}
	}

    /**
     * Checks whether user exists with the specified ID.
     *
     * @param int $recipient User ID
     * @return bool
     * @throws Kohana_Exception
     */
    public function exists(int $recipient): bool
    {
        if ($recipient <= 0) {
            return false;
        }

        $result = ORM::factory('User')
            ->where('id', '=', $recipient)
            ->and_where('name', '!=', 'guest')
            ->find();

        return $result->loaded();
	}
}
