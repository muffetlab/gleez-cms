<?php if ($isDatatables): ?>
    <?php echo $datatables->render(); ?>
<?php else: ?>
    <?php Assets::datatables(); ?>
    <?php
    // Drafts only support deletion; changing status would send them silently
    $operations = PM::bulk_actions(true);
    unset($operations['read'], $operations['unread']);
    ?>
    <div class="row">
        <div class="col-md-12">
            <?php include Kohana::find_file('views', 'errors/partial'); ?>
            <div class="content">
                <?php echo Form::open($action, ['class' => 'form-inline']); ?>
                <fieldset class="bulk-actions form-actions rounded">
                    <div class="row">
                        <div class="form-group col-xs-7 col-sm-3 col-md-3">
                            <div class="control-group <?php echo isset($errors['operation']) ? 'has-error' : ''; ?>">
                                <?php echo Form::select('operation', $operations, '', [
                                    'class' => 'form-control col-md-5'
                                ]); ?>
                            </div>
                        </div>
                        <div class="form-group col-xs-5 col-sm-2 col-md-2">
                            <?php echo Form::submit('message-bulk-actions', __('Apply'), [
                                'class' => 'btn btn-primary col-md-5'
                            ]); ?>
                        </div>
                        <div class="form-group col-xs-6 col-sm-7 col-md-7 form-actions-right">
                            <?php echo HTML::anchor(Route::get('user/message')->uri([
                                'action' => 'compose'
                            ]), '<i class="fas fa-plus"></i> ' . __('Compose'), ['class' => 'btn btn-success']); ?>
                        </div>
                    </div>
                </fieldset>
                <table id="user-message-drafts" class="table table-striped table-bordered table-highlight"
                       data-toggle="datatable" data-ajax="<?php echo $url ?>" data-order='[["3", "desc"]]'>
                    <thead>
                    <tr>
                        <th data-columns='{"orderable":false, "searchable":false, "width":"5%"}'> #</th>
                        <th data-columns='{"searchable":false, "width":"15%"}'><?php _e('Recipient'); ?></th>
                        <th data-columns='{"width":"60%"}'><?php _e('Message'); ?></th>
                        <th data-columns='{"searchable":false, "width":"12%"}'><?php _e('Created'); ?></th>
                        <th data-columns='{"orderable":false, "searchable":false, "width":"8%"}'></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td colspan="5" class="dt-empty"><?php _e('Loading data from server'); ?></td>
                    </tr>
                    </tbody>
                </table>
                <?php echo Form::close(); ?>
            </div>
        </div>
    </div>
<?php endif; ?>
