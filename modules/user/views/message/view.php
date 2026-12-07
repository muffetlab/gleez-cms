<div class="row">
	<div class="col-md-12">
		<?php include Kohana::find_file('views', 'errors/partial'); ?>
        <div class="content">
            <h2 class="page-title"><?php echo $message->subject ?: __('No Subject'); ?></h2>
            <table class="table table-condensed">
                <tr>
                    <th><?php _e('Sender'); ?></th>
                    <td><?php echo HTML::anchor($message->user->url, $message->user->nick); ?></td>
                </tr>
                <tr>
                    <th><?php _e('Recipient'); ?></th>
                    <td><?php echo HTML::anchor($message->recipient_user->url, $message->recipient_user->nick); ?></td>
                </tr>
                <tr>
                    <th><?php _e('Sent'); ?></th>
                    <td><?php echo Date::formatted_time($message->sent ?: $message->created, 'M d, Y H:i'); ?></td>
                </tr>
            </table>
            <div class="message-body">
                <?php echo $message->body; ?>
            </div>
            <div class="row">
                <div class="col-sm-6">
                    <?php echo HTML::anchor($backURL, '<i class="fas fa-arrow-left"></i> ' . $backText, ['class' => 'btn']); ?>
                </div>
                <div class="col-sm-6 form-actions-right">
                    <?php if ($message->status == PM::STATUS_DRAFT): ?>
                        <?php echo HTML::anchor($message->edit_url, '<i class="fas fa-pen"></i> ' . __('Edit'), ['class' => 'btn btn-success']); ?>
                    <?php endif; ?>
                    <?php echo HTML::anchor($message->delete_url . '?destination=' . $backURL,
                        '<i class="fas fa-trash-can"></i> ' . __('Delete'),
                        ['class' => 'btn btn-danger', 'data-toggle' => 'popup']); ?>
                </div>
            </div>
        </div>
	</div>
</div>
