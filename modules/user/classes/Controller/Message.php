<?php

/**
 * Controller Message
 *
 * @package    Gleez\User
 * @author     Gleez Team
 * @version    1.0.0
 * @copyright  (c) 2011-2015 Gleez Technologies
 */
class Controller_Message extends Template
{
    /**
     * The before() method is called before controller action
     *
     * @throws HTTP_Exception
     * @throws Kohana_Exception
     * @uses Assets::css
     * @uses User::is_guest
     */
	public function before()
	{
        if (User::is_guest()) {
			throw HTTP_Exception::factory(403, 'Permission denied! You must login!');
		}

        $id = $this->request->param('id', false);

        if ($id && 'index' == $this->request->action()) {
			$this->request->action('view');
		}
        if (!$id && 'index' == $this->request->action()) {
			$this->request->action('inbox');
		}

        Assets::css('user', 'media/css/user.css', ['theme'], ['weight' => 60]);

		parent::before();
	}

    /**
     * The after() method is called after controller action
     *
     * @throws Kohana_Exception
     * @uses Route::uri
     * @uses Request::action
     * @uses Assets::editor
     * @uses Route::get
     */
	public function after()
	{
        if ($this->request->action() == 'compose' || $this->request->action() == 'edit') {
			// Add RichText Support
			Assets::editor('.textarea', I18n::$lang);
        } else {
			// Tabs
            $this->_tabs = [
                ['link' => Route::get('user/message')->uri(['action' => 'inbox']), 'text' => __('Inbox')],
                ['link' => Route::get('user/message')->uri(['action' => 'outbox']), 'text' => __('Sent Messages')],
                ['link' => Route::get('user/message')->uri(['action' => 'drafts']), 'text' => __('Drafts')],
                ['link' => Route::get('user/message')->uri(['action' => 'list']), 'text' => __('All Messages')]
            ];

			// Disable sidebars on message pages except compose and edit
            $this->_sidebars = false;
		}

		parent::after();
	}

    /**
     * Display a list of incoming messages
     *
     * @throws Kohana_Exception
     * @throws Exception
     * @uses Assets::popup
     * @uses Route::url
     * @uses Route::get
     * @uses Route::uri
     * @uses Request::is_datatables
     * @uses Form::checkbox
     * @uses HTML::anchor
     * @uses Date::formatted_time
     * @uses HTML::icon
     * @uses Text::limit_chars
     */
	public function action_inbox()
	{
		Assets::popup();

        $url = Route::url('user/message', ['action' => 'inbox'], true);
        $redirect = Route::get('user/message')->uri(['action' => 'inbox']);
        $form_action = Route::get('user/message')->uri(['action' => 'bulk', 'id' => PM::INBOX]);
		$destination = '?destination='.$redirect;

		$is_datatables = Request::is_datatables();

		/** @var $messages Model_Message */
		$messages = ORM::factory('Message')->loadInbox();

        if ($is_datatables) {
            $this->_datatables = $messages->dataTables(['id', 'subject', 'sender', 'sent']);

            foreach ($this->_datatables->result() as $message) {
                $this->_datatables->add_row([
                    Form::checkbox(
                        'messages[' . $message->id . ']',
                        $message->id,
                        isset($this->request->post('messages')[$message->id])
                    ),
                    HTML::anchor($message->user->url, $message->user->nick, [
                        'class' => 'message-' . $message->status
                    ]),
                    HTML::anchor($message->url, Text::limit_chars($message->subject, 60) ?: __('No Subject'), [
                        'class' => 'message-' . $message->status
                    ]),
                    Date::formatted_time($message->sent, 'M d, Y'),
                    HTML::icon($message->delete_url . $destination, 'fas fa-trash-can', [
                        'title' => __('Delete Message'),
                        'data-toggle' => 'popup',
                        'data-table' => '#user-message-inbox'
                    ])
                ]);
			}
		}

		$this->title = __('Inbox');

		$view = View::factory('message/inbox')
					->bind('datatables',   $this->_datatables)
					->set('is_datatables', $is_datatables)
					->set('action',        $form_action)
					->set('url',           $url);

		$this->response->body($view);
	}

