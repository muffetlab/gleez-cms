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
            <?php echo Form::label('contact-name', __('Your Name'), ['class' => 'col-sm-3 control-label required']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-8">
                        <?php
                        $nameAttributes = array_merge([
                            'id' => 'contact-name',
                            'class' => 'form-control',
                            'required' => true,
                            'autocomplete' => 'name',
                        ], isset($errors['name']) ? [
                            'aria-invalid' => 'true',
                            'aria-describedby' => 'contact-name-error',
                        ] : []);
                        echo Form::input('name', $user->nick, $nameAttributes);
                        ?>
					</div>
                    <?php if (isset($errors['name'])): ?>
                        <span class="help-block" id="contact-name-error"><?php echo HTML::chars(
                                is_array($errors['name']) ? implode(' ', $errors['name']) : $errors['name']
                            ); ?></span>
                    <?php endif; ?>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['email']) ? 'has-error': ''; ?>">
            <?php echo Form::label('contact-email', __('Reply-to'), ['class' => 'col-sm-3 control-label required']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-8">
                        <?php
                        $emailAttributes = array_merge([
                            'id' => 'contact-email',
                            'type' => 'email',
                            'class' => 'form-control',
                            'required' => true,
                            'autocomplete' => 'email',
                        ], isset($errors['email']) ? [
                            'aria-invalid' => 'true',
                            'aria-describedby' => 'contact-email-error',
                        ] : []);
                        echo Form::input('email', $user->mail, $emailAttributes);
                        ?>
					</div>
                    <?php if (isset($errors['email'])): ?>
                        <span class="help-block" id="contact-email-error"><?php echo HTML::chars(
                                is_array($errors['email']) ? implode(' ', $errors['email']) : $errors['email']
                            ); ?></span>
                    <?php endif; ?>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['category']) ? 'has-error': ''; ?>">
            <?php echo Form::label('contact-category', __('Category'), ['class' => 'col-sm-3 control-label required']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-8">
                        <?php
                        $categoryAttributes = array_merge([
                            'id' => 'contact-category',
                            'class' => 'form-control select-caret',
                            'required' => true,
                        ], isset($errors['category']) ? [
                            'aria-invalid' => 'true',
                            'aria-describedby' => 'contact-category-error',
                        ] : []);
                        echo Form::select('category', $types, $post['category'], $categoryAttributes);
                        ?>
					</div>
                    <?php if (isset($errors['category'])): ?>
                        <span class="help-block" id="contact-category-error"><?php echo HTML::chars(
                                is_array($errors['category']) ? implode(' ', $errors['category']) : $errors['category']
                            ); ?></span>
                    <?php endif; ?>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['subject']) ? 'has-error': ''; ?>">
            <?php echo Form::label('countInput', __('Subject'), ['class' => 'col-sm-3 control-label required']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-12">
                        <?php
                        $subjectAttributes = array_merge([
                            'class' => 'form-control',
                            'autofocus' => true,
                            'id' => 'countInput',
                            'required' => true,
                            'data-max-chars' => $config->subject_length,
                            'data-display-format' => __(':format words', [':format' => '#input/#max | #words']),
                        ], isset($errors['subject']) ? [
                            'aria-invalid' => 'true',
                            'aria-describedby' => 'contact-subject-error',
                        ] : []);
                        echo Form::input('subject', '', $subjectAttributes);
                        ?>
					</div>
                    <?php if (isset($errors['subject'])): ?>
                        <span class="help-block" id="contact-subject-error"><?php echo HTML::chars(
                                is_array($errors['subject']) ? implode(' ', $errors['subject']) : $errors['subject']
                            ); ?></span>
                    <?php endif; ?>
				</div>
			</div>
		</div>

		<div class="form-group <?php echo isset($errors['body']) ? 'has-error': ''; ?>">
            <?php echo Form::label('countTextarea', __('Body'), ['class' => 'col-sm-3 control-label required']) ?>
			<div class="col-sm-9">
				<div class="row">
					<div class="input-group col-sm-12">
                        <?php
                        $bodyAttributes = array_merge([
                            'class' => 'form-control',
                            'rows' => 6,
                            'id' => 'countTextarea',
                            'required' => true,
                            'data-max-chars' => $config->body_length,
                            'data-display-format' => __(':format words', [':format' => '#input/#max | #words']),
                        ], isset($errors['body']) ? [
                            'aria-invalid' => 'true',
                            'aria-describedby' => 'contact-body-error',
                        ] : []);
                        echo Form::textarea('body', '', $bodyAttributes);
                        ?>
					</div>
                    <?php if (isset($errors['body'])): ?>
                        <span class="help-block" id="contact-body-error"><?php echo HTML::chars(
                                is_array($errors['body']) ? implode(' ', $errors['body']) : $errors['body']
                            ); ?></span>
                    <?php endif; ?>
				</div>
			</div>
		</div>

        <?php if (isset($captcha) && !$captcha->promoted()): ?>
            <div class="form-group captcha <?php echo isset($errors['_captcha']) ? 'has-error' : ''; ?>">
                <?php echo Form::label('captcha', __('Security'), ['class' => 'col-sm-3 control-label required']) ?>
				<div class="col-sm-9">
					<div class="row">
                        <div class="captcha-field">
                            <?php
                            $captchaAttributes = array_merge([
                                'id' => 'captcha',
                                'class' => 'form-control',
                                'required' => true,
                                'autocomplete' => 'off',
                            ], isset($errors['_captcha']) ? [
                                'aria-invalid' => 'true',
                                'aria-describedby' => 'contact-captcha-error',
                            ] : []);
                            echo Form::input('_captcha', '', $captchaAttributes);
                            ?>
                            <span class="captcha-image"><?php echo $captcha; ?></span>
						</div>
                        <?php if (isset($errors['_captcha'])): ?>
                            <span class="help-block" id="contact-captcha-error"><?php echo HTML::chars(
                                    is_array($errors['_captcha'])
                                        ? implode(' ', $errors['_captcha'])
                                        : $errors['_captcha']
                                ); ?></span>
                        <?php endif; ?>
					</div>
				</div>
			</div>
		<?php endif; ?>

	</div>

	<div class="form-group">
		<div class="col-sm-12 clearfix">
            <?php echo Form::button('contact', __('Send Message'), [
                'type' => 'submit',
                'class' => 'btn btn-success pull-right'
            ]) ?>
		</div>
	</div>

<?php echo Form::close() ?>
