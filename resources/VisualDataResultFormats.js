/**
 * This file is part of the MediaWiki extension VisualData.
 *
 * VisualData is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * VisualData is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with VisualData. If not, see <http://www.gnu.org/licenses/>.
 *
 * @file
 * @author thomas-topway-it <support@topway.it>
 * @copyright Copyright ©2026, https://wikisphere.org
 */

/* eslint-disable es-x/no-rest-spread-properties */
/* eslint-disable camelcase */
/* eslint-disable no-console */
/* eslint-disable no-unused-vars */

function VisualDataResultFormats(el) {
	this.el = el;
	this.data = $(el).data('params');
}

VisualDataResultFormats.prototype.addToolbar = function () {
	if (!this.data) {
		return;
	}

	const schemaName = this.data.name;

	const toolbar = this.createToolbar({
		schemaName: schemaName,
	});

	$(this.el).prepend(toolbar.$element);

	return toolbar;
};

function doQuery(data, limit = null) {
	const payload = {
		action: 'visualdataresultactions',
		data: JSON.stringify(data),
	};

	return new Promise((resolve, reject) => {
		new mw.Api()
			.postWithToken('csrf', payload)
			.done((res) => {
				// console.log('res', res);
				const result = res[payload.action] && res[payload.action].result;
				if (!result) {
					resolve([]);
					return;
				}
				try {
					const ret = typeof result === 'string' ? JSON.parse(result) : result;
					resolve(ret);
				} catch (e) {
					reject(e);
				}
			})
			.fail((errCode, errData) => {
				console.error('visualdataresultactions', errCode, errData);
				reject(errCode);
			});
	});
}

VisualDataResultFormats.prototype.handleAction = function (event) {
	// console.log('event.currentTarget', event.currentTarget);
	// console.log('event.delegateTarget', event.delegateTarget);

	const widget = OO.ui.infuse(event.currentTarget);
	// console.log('dataset', event.currentTarget.dataset);

	const data = widget.data;

	data.schema = this.data.schema;
	data.action = 'edit';
	data.query = this.data;

	doQuery(data).then(async (formData) => {
		const el = null;
		const jsonFormsPageForm = new JsonFormsPageForm(el, formData);
		await jsonFormsPageForm.initialize();
		const _resolveEditorReady = (editor) => {
			jsonFormsPageForm.editor = editor;
		};
		jsonFormsPageForm.popup = await jsonFormsPageForm.buildPopup(
			{},
			_resolveEditorReady,
		);
		jsonFormsPageForm.popup.open();
	});

	// @see JsonFormsPageForms
	/*
			this.popup = new JsonForms.Dialog(
			{
				size: this.formDescriptor.popup_size,
				title: this.formDescriptor.title || this.formDescriptor.name
			},
			callbacks,
			this
		);
		this.popup.open();
*/
};

VisualDataResultFormats.prototype.createTool = function ({
	name,
	icon,
	title,
	displayBothIconAndLabel = true,
	onSelect,
	onUpdateState = function () {},
}) {
	function Tool() {
		Tool.super.apply(this, arguments);
	}
	OO.inheritClass(Tool, OO.ui.Tool);

	Tool.static.name = name;
	Tool.static.icon = icon;
	Tool.static.title = title;
	Tool.static.displayBothIconAndLabel = displayBothIconAndLabel;

	Tool.prototype.onSelect = function () {
		onSelect.call(this, this);
	};
	Tool.prototype.onUpdateState = onUpdateState;

	return Tool;
};

VisualDataResultFormats.prototype.createToolbar = function (config) {
	const toolFactory = new OO.ui.ToolFactory();
	const toolGroupFactory = new OO.ui.ToolGroupFactory();
	const self = this;
	toolFactory.register(
		this.createTool({
			name: 'new-item',
			icon: 'add',
			title: 'new item',
			onSelect(tool) {
				const data = {
					action: 'create',
					schema: self.data.schema,
					query: self.data,
				};

				doQuery(data).then(async (formData) => {
					const el = null;
					const jsonFormsPageForm = new JsonFormsPageForm(el, formData);
					await jsonFormsPageForm.initialize();
					const _resolveEditorReady = (editor) => {
						jsonFormsPageForm.editor = editor;
					};
					jsonFormsPageForm.popup = await jsonFormsPageForm.buildPopup(
						{},
						_resolveEditorReady,
					);
					jsonFormsPageForm.popup.open();
				});

				tool.setActive(false);
			},
		}),
	);

	toolFactory.register(
		this.createTool({
			name: 'purge-page',
			icon: 'reload',
			title: 'reload',
			onSelect(tool) {
				// @see https://en.wiktionary.org/wiki/MediaWiki:Gadget-purgetab.js
				new mw.Api()
					.post({
						action: 'purge',
						pageids: mw.config.get('wgArticleId'),
						forcelinkupdate: 1,
					})
					.then(
						function () {
							location.reload();
						},
						function (code, details) {
							var mesg;
							switch (code) {
								case 'http':
									mesg = 'HTTP error: ' + details.xhr.statusText;
									break;
								case 'ok-but-empty':
									mesg = 'Received empty response.';
									break;
								default:
									mesg = details.error.info;
							}
							mw.util.jsMessage('<b>Hard purge failed</b>: ' + mesg);
							console.error(arguments);
						},
					);

				tool.setActive(false);
			},
		}),
	);

	config.actions = true;
	const toolbar = new OO.ui.Toolbar(toolFactory, toolGroupFactory, config);

	const tools = [];
	if (
		this.data.format === 'table' &&
		this.data.table.CRUD.create_item &&
		this.data.table.CRUD.create_form
	) {
		tools.push('new-item');
	}
	tools.push('purge-page');

	toolbar.setup([
		{ name: 'group', type: 'bar', include: tools, position: 'after' },
	]);
	//toolbar.initialize();

	config.schemaName = mw.Title.newFromText(config.schemaName).getMainText();
	toolbar.$actions.append(this.schemaNameWidget(config.schemaName).$element);

	return toolbar;
};

VisualDataResultFormats.prototype.schemaNameWidget = function (schemaName) {
	const schemaUrl = mw.config
		.get('wgArticlePath')
		.replace('$1', 'VisualDataQuery:' + schemaName);

	const infoMessage = mw.msg(
		'visualdata-page-query-popup-button-message',
		schemaUrl,
		schemaName,
	);

	return new OO.ui.PopupButtonWidget({
		icon: 'info',
		framed: false,
		invisibleLabel: true,
		popup: {
			head: true,
			label: new OO.ui.HtmlSnippet(infoMessage),
			padded: true,
			autoFlip: false,
		},
	});
};

$(function () {
	$('.visualdata-page-query').each(function (index, el) {
		const visualDataResultFormats = new VisualDataResultFormats(el);
		visualDataResultFormats.addToolbar();

		$(this).on(
			'click',
			'.visualdata-result-printer-table-actions',
			visualDataResultFormats.handleAction.bind(visualDataResultFormats),
		);
	});
});

