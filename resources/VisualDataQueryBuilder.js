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

function VisualDataQueryBuilder() {
	this.initialize();
}

VisualDataQueryBuilder.prototype.onAfterSubEditorConstructor = async function (editor) {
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

VisualDataQueryBuilder.prototype.initialize = async function () {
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
	const visualDataQueryBuilder = new VisualDataQueryBuilder();

	// eslint-disable-next-line no-undef
})(jQuery);