    /**
     * Display a list of sent messages.
     *
     * @throws Kohana_Exception
     * @throws View_Exception
     * @uses Assets::popup
     * @uses Route::url
     * @uses Route::get
     * @uses Route::uri
     * @uses Request::is_datatables
     * @uses Form::checkbox
     * @uses HTML::anchor
     * @uses Date::formatted_time
     * @uses HTML::icon
     * @uses Text::limit_chars
     */
    public function action_outbox()
	{
        Assets::popup();

        $url = Route::url('user/message', ['action' => 'outbox'], true);
        $redirect = Route::get('user/message')->uri(['action' => 'outbox']);
        $formAction = Route::get('user/message')->uri(['action' => 'bulk', 'id' => PM::OUTBOX]);
        $destination = '?destination=' . $redirect;

        $isDatatables = Request::is_datatables();

        /** @var $messages Model_Message */
        $messages = ORM::factory('Message')->loadOutbox();

        if ($isDatatables) {
            $this->datatables = $messages->dataTables(['id', 'subject', 'recipient', 'sent']);

            foreach ($this->datatables->result() as $message) {
                $this->datatables->add_row([
                    Form::checkbox(
                        'messages[' . $message->id . ']',
                        $message->id,
                        isset($this->request->post('messages')[$message->id])
                    ),
                    HTML::anchor($message->recipient_user->url, $message->recipient_user->nick, [
                        'class' => 'message-' . $message->status
                    ]),
                    HTML::anchor($message->url, Text::limit_chars($message->subject, 60) ?: __('No Subject'), [
                        'class' => 'message-' . $message->status
                    ]),
                    Date::formatted_time($message->sent, 'M d, Y'),
                    HTML::icon($message->delete_url . $destination, 'fas fa-trash-can', [
                        'title' => __('Delete Message'),
                        'data-toggle' => 'popup',
                        'data-table' => '#user-message-outbox'
                    ])
                ]);
            }
        }

		$this->title = __('Sent Messages');

        $view = View::factory('message/outbox')
            ->bind('datatables', $this->datatables)
            ->set('isDatatables', $isDatatables)
            ->set('action', $formAction)
            ->set('url', $url);

		$this->response->body($view);
	}

    /**
     * Display a list of draft messages.
     *
     * @throws Kohana_Exception
     * @throws View_Exception
     * @uses Assets::popup
     * @uses Route::url
     * @uses Route::get
     * @uses Route::uri
     * @uses Request::is_datatables
     * @uses Form::checkbox
     * @uses HTML::anchor
     * @uses Date::formatted_time
     * @uses HTML::icon
     * @uses Text::limit_chars
     */
    public function action_drafts()
	{
        Assets::popup();

        $url = Route::url('user/message', ['action' => 'drafts'], true);
        $redirect = Route::get('user/message')->uri(['action' => 'drafts']);
        $formAction = Route::get('user/message')->uri(['action' => 'bulk', 'id' => PM::DRAFTS]);
        $destination = '?destination=' . $redirect;

        $isDatatables = Request::is_datatables();

        /** @var $messages Model_Message */
        $messages = ORM::factory('Message')->loadDrafts();

        if ($isDatatables) {
            $this->datatables = $messages->dataTables(['id', 'subject', 'recipient', 'created']);

            foreach ($this->datatables->result() as $message) {
                $this->datatables->add_row([
                    Form::checkbox(
                        'messages[' . $message->id . ']',
                        $message->id,
                        isset($this->request->post('messages')[$message->id])
                    ),
                    HTML::anchor($message->recipient_user->url, $message->recipient_user->nick, [
                        'class' => 'message-' . $message->status
                    ]),
                    HTML::anchor($message->edit_url . $destination, Text::limit_chars($message->subject, 60) ?: __('No Subject'), [
                        'class' => 'message-' . $message->status
                    ]),
                    Date::formatted_time($message->created, 'M d, Y'),
                    HTML::icon($message->delete_url . $destination, 'fas fa-trash-can', [
                        'title' => __('Delete Message'),
                        'data-toggle' => 'popup',
                        'data-table' => '#user-message-drafts'
                    ])
                ]);
            }
        }

		$this->title = __('Drafts');

        $view = View::factory('message/drafts')
            ->bind('datatables', $this->datatables)
            ->set('isDatatables', $isDatatables)
            ->set('action', $formAction)
            ->set('url', $url);

		$this->response->body($view);
	}

