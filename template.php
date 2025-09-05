<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="http://gmpg.org/xfn/11">
<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">

<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<div class="site" id="page">
	<h1 class="site-title">We</h1>
	<div class="sandbox-link"><button class="create-sandbox" type="button">Create Sandbox</button></div>
	<div class="load-spinner"><i class="fa fa-spinner fa-pulse fa-3x fa-fw"></i></div>
</div>

<?php wp_footer(); ?>

</body>
</html>