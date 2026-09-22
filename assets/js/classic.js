/* Classic editor: live preview, native media picker and optional AI drafts. */
(function () {
	'use strict';
	var __ = wp.i18n.__;
	document.addEventListener('DOMContentLoaded', function () {
		var root = document.querySelector('.native-seo-editor'); if (!root) return;
		var title = document.getElementById('_native_seo_title'), description = document.getElementById('_native_seo_description');
		var status = root.querySelector('.native-seo-ai-status'), timer, revision = 0;
		function content() { var ed = window.tinymce && tinymce.get('content'); return ed && !ed.isHidden() ? ed.getContent() : (document.getElementById('content') || {}).value || ''; }
		function data() {return {id:Number(root.dataset.postId),post_title:(document.getElementById('title') || {}).value || '',content:content(),excerpt:(document.getElementById('excerpt') || {}).value || ''};}
		function preview() {
			var current = ++revision; clearTimeout(timer);
			timer = setTimeout(function () {
				var values = data(); values.title = title.value; values.description = description.value;
				wp.apiFetch({path:'/native-seo/v1/preview',method:'POST',data:values}).then(function (result) {
					if(current !== revision) return;
					root.querySelector('.native-seo-search-title').textContent = result.title;
					root.querySelector('.native-seo-search-description').textContent = result.description;
					root.querySelector('[data-count-for="_native_seo_title"]').textContent = Array.from(result.title).length+' '+__('characters in the preview', 'ostheimer-seo');
					root.querySelector('[data-count-for="_native_seo_description"]').textContent = Array.from(result.description).length+' '+__('characters in the preview', 'ostheimer-seo');
				}).catch(function (error) {if(current === revision) status.textContent = error.message;});
			}, 300);
		}
		[title,description,document.getElementById('title'),document.getElementById('content'),document.getElementById('excerpt')].forEach(function (input) {if(input) input.addEventListener('input',preview);});
		if(window.tinymce) {tinymce.on('AddEditor',function (event) {if(event.editor.id === 'content') event.editor.on('input change',preview);}); if(tinymce.get('content')) tinymce.get('content').on('input change',preview);}
		root.querySelectorAll('.native-seo-robots input').forEach(function (input) {input.addEventListener('change',function () {if(input.checked && ['index','noindex'].indexOf(input.value) !== -1) root.querySelector('.native-seo-robots input[value="'+(input.value === 'index' ? 'noindex' : 'index')+'"]').checked = false;});});
		var imageId = document.getElementById('_native_seo_og_image_id'), imageUrl = document.getElementById('_native_seo_og_image_url'), image = root.querySelector('.native-seo-image-preview');
		root.querySelector('.native-seo-image-choose').addEventListener('click',function () {var frame = wp.media({title:__('Choose social image','ostheimer-seo'),library:{type:'image'},multiple:false}); frame.on('select',function () {var media = frame.state().get('selection').first().toJSON(); imageId.value = media.id; imageUrl.value = ''; image.src = media.url; image.hidden = false;}); frame.open();});
		root.querySelector('.native-seo-image-remove').addEventListener('click',function () {imageId.value = 0; imageUrl.value = ''; image.hidden = true; image.removeAttribute('src');});
		var generate = root.querySelector('.native-seo-generate');
		function run(automatic) {
			if(!generate || generate.disabled) return;
			var replace = !automatic && root.querySelector('.native-seo-ai-replace').checked;
			if(!replace && title.value && description.value) {status.textContent = __('Both fields already have text. Enable replacement to regenerate them.','ostheimer-seo');return;}
			var before = {title:title.value,description:description.value}; generate.disabled = true; status.textContent = __('Drafting title and description…','ostheimer-seo');
			wp.apiFetch({path:'/native-seo/v1/generate',method:'POST',data:data()}).then(function (result) {
				if((replace || !before.title) && title.value === before.title) title.value = result.title;
				if((replace || !before.description) && description.value === before.description) description.value = result.description;
				status.textContent = __('Title and description suggestions are ready. Review them, then save the post.','ostheimer-seo'); preview();
			}).catch(function (error) {status.textContent = error.message;}).finally(function () {generate.disabled = false;});
		}
		if(generate) generate.addEventListener('click',function () {run(false);});
		if(nativeSeoEditor.ai && nativeSeoEditor.automatic && (!title.value || !description.value) && content().length >= 80) run(true);
		preview();
	});
})();