    /**
     * Display a list of all messages.
     *
     * @throws Kohana_Exception
     * @throws View_Exception
     * @uses Assets::popup
     * @uses Route::url
     * @uses Route::get
     * @uses Route::uri
     * @uses Request::is_datatables
     * @uses Form::checkbox
     * @uses HTML::anchor
     * @uses Date::formatted_time
     * @uses HTML::icon
     * @uses Text::limit_chars
     */
    public function action_list()
	{
        Assets::popup();

        $url = Route::url('user/message', ['action' => 'list'], true);
        $redirect = Route::get('user/message')->uri(['action' => 'list']);
        $formAction = Route::get('user/message')->uri(['action' => 'bulk', 'id' => 0]);
        $destination = '?destination=' . $redirect;

        $isDatatables = Request::is_datatables();

        /** @var $messages Model_Message */
        $messages = ORM::factory('Message')->load();

        if ($isDatatables) {
            $this->datatables = $messages->dataTables(['id', 'subject', 'sender', 'recipient', 'sent']);

            foreach ($this->datatables->result() as $message) {
                $this->datatables->add_row([
                    Form::checkbox(
                        'messages[' . $message->id . ']',
                        $message->id,
                        isset($this->request->post('messages')[$message->id])
                    ),
                    HTML::anchor($message->user->url, $message->user->nick, [
                        'class' => 'message-' . $message->status
                    ]),
                    HTML::anchor($message->recipient_user->url, $message->recipient_user->nick, [
                        'class' => 'message-' . $message->status
                    ]),
                    HTML::anchor($message->url, Text::limit_chars($message->subject, 60) ?: __('No Subject'), [
                        'class' => 'message-' . $message->status
                    ]),
                    Date::formatted_time($message->sent, 'M d, Y'),
                    HTML::icon($message->delete_url . $destination, 'fas fa-trash-can', [
                        'title' => __('Delete Message'),
                        'data-toggle' => 'popup',
                        'data-table' => '#user-message-list'
                    ])
                ]);
            }
        }

		$this->title = __('All Messages');

        $view = View::factory('message/list')
            ->bind('datatables', $this->datatables)
            ->set('isDatatables', $isDatatables)
            ->set('action', $formAction)
            ->set('url', $url);

		$this->response->body($view);
	}

    /**
     * View a single message.
     *
     * Marks the message as read when the recipient opens it.
     *
     * @throws HTTP_Exception_404
     * @throws Kohana_Exception
     * @throws ReflectionException
     * @uses Assets::popup
     * @uses User::active_user
     * @uses Route::get
     * @uses Route::uri
     */
    public function action_view()
	{
        Assets::popup();

        $id = (int) $this->request->param('id', 0);

        /** @var $message Model_Message */
        $message = ORM::factory('Message', $id)->getOne();

        $user = User::active_user();

        $canView = ($message->sender == $user->id && !$message->sender_deleted)
            || ($message->recipient == $user->id && !$message->recipient_deleted);

        if (!$canView) {
            throw new HTTP_Exception_404('Message not found!');
        }

        if ($message->recipient == $user->id && $message->status == PM::STATUS_UNREAD) {
            $message->status = PM::STATUS_READ;
            $message->save();
        }

        $isDraft = $message->status == PM::STATUS_DRAFT;

        $this->title = $message->rawsubject ?: __('No Subject');

        $view = View::factory('message/view')
            ->set('message', $message)
            ->set('backURL', Route::get('user/message')->uri(['action' => $isDraft ? 'drafts' : 'inbox']))
            ->set('backText', $isDraft ? __('Back to Drafts') : __('Back to Inbox'));

		$this->response->body($view);
	}

