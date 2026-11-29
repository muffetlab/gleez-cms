<div class="help">
	<p>
        <?php _e('If you want more information about the %siteName or if you have comments about this website please use the contact form below. If you message is about a specific page on the %site_url website please include the URL in your message for reference.', [
            '%siteName' => $site_name,
            '%site_url' => $site_url
        ]); ?>
	</p>
</div>

<?php echo Form::open($action, ['id' => 'contact-form', 'class' => 'form-horizontal', 'role' => 'form']) ?>
	<div class="col-sm-12">
		<div class="form-group <?php echo isset($errors['name']) ? 'has-error': ''; ?>">
            <?php echo Form::label('name', __('Your Name'), ['class' => 'col-sm-3 control-label']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-8">
                        <?php echo Form::input('name', $user->nick, ['class' => 'form-control']); ?>
					</div>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['email']) ? 'has-error': ''; ?>">
            <?php echo Form::label('email', __('Reply-to'), ['class' => 'col-sm-3 control-label']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-8">
                        <?php echo Form::input('email', $user->mail, ['class' => 'form-control']) ?>
					</div>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['category']) ? 'has-error': ''; ?>">
            <?php echo Form::label('category', __('Category'), ['class' => 'col-sm-3 control-label']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-8">
                        <?php echo Form::select('category', $types, $post['category'], ['class' => 'form-control']) ?>
					</div>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['subject']) ? 'has-error': ''; ?>">
            <?php echo Form::label('subject', __('Subject'), ['class' => 'col-sm-3 control-label']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-12">
                        <?php echo Form::input('subject', '', ['class' => 'form-control', 'autofocus', 'id' => 'countInput', 'data-max-chars' => $config->subject_length, 'data-display-format' => __(':format words', [':format' => '#input/#max | #words '])]) ?>
					</div>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['body']) ? 'has-error': ''; ?>">
            <?php echo Form::label('body', __('Body'), ['class' => 'col-sm-3 control-label']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-12">
                        <?php echo Form::textarea('body', '', ['class' => 'form-control', 'rows' => 6, 'id' => 'countTextarea', 'data-max-chars' => $config->body_length, 'data-display-format' => __(':format words', [':format' => '#input/#max | #words '])]) ?>
					</div>
				</div>
			</div>
		</div>

        <?php if (isset($captcha) && !$captcha->promoted()): ?>
            <div class="form-group captcha <?php echo isset($errors['captcha']) ? 'has-error' : ''; ?>">
                <?php echo Form::label('captcha', __('Security'), ['class' => 'col-sm-3 control-label']) ?>
				<div class="col-sm-9">
					<div class="row">
                        <div class="captcha-field">
                            <?php echo Form::input('_captcha', '', [
                                'id' => 'captcha',
                                'class' => 'form-control'
                            ]); ?>
                            <span class="captcha-image"><?php echo $captcha; ?></span>
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>

	</div>

	<div class="form-group">
		<div class="col-sm-12 clearfix">
            <?php echo Form::button('contact', __('Send Message'), ['class' => 'btn btn-success pull-right']) ?>
		</div>
	</div>

<?php echo Form::close() ?>
