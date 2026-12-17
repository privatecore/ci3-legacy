<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<!-- Left side column. contains the sidebar -->
<aside class="main-sidebar">
	<!-- sidebar: style can be found in sidebar.less -->
	<section class="sidebar">
		<!-- sidebar menu: : style can be found in sidebar.less -->
		<ul class="sidebar-menu" data-widget="tree">
			<li class="header">NAVIGATION</li>
			<li class="<?= link_active(['@admin', '@admin/index']); ?>">
				<a href="<?= base_url('admin/index') ?>">
					<i class="fa fa-dashboard"></i>
					<span><?= lang('admin_title_dashboard'); ?></span>
				</a>
			</li>
			<li class="<?= link_active('admin/user'); ?>">
				<a href="<?= base_url('admin/user') ?>">
					<i class="fa fa-users"></i>
					<span><?= lang('admin_title_user'); ?></span>
				</a>
			</li>
			<li class="<?= link_active('admin/settings'); ?>">
				<a href="<?= base_url('admin/settings') ?>">
					<i class="fa fa-cog"></i>
					<span><?= lang('admin_title_setting'); ?></span>
				</a>
			</li>
		</ul>
	</section><!-- /.sidebar -->
</aside>