    /**
     * Edit a draft message.
     *
     * Only the sender can edit own draft messages. Saving with the draft flag keeps the message in drafts, unchecking
     * it sends the message.
     *
     * @throws HTTP_Exception_404
     * @throws Kohana_Exception
     * @throws ReflectionException
     * @uses User::active_user
     * @uses User::lookup_by_name
     * @uses Route::get
     * @uses Route::uri
     * @uses URL::query
     * @uses Message::success
     */
    public function action_edit()
	{
        $id = (int) $this->request->param('id', 0);

        /** @var $message Model_Message */
        $message = ORM::factory('Message', $id)->getOne();

        $user = User::active_user();

        if ($message->sender != $user->id || $message->sender_deleted || $message->status != PM::STATUS_DRAFT) {
            throw new HTTP_Exception_404('Message not found!');
        }

        // Set form destination
        $destination = !is_null($this->request->query('destination'))
            ? ['destination' => $this->request->query('destination')]
            : [];
        // Set form action
        $action = Route::get('user/message')->uri(['action' => 'edit', 'id' => $message->id]) . URL::query($destination);

        $redirect = empty($destination)
            ? Route::get('user/message')->uri(['action' => 'drafts'])
            : $this->request->query('destination');

        $recipientName = (string) $this->request->post('recipient');

        if (!$recipientName && $message->recipient) {
            $recipientName = $message->recipient_user->nick;
        }

        $this->title = __('Edit Message');

        $view = View::factory('message/form')
            ->bind('message', $message)
            ->bind('errors', $this->_errors)
            ->set('destination', $destination)
            ->set('action', $action)
            ->set('recipient', $recipientName)
            ->set('backURL', $redirect)
            ->set('backText', strpos($redirect, 'drafts') !== false ? __('Back to Drafts') : __('Back to Inbox'));

        if ($this->valid_post('message')) {
            $sent = $this->request->post('draft') ? 0 : time();
            $status = $sent == 0 ? PM::STATUS_DRAFT : PM::STATUS_UNREAD;
            $act = $sent == 0 ? __('saved') : __('sent');

            $recipient = User::lookup_by_name($recipientName);

            if ($sent && !$recipient) {
                $this->_errors['recipient'] = __('Recipient must be a valid name of existing user');
                $this->response->body($view);
                return;
            }

            try {
                $message->values([
                    'recipient' => $recipient ? $recipient->id : 0,
                    'subject' => $this->request->post('subject'),
                    'body' => $this->request->post('body'),
                    'status' => $status,
                    'format' => $this->request->post('format'),
                    'sent' => $sent
                ], ['recipient', 'subject', 'body', 'status', 'format', 'sent'])->save();

                Kohana::$log->add(Log::INFO, 'Draft message :id successfully :act.', [
                    ':id' => $message->id,
                    ':act' => $act
                ]);
                Message::success(__('Message successfully :act.', [':act' => $act]));

                $this->request->redirect($redirect);
            } catch (ORM_Validation_Exception $e) {
                $this->_errors = $e->errors('models');
            }
        }

        $this->response->body($view);
    }

