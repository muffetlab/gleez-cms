<div class="row">

	<div class="col-md-3 col-sm-4">
		<?php include Kohana::find_file('views', 'user/edit_link'); ?>
	</div>

	<div class="col-md-9 col-sm-8">

		<?php include Kohana::find_file('views', 'errors/partial'); ?>
		<div class="panel panel-default window-shadow">
            <?php echo Form::open(Route::get('user')->uri($params) . URL::query([
                    'destination' => Request::initial()->uri($destination)
                ]), ['class' => 'form']); ?>
			<div class="panel-body">
				<div class="form-group <?php echo isset($errors['_external']['old_pass']) ? 'has-error': ''; ?>">
                    <?php echo Form::label('old_pass', __('Current password'), ['class' => 'control-label']) ?>
					<div class="controls">
						<div class="input-group">
                            <span class="input-group-addon"><i class="fas fa-key"></i></span>
                            <?php echo Form::password('old_pass', null, [
                                'class' => 'form-control',
                                'placeholder' => __('************')
                            ]); ?>
						</div>
					</div>
				</div>

				<div class="form-group <?php echo isset($errors['_external']['pass']) ? 'has-error': ''; ?>">
                    <?php echo Form::label('pass', __('New password'), ['class' => 'control-label']) ?>
					<div class="controls">
						<div class="input-group">
                            <span class="input-group-addon"><i class="fas fa-key"></i></span>
                            <?php echo Form::password('pass', null, ['class' => 'form-control']); ?>
						</div>
                        <span class="help-block">
                            <?php
                            $config = Kohana::$config->load('auth')->get('password');
                            echo __('Minimum password length &mdash; :count characters', [':count' => $config['length_min'] ?? 8]);
                            if ($config['length_max'] ?? false) {
                                echo '<br>' . __('Maximum password length &mdash; :count characters', [':count' => $config['length_max']]);
                            }
                            if ($config['uppercase'] ?? false) {
                                echo '<br>' . __('Must contain at least one uppercase letter');
                            }
                            if ($config['lowercase'] ?? false) {
                                echo '<br>' . __('Must contain at least one lowercase letter');
                            }
                            if ($config['digits'] ?? false) {
                                echo '<br>' . __('Must contain at least one digit');
                            }
                            if ($config['symbols'] ?? false) {
                                echo '<br>' . __('Must contain at least one symbol');
                            }
                            ?>
                        </span>
					</div>
				</div>

				<div class="form-group <?php echo isset($errors['_external']['pass_confirm']) ? 'has-error': ''; ?>">
                    <?php echo Form::label('pass_confirm', __('New password (again)'), ['class' => 'control-label']) ?>
					<div class="controls">
						<div class="input-group">
                            <span class="input-group-addon"><i class="fas fa-key"></i></span>
                            <?php echo Form::password('pass_confirm', null, ['class' => 'form-control']); ?>
						</div>
						<span class="help-block"><?php echo __('Confirm new password') ?></span>
					</div>
				</div>
			</div>
			<div class="panel-footer">
				<div class="row">
					<div class="col-sm-6">
                        <?php echo HTML::anchor(Route::get('user')->uri([
                            'action' => 'profile'
                        ]), '<i class="fas fa-arrow-left"></i> ' . __('Profile'), ['class' => 'btn']); ?>
					</div>
					<div class="col-sm-6 form-actions-right">
                        <?php echo Form::submit('change_pass', __('Save'), ['class' => 'btn btn-primary']); ?>
					</div>
				</div>
			</div>
			<?php echo Form::close(); ?>
		</div>
	</div>
</div>
