/* Ostheimer SEO dynamic breadcrumb block. */
(function(wp){
	'use strict';
	var el = wp.element.createElement;
	wp.blocks.registerBlockType('native-seo/breadcrumbs',{
		apiVersion:3,title:wp.i18n.__('Breadcrumbs','ostheimer-seo'),category:'widgets',icon:'admin-links',supports:{html:false},
		edit:function(){return el('div',wp.blockEditor.useBlockProps(),el(wp.serverSideRender,{block:'native-seo/breadcrumbs'}));},
		save:function(){return null;}
	});
})(window.wp);