    /**
     * Compose message
     *
     * @throws Kohana_Exception|ReflectionException
     */
	public function action_compose()
	{
		$this->title = __('New Message');

		// Set form destination
        $destination = !is_null($this->request->query('destination'))
            ? ['destination' => $this->request->query('destination')]
            : [];
		// Set form action
        $action = Route::get('user/message')->uri(['action' => 'compose']) . URL::query($destination);

        $recipientName = (string) $this->request->post('recipient');

        $view = View::factory('message/form')
            ->bind('message', $message)
            ->bind('errors', $this->_errors)
            ->set('destination', $destination)
            ->set('action', $action)
            ->set('recipient', $recipientName)
            ->set('backURL', Route::get('user/message')->uri(['action' => 'inbox']))
            ->set('backText', __('Back to Inbox'));

        $message = ORM::factory('Message');

        if ($this->valid_post('message')) {
            $sent = $this->request->post('draft') ? 0 : time();
			$sender = Auth_ORM::instance()->get_user();
			$status = $sent == 0 ? PM::STATUS_DRAFT : PM::STATUS_UNREAD;
			$act    = $sent == 0 ? __('saved') : __('sent');

            $recipient = User::lookup_by_name($recipientName);

            if ($sent && !$recipient) {
                $this->_errors['recipient'] = __('Recipient must be a valid name of existing user');
                $this->response->body($view);
                return;
            }

            try {
                $message->values([
                    'sender' => $sender->id,
                    'recipient' => $recipient ? $recipient->id : 0,
                    'subject' => $this->request->post('subject'),
                    'body' => $this->request->post('body'),
                    'status' => $status,
                    'format' => $this->request->post('format'),
                    'sent' => $sent
                ], ['sender', 'recipient', 'subject', 'body', 'status', 'format', 'sent'])->save();

                Kohana::$log->add(Log::INFO, 'Message :id successfully :act.', [
                    ':id' => $message->id,
                    ':act' => $act
                ]);
                Message::success(__('Message successfully :act.', [':act' => $act]));

				// Redirect to Inbox
				$this->request->redirect(Route::get('user/message')->uri());
            } catch (ORM_Validation_Exception $e) {
                $this->_errors = $e->errors('models');
			}
		}

		$this->response->body($view);
	}

    /**
     * Delete message.
     *
     * Only the sender or the recipient of a message can delete it.
     *
     * @throws Kohana_Exception
     * @throws HTTP_Exception_404
     * @uses Request::query
     * @uses Request::redirect
     * @uses Route::get
     * @uses Route::uri
     * @uses URL::query
     * @uses User::active_user
     * @uses PM::delete
     * @uses Message::success
     * @uses Message::error
     * @uses Log::add
     */
	public function action_delete()
	{
		$id = (int) $this->request->param('id', 0);

		/** @var $message Model_Message */
        $message = ORM::factory('Message', $id);

        $user = User::active_user();

        if (!$message->loaded() || ($message->sender != $user->id && $message->recipient != $user->id)) {
            throw new HTTP_Exception_404('Message not found!');
        }

		$this->title = __('Delete Message');

        $destination = $this->request->query('destination') !== null
            ? ['destination' => $this->request->query('destination')]
            : [];

		$redirect = empty($destination)
			? Route::get('user/message')->uri()
			: $this->request->query('destination');

		$view = View::factory('form/confirm')
			->set('action', $message->delete_url.URL::query($destination))
			->set('title',  $message->subject);

        // If deletion is not desired, redirect
        if ($this->request->post('no') !== null && $this->valid_post()) {
			$this->request->redirect($redirect);
        }

        // If deletion is confirmed
        if ($this->request->post('yes') !== null && $this->valid_post()) {
            try {
				$title = $message->subject;
				$id    = $message->id;
                $message->hideFrom($user->id);

                Kohana::$log->add(Log::INFO, 'Message :id deleted.', [':id' => $id]);
                Message::success(__('Message %title deleted successful!', ['%title' => $title]));
            } catch (Exception $e) {
                Kohana::$log->add(Log::ERROR, 'Error occurred deleting message id: :id, :msg', [
                    ':id' => $message->id,
                    ':msg' => $e->getMessage()
                ]);
                Message::error(__('An error occurred deleting message %title', ['%title' => $message->subject]));
			}

			$this->request->redirect($redirect);
        }

		$this->response->body($view);
	}

