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

function VisualData() {
	this.initialize();
}

VisualData.prototype.onAfterSubEditorConstructor = async function (editor) {
	const jsonFormsInstance = editor.jsonFormsInstance;
	const rootSchema = editor.options.jsoneditor.schema;

	if (jsonFormsInstance.parseSchemaId(rootSchema.$id) === 'MetaSchema') {
		if (editor.key === 'x-enum-provider') {
			if (Array.isArray(editor.schema.enum)) {
				editor.schema.enum.push('VisualDataQuery');
			} else {
				console.warn('VisualData, cannot find enum "x-enum-provider"');
			}
		}

		if (editor.key === 'x-autocomplete-provider') {
			if (Array.isArray(editor.schema.enum)) {
				editor.schema.enum.push('VisualDataQuery');
			} else {
				console.warn('VisualData, cannot find enum "x-autocomplete-provider"');
			}
		}
	}
};

function doQuery(query, limit = null) {
	const payload = {
		action: 'visualdataquery',
		query: JSON.stringify(query),
	};
	if (limit !== null) {
		payload.limit = limit;
	}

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
				console.error('visualdataquery', errCode, errData);
				reject(errCode);
			});
	});
}

function templateFromData(editor, rows, sep = ' ') {
	const templateStr = Object.keys(rows[0])
		.map((x) => `{{${x}}}`)
		.join(sep);
	return editor.jsoneditor.compileTemplate(templateStr);
}

VisualData.prototype.VisualDataEnum = function () {
	const self = this;

	return {
		source: (editor, { item, watched }) => {
			// console.log('editor', editor);

			const query = editor.schema['x-enum-provider-config'] || null;
			if (!query) {
				console.error('VisualDataEnum, cannot find query', editor);
				return;
			}

			let template;
			if (query.template) {
				template = editor.jsoneditor.compileTemplate(query.template);
			}
			return doQuery(query).then((rows) => {
				if (!template && rows.length) {
					template = templateFromData(editor, rows);
				}
				const ret = [];
				for (const row of rows) {
					ret.push(editor.jsoneditor.getTemplateResult(template, row));
				}
				return ret;
			});
		},
		filter: (editor, { item, watched }) => true,
		title: (editor, { item, watched }) => item.text,
		value: (editor, { item, watched }) => item.value,
	};
};

VisualData.prototype.VisualDataAutocomplete = function () {
	const self = this;

	return {
		search: (editor, input) => {
			// console.log('editor', editor);
			// console.log('input', input);

			const query = editor.schema['x-autocomplete-provider-config'] || null;
			if (!query) {
				console.error('VisualDataAutocomplete, cannot find query', editor);
				return;
			}

			VisualData.Utilities.walkConditions(
				query.query.conditions,
				(node, parent, key) => {
					let editor_;
					if (node.sibling_property) {
						editor_ = editor.getSiblingEditor(node.sibling_property);
					} else {
						editor_ = editor.jsoneditor.getEditor(node.fullpath);
					}
					if (editor_) {
						node.value =
							editor_.pathStr === editor.pathStr ? input : editor_.getValue();
					}
				},
			);

			// console.log('query', query);

			let template;
			if (query.template) {
				template = editor.jsoneditor.compileTemplate(query.template);
			}

			return doQuery(query).then((rows) => {
				if (!template && rows.length) {
					template = templateFromData(editor, rows);
				}
				const ret = [];
				for (const row of rows) {
					ret.push(editor.jsoneditor.getTemplateResult(template, row));
				}
				return ret;
			});
		},
		getResultValue: (editor, result) => result,
		renderResult: (editor, result, props) => result,
	};
};

VisualData.prototype.initialize = async function () {
	const enumProviders = new VisualData.EnumProviders();
	JsonForms.prototype.registerEnumProvider.call(
		this,
		'VDConditionsProps',
		enumProviders.VDConditionsProps,
	);
	JsonForms.prototype.registerEnumProvider.call(
		this,
		'VDConditionsComparator',
		enumProviders.VDConditionsComparator,
	);

	JsonForms.registerHook(
		'afterSubEditorConstructor',
		this.onAfterSubEditorConstructor,
	);

	JsonForms.prototype.registerAutocompleteProvider.call(
		null,
		'VisualDataQuery',
		this.VisualDataAutocomplete,
	);

	JsonForms.prototype.registerEnumProvider.call(
		null,
		'VisualDataQuery',
		this.VisualDataEnum,
	);
};

(function ($) {
	const visualData = new VisualData();

	// eslint-disable-next-line no-undef
})(jQuery);

