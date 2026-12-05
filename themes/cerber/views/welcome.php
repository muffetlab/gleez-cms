<div class="container">
	<div class="masthead">
			<h1><?php _e('Gleez CMS'); ?></h1>
			<p class="lead">Open source, extensible Content Management System that is built on the Kohana Framework.</p>
			<p>
                <?php echo HTML::anchor('https://github.com/muffetlab/gleez-cms', 'Download on GitHub', array('class' => 'btn btn-success btn-large')); ?>
                <?php if (array_key_exists('userguide', Kohana::modules())): ?>
                    <?= HTML::anchor('/guide/gleez/gleez.introduction', 'Get started &rarr;', array('class' => 'btn btn-large')); ?>
                <?php endif; ?>
			</p>
	</div>

    <div class="doc-head">
		<p>We hate reinventing the wheel. But when the wheel doesn't exist, or is square, we're not afraid to invent a round one.</p>
	</div>

    <div class="doc-body">
		<h3>What Is Gleez CMS?</h3>
        <p>Gleez is an open source, <a href="https://en.wikipedia.org/wiki/Content_management_system">extensible Content
                Management System</a> that is built on the <a href="https://kohana.top">Kohana Framework</a>.
            Gleez is the fusion of many good concepts from the 4 most popular systems: Joomla, Drupal, WordPress and
            Ruby Rails. With years of experience using these, we've gathered great ideas and in some cases, improved on
            them.</p>
		<p>With an emphasis on security and functionality, Gleez is a professional and robust system suitable for any business or organization. Built on the PHP programming language and the MySQL database, Gleez delivers superb performance on any size application.</p>

		<div class="features">
			<div class="row">
				<div class="col-md-4">
					<span class="fa-stack fa-3x">
                        <i class="fas fa-circle fa-stack-2x"></i>
                        <i class="fas fa-cogs fa-stack-1x fa-inverse"></i>
					</span>
					<h4>Modules</h4>
                    <p>Modules - Code that extends the functionality of Gleez. We just call them "Modules", others call
                        it "Plugins"(WordPress) or "Modules"(Drupal), but it's a more general term. Everything you can
                        use for Gleez is an Extension.</p>
				</div>

				<div class="col-md-4">
					<span class="fa-stack fa-3x">
                        <i class="fas fa-circle fa-stack-2x"></i>
                        <i class="fas fa-camera fa-stack-1x fa-inverse"></i>
					</span>
					<h4>Themes</h4>
					<p>Themes - the look and layout of a Gleez. A theme consists of one or more PHP files that define the HTML output of your site's pages, along with one or more CSS files that define the layout, fonts, colors, and other styles.</p>
				</div>

				<div class="col-md-4">
					<span class="fa-stack fa-3x">
                        <i class="fas fa-circle fa-stack-2x"></i>
                        <i class="fas fa-columns fa-stack-1x fa-inverse"></i>
					</span>
					<h4>Widgets</h4>
                    <p>Widgets - the mini content boxes of a page. Others call it "Modules"(Joomla), "Blocks"(Drupal),
                        and also "Widgets"(WordPress). Extend the functionality by themes using unlimited regions.</p>
				</div>
			</div>
			<div class="row">
				<div class="col-md-4">
					<span class="fa-stack fa-3x">
                        <i class="fas fa-circle fa-stack-2x"></i>
                        <i class="fas fa-people-group fa-stack-1x fa-inverse"></i>
					</span>
					<h4>Users & Groups</h4>
					<p>Users, Roles, and Permissions. Users on your site can be assigned permissions via roles. Permissions are quite flexible -- you are allowed to assign permission for any task to any role, depending on the needs of your site. </p>
				</div>
				<div class="col-md-4">
					<span class="fa-stack fa-3x">
                        <i class="fas fa-circle fa-stack-2x"></i>
                        <i class="fas fa-folder-open fa-stack-1x fa-inverse"></i>
					</span>
					<h4>Taxonomy & Tags</h4>
                    <p>Gleez uses <a href="https://www.sitepoint.com/hierarchical-data-database-2/">MPTT</a> system for
                        classifying content, which is known as taxonomy and implemented in the core. You can define your
                        own vocabularies (groups of taxonomy terms), and add terms to each vocabulary.</p>
				</div>
				<div class="col-md-4 seo">
					<span class="fa-stack fa-3x">
                        <i class="fas fa-circle fa-stack-2x"></i>
                        <i class="fas fa-globe fa-stack-1x fa-inverse"></i>
					</span>
					<h4>SEO</h4>
                    <p>Canonical URL: the search-engine-friendly URL that you want search engines to treat as
                        authoritative. Clean URLs, canonical URLs, and shortlinks are part of the core for SEO. Gleez
                        adds meta tag support, and URL aliases are handled by the Path class.</p>
				</div>
			</div>
		</div>
	</div>
</div>