    /**
     * Perform bulk actions
     *
     * @throws Kohana_Exception
     * @uses Route::uri
     * @uses Request::post
     * @uses Request::redirect
     * @uses PM::bulk_delete
     * @uses Message::success
     * @uses Message::error
     * @uses DB::select
     * @uses Route::get
     */
	public function action_bulk()
	{
		$id = (int) $this->request->param('id', 0);

        switch ($id) {
			case PM::INBOX:
				$destination = 'inbox';
			break;
			case PM::OUTBOX:
				$destination = 'outbox';
			break;
			case PM::DRAFTS:
				$destination = 'drafts';
			break;
			default:
				$destination = 'list';
		}

        $redirect = Route::get('user/message')->uri(['action' => $destination]);
		$post        = $this->request->post();
		$this->title = __('Bulk Actions');

		// If deletion is not desired, redirect to list
        if (isset($post['no']) && $this->valid_post()) {
			$this->request->redirect($redirect);
		}

		// If deletion is confirmed
        if (isset($post['yes']) && $this->valid_post()) {
            $ids = ORM::factory('Message')->ownedIds(array_filter($post['items']));

            if (!$ids) {
                Message::error(__('No messages selected.'));
                $this->request->redirect($redirect);
            }

			PM::bulk_delete($ids);

			Message::success(__('The delete has been performed!'));

			$this->request->redirect($redirect);
		}

        if ($this->valid_post('message-bulk-actions')) {
            if (isset($post['operation']) && empty($post['operation'])) {
				Message::error(__('No bulk operation selected.'));
				$this->request->redirect($redirect);
			}

            if (!isset($post['messages']) || (!is_array($post['messages']) || !count(array_filter($post['messages'])))) {
				Message::error(__('No messages selected.'));
				$this->request->redirect($redirect);
			}

            try {
                if ($post['operation'] === 'delete') {
                    // Filter out unchecked messages the user does not own
                    $ids = ORM::factory('Message')->ownedIds(array_filter($post['messages']));

                    if (!$ids) {
                        Message::error(__('No messages selected.'));
                        $this->request->redirect($redirect);
                    }

					$this->title = __('Delete Messages');

					$items = DB::select('id', 'subject')
						->from('messages')
						->where('id', 'IN', $ids)
						->execute()
						->as_array('id', 'subject');

					$view = View::factory('form/confirm_multi')
						->set('action', '')
						->set('items', $items);

					$this->response->body($view);
					return;
				}

				$this->_bulk_update($post);

				Message::success(__('The update has been performed!'));
				$this->request->redirect($redirect);
            } catch (Exception $e) {
				Message::error(__('The update has not been performed!'));
				Kohana::$log->add(Log::ERROR, 'Message updates failed: '.$e->getMessage());
			}
		}

		// always redirect to list, if no action performed
		$this->request->redirect($redirect);
	}

    /**
     * Bulk updates.
     *
     * @param array $post
     * @throws Kohana_Exception
     * @uses Arr::callback
     * @uses PM::bulk_actions
     */
    private function _bulk_update(array $post)
	{
        $operations = PM::bulk_actions();
		$operation  = $operations[$post['operation']];
        // Keep only visible messages
        $messages = ORM::factory('Message')->ownedIds(array_filter($post['messages']));

        if ($operation['callback'] && $messages) {
			list($func, $params) = Arr::callback($operation['callback']);
            if (isset($operation['arguments'])) {
                $args = array_merge([$messages], $operation['arguments']);
            } else {
                $args = [$messages];
			}

			// set model name
			$args['type'] = 'message';

			// execute the bulk operation
			call_user_func_array($func, $args);
		}
	}
}
