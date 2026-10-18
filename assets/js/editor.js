/* WordPress core components only; previews and AI requests stay authenticated. */
(function (wp) {
	'use strict';
	var el = wp.element.createElement, __ = wp.i18n.__, config = window.nativeSeoEditor;
	function Panel() {
		var record = wp.data.useSelect(function (select) {var ed = select('core/editor');return {id:ed.getCurrentPostId(),meta:ed.getEditedPostAttribute('meta') || {},title:ed.getEditedPostAttribute('title') || '',content:ed.getEditedPostContent() || '',excerpt:ed.getEditedPostAttribute('excerpt') || ''};},[]);
		var edit = wp.data.useDispatch('core/editor').editPost;
		var state = wp.element.useState(null), preview = state[0], setPreview = state[1];
		var progress = wp.element.useState(''), message = progress[0], setMessage = progress[1];
		var loading = wp.element.useState(false), busy = loading[0], setBusy = loading[1];
		var replacement = wp.element.useState(false), replace = replacement[0], setReplace = replacement[1];
		var attempted = wp.element.useRef(false);
		function set(key,value) {var data = {};data[key] = value; edit({meta:data});}
		function data() {return {id:record.id,post_title:record.title,content:record.content.slice(0,100000),excerpt:record.excerpt};}
		wp.element.useEffect(function () {
			var alive = true, timer = setTimeout(function () {var input = data();input.title = record.meta._native_seo_title || '';input.description = record.meta._native_seo_description || '';
				wp.apiFetch({path:'/native-seo/v1/preview',method:'POST',data:input}).then(function(value){if(alive) setPreview(value);}).catch(function(error){if(alive) {setPreview(null);setMessage(error.message);}});
			},350);return function(){alive = false;clearTimeout(timer);};
		},[record.id,record.title,record.content,record.excerpt,record.meta._native_seo_title,record.meta._native_seo_description]);
		function generate(automatic) {
			if(busy) return;
			var overwrite = !automatic && replace;
			if(!overwrite && record.meta._native_seo_title && record.meta._native_seo_description) {setMessage(__('Both fields already have text. Enable replacement to regenerate them.','ostheimer-seo'));return;}
			var before = record.meta, postId = record.id;setBusy(true);setMessage(__('Drafting title and description…','ostheimer-seo'));
			var input = data(); delete input.excerpt;
			wp.apiFetch({path:'/native-seo/v1/generate',method:'POST',data:input}).then(function(result){
				var currentEditor = wp.data.select('core/editor');if(currentEditor.getCurrentPostId() !== postId) return;
				var current = currentEditor.getEditedPostAttribute('meta') || {}, updates = {};
				['title','description'].forEach(function(field){var key = '_native_seo_'+field;if((overwrite || !before[key]) && (current[key] || '') === (before[key] || '')) updates[key] = result[field];});
				edit({meta:updates});setMessage(__('Title and description suggestions are ready. Review them, then save the post.','ostheimer-seo'));
			}).catch(function(error){setMessage(error.message);}).finally(function(){setBusy(false);});
		}
		wp.element.useEffect(function(){if(!attempted.current && config.ai && config.automatic && record.id && record.content.length >= 80 && (!record.meta._native_seo_title || !record.meta._native_seo_description)) {attempted.current = true;generate(true);}},[record.id,record.content]);
		var robots = (record.meta._native_seo_robots || '').split(',').filter(Boolean);
		var fields = [el('p',{key:'help',className:'native-seo-help'},__('Ready automatically: your page title, content summary and featured image are used unless you customise them below.','ostheimer-seo'))];
		if(preview) fields.push(el('div',{key:'preview',className:'native-seo-search','aria-live':'polite'},el('small',null,__('Search preview','ostheimer-seo')),el('div',{className:'native-seo-search-url'},preview.url),el('div',{className:'native-seo-search-title'},preview.title),el('div',{className:'native-seo-search-description'},preview.description)));
		fields.push(el('p',{key:'approx',className:'native-seo-help'},__('Approximate preview. Search engines may shorten or rewrite this text.','ostheimer-seo')));
		if(config.ai) fields.push(el('div',{key:'ai',className:'native-seo-ai-actions'},el(wp.components.Button,{variant:'secondary',disabled:busy,onClick:function(){generate(false);}},__('Suggest title and description','ostheimer-seo')),el(wp.components.CheckboxControl,{label:__('Replace existing SEO text','ostheimer-seo'),checked:replace,onChange:setReplace}),el('small',null,config.backend === 'wordpress' ? __('AI uses this article to suggest an SEO title and meta description through the AI provider set up in WordPress. Review the suggestions, then save the post.','ostheimer-seo') : __('AI uses this article to suggest an SEO title and meta description. Uses OpenRouter credit. Review the suggestions, then save the post.','ostheimer-seo'))));
		else if(config.settings) fields.push(el('a',{key:'connect',href:config.settings},__('Set up AI suggestions for titles and descriptions','ostheimer-seo')));
		fields.push(el('p',{key:'status',role:'status'},message));
		fields.push(el(wp.components.TextControl,{key:'title',label:__('SEO title','ostheimer-seo'),value:record.meta._native_seo_title || '',placeholder:preview ? preview.title : '',help:__('Leave empty to use the automatic text shown above. Enter text only to customise it.','ostheimer-seo'),onChange:function(v){set('_native_seo_title',v);}}));
		fields.push(el(wp.components.TextareaControl,{key:'description',label:__('Meta description','ostheimer-seo'),value:record.meta._native_seo_description || '',placeholder:preview ? preview.description : '',help:__('Leave empty to use the automatic text shown above. Enter text only to customise it.','ostheimer-seo'),onChange:function(v){set('_native_seo_description',v);}}));
		fields.push(el('h3',{key:'image-heading'},__('Image when sharing','ostheimer-seo')));
		fields.push(el('p',{key:'image-help',className:'native-seo-help'},__('Uses the featured image automatically, then the default social image. Choose another image only for sharing this page.','ostheimer-seo')));
		var media = wp.data.useSelect(function(select){return record.meta._native_seo_og_image_id ? select('core').getMedia(record.meta._native_seo_og_image_id) : null;},[record.meta._native_seo_og_image_id]);
		var imageUrl = media ? media.source_url : record.meta._native_seo_og_image_url;
		if(imageUrl) fields.push(el('img',{key:'image-preview',className:'native-seo-image-preview',src:imageUrl,alt:''}));
		fields.push(el(wp.blockEditor.MediaUploadCheck,{key:'media'},el(wp.blockEditor.MediaUpload,{allowedTypes:['image'],value:record.meta._native_seo_og_image_id || 0,onSelect:function(m){edit({meta:{_native_seo_og_image_id:m.id,_native_seo_og_image_url:''}});},render:function(obj){return el(wp.components.Button,{variant:'secondary',onClick:obj.open},__('Choose social image','ostheimer-seo'));}})));
		if(record.meta._native_seo_og_image_id || record.meta._native_seo_og_image_url) fields.push(el(wp.components.Button,{key:'remove',onClick:function(){edit({meta:{_native_seo_og_image_id:0,_native_seo_og_image_url:''}});}},__('Use automatic image','ostheimer-seo')));
		var advanced = [el('summary',{key:'heading'},__('Advanced settings','ostheimer-seo')),el(wp.components.TextControl,{key:'canonical',type:'url',label:__('Original URL (canonical)','ostheimer-seo'),help:__('Normally leave this empty: this page is its own original. Only enter another URL if it contains the original version of the same content.','ostheimer-seo'),placeholder:preview ? preview.url : '',value:record.meta._native_seo_canonical || '',onChange:function(v){set('_native_seo_canonical',v);}}),el('p',{key:'robot-help'},__('Leave all unchecked to use the site indexing settings.','ostheimer-seo'))];
		Object.keys(config.robots).forEach(function(d){advanced.push(el(wp.components.CheckboxControl,{key:d,label:config.robots[d],checked:robots.indexOf(d)!==-1,onChange:function(checked){var next=robots.filter(function(v){return v!==d && !(checked && ((d==='index' && v==='noindex') || (d==='noindex' && v==='index')));});if(checked) next.push(d);set('_native_seo_robots',next.join(','));}}));});
		fields.push(el('details',{key:'advanced'},advanced));
		return el(wp.editor.PluginDocumentSettingPanel || wp.editPost.PluginDocumentSettingPanel,{name:'native-seo',title:'Ostheimer SEO'},el('div',{className:'native-seo-editor-panel'},fields));
	}
	wp.plugins.registerPlugin('native-seo',{render:Panel});
})(window.wp);
