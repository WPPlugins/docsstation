(function (blocks, element, blockEditor, i18n) {
	'use strict';

	var el = element.createElement;
	var RichText = blockEditor.RichText;
	var registerBlockType = blocks.registerBlockType;
	var __ = i18n.__;
	var components = window.wp.components;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var SelectControl = components.SelectControl;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var useBlockProps = typeof blockEditor.useBlockProps === 'function' ? blockEditor.useBlockProps : null;
	var categories = typeof blocks.getCategories === 'function' ? blocks.getCategories() : [];
	var blockCategory = categories.some(function (cat) { return cat.slug === 'text'; }) ? 'text' : 'common';
	var definitions = {
		concept: ['Concept', 'lightbulb', 'Explain a core idea clearly.'],
		formula: ['Formula', 'editor-code', 'Add a formula or equation.'],
		'shortcut': ['Shortcut / Trick', 'dashboard', 'Share a useful shortcut or trick.'],
		'solved-example': ['Solved Example', 'welcome-learn-more', 'Walk through a solved example.'],
		important: ['Important', 'warning', 'Highlight something important.'],
		'common-mistake': ['Common Mistake', 'dismiss', 'Call out a frequent mistake.'],
		tip: ['Tip', 'star-filled', 'Add a practical tip.'],
		warning: ['Warning', 'flag', 'Show an important warning.'],
		'revision-summary': ['Revision Summary', 'list-view', 'Summarize key revision points.']
	};

	Object.keys(definitions).forEach(function (slug) {
		var definition = definitions[slug];
		var blockConfig = {
			title: __(definition[0], 'docsstation'),
			description: __(definition[2], 'docsstation'),
			icon: definition[1],
			category: blockCategory,
			attributes: {
				title: { type: 'string', default: definition[0] },
				content: { type: 'string', default: '' }
			},
			edit: function (props) {
				var wrapperProps = useBlockProps
					? useBlockProps({ className: 'docsstation-learning-block-editor' })
					: { className: 'docsstation-learning-block-editor' };
				return el('div', wrapperProps,
					el(RichText, {
						tagName: 'strong',
						value: props.attributes.title,
						onChange: function (value) { props.setAttributes({ title: value }); },
						placeholder: definition[0]
					}),
					el(RichText, {
						tagName: 'p',
						value: props.attributes.content,
						onChange: function (value) { props.setAttributes({ content: value }); },
						placeholder: __(definition[2], 'docsstation')
					})
				);
			},
			save: function () {
				return null;
			}
		};
		if (useBlockProps) {
			blockConfig.apiVersion = 2;
		}
		registerBlockType('docsstation/' + slug, blockConfig);
	});

	var codeSnippetConfig = {
		title: __('Code Snippet', 'docsstation'),
		description: __('Display code with syntax highlighting and copy functionality.', 'docsstation'),
		icon: 'editor-code',
		category: blockCategory,
		keywords: [__('code', 'docsstation'), __('snippet', 'docsstation'), __('copy', 'docsstation')],
		attributes: {
			title: { type: 'string', default: 'Code Snippet' },
			content: { type: 'string', default: '' },
			language: { type: 'string', default: 'javascript' },
			filename: { type: 'string', default: '' }
		},
		edit: function (props) {
			var attributes = props.attributes;
			var wrapperProps = useBlockProps
				? useBlockProps({ className: 'docsstation-code-snippet-editor' })
				: { className: 'docsstation-code-snippet-editor' };
			var filenameInputRef = element.useRef(null);
			var codeInputRef = element.useRef(null);
			element.useEffect(function () {
				if (filenameInputRef.current && filenameInputRef.current.value !== (attributes.filename || '')) {
					filenameInputRef.current.value = attributes.filename || '';
				}
			}, [attributes.filename]);
			element.useEffect(function () {
				if (codeInputRef.current && codeInputRef.current.value !== (attributes.content || '')) {
					codeInputRef.current.value = attributes.content || '';
				}
			}, [attributes.content]);
			var languages = [
				{ label: 'JavaScript', value: 'javascript' },
				{ label: 'TypeScript', value: 'typescript' },
				{ label: 'PHP', value: 'php' },
				{ label: 'HTML', value: 'html' },
				{ label: 'CSS', value: 'css' },
				{ label: 'Python', value: 'python' },
				{ label: 'Java', value: 'java' },
				{ label: 'C', value: 'c' },
				{ label: 'C++', value: 'cpp' },
				{ label: 'C#', value: 'csharp' },
				{ label: 'Go', value: 'go' },
				{ label: 'Rust', value: 'rust' },
				{ label: 'Ruby', value: 'ruby' },
				{ label: 'Swift', value: 'swift' },
				{ label: 'Kotlin', value: 'kotlin' },
				{ label: 'JSON', value: 'json' },
				{ label: 'XML', value: 'xml' },
				{ label: 'YAML', value: 'yaml' },
				{ label: 'Markdown', value: 'markdown' },
				{ label: 'Bash', value: 'bash' },
				{ label: 'Shell', value: 'shell' },
				{ label: 'PowerShell', value: 'powershell' },
				{ label: 'SQL', value: 'sql' },
				{ label: 'Dockerfile', value: 'dockerfile' },
				{ label: 'GraphQL', value: 'graphql' },
				{ label: 'Plain text', value: 'text' }
			];

			return el('div', wrapperProps,
				el(InspectorControls, {},
					el(PanelBody, { title: __('Code Settings', 'docsstation'), initialOpen: true },
						el(SelectControl, {
							label: __('Programming language', 'docsstation'),
							value: attributes.language,
							options: languages,
							onChange: function (value) { props.setAttributes({ language: value }); }
						}),
						el(TextControl, {
							label: __('Filename (optional)', 'docsstation'),
							value: attributes.filename,
							placeholder: 'example.js',
							onChange: function (value) { props.setAttributes({ filename: value }); }
						})
					)
				),
				el('div', { className: 'docsstation-code-snippet-editor__toolbar' },
					el('span', { className: 'docsstation-code-snippet-editor__traffic', 'aria-hidden': 'true' },
						el('i'), el('i'), el('i')
					),
					el('strong', {}, attributes.filename || __('Code Snippet', 'docsstation')),
					el('span', {}, attributes.language)
				),
				el('div', { className: 'docsstation-code-snippet-editor__settings' },
					el('label', { className: 'docsstation-code-snippet-editor__filename' },
						el('span', { className: 'components-base-control__label' }, __('Filename (optional)', 'docsstation')),
						el('input', {
							className: 'components-text-control__input',
							type: 'text',
							key: 'filename-' + props.clientId,
							ref: filenameInputRef,
							defaultValue: attributes.filename,
							placeholder: 'example.js',
							onChange: function (event) {
								props.setAttributes({ filename: event.target.value });
							}
						})
					),
					el(SelectControl, {
						label: __('Programming language', 'docsstation'),
						value: attributes.language,
						options: languages,
						onChange: function (value) { props.setAttributes({ language: value }); }
					})
				),
				el('textarea', {
					className: 'docsstation-code-snippet-editor__input',
					ref: codeInputRef,
					defaultValue: attributes.content,
					onChange: function (event) { props.setAttributes({ content: event.target.value }); },
					placeholder: __('Paste or type your code here…', 'docsstation'),
					rows: 8
				})
			);
		},
		save: function () {
			return null;
		}
	};
	if (useBlockProps) {
		codeSnippetConfig.apiVersion = 2;
	}
	registerBlockType('docsstation/code-snippet', codeSnippetConfig);
}(window.wp.blocks, window.wp.element, window.wp.blockEditor || window.wp.editor, window.wp.i18n));
