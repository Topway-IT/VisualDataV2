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

function VisualDataPageQueries() {}
VisualDataPageQueries.prototype.addToolbar = function ( el ) {
	const data = $( el ).data( 'params' );
	if ( !data ) {
		return;
	}

	const schemaName = data.name;

	const toolbar = this.createToolbar( {
		schemaName: schemaName,
	} );

	$( el ).prepend( toolbar.$element );

	return toolbar;
};

VisualDataPageQueries.prototype.createToolbar = function ( config ) {
	const toolFactory = new OO.ui.ToolFactory();
	const toolGroupFactory = new OO.ui.ToolGroupFactory();
	
	config.actions = true;
	const toolbar = new OO.ui.Toolbar( toolFactory, toolGroupFactory, config );

	config.schemaName = mw.Title.newFromText(config.schemaName).getMainText();
	const popupWidget = this.schemaNameWidget( config.schemaName );
	toolbar.$actions.empty().append( popupWidget.$element );

	return toolbar;
};

VisualDataPageQueries.prototype.schemaNameWidget = function ( schemaName ) {
	const schemaUrl = mw.config
		.get( 'wgArticlePath' )
		.replace( '$1', 'VisualDataQuery:' + schemaName );

	const infoMessage = mw.msg(
		'visualdata-page-query-popup-button-message',
		schemaUrl,
		schemaName
	);

	return new OO.ui.PopupButtonWidget( {
		icon: 'info',
		framed: false,
		invisibleLabel: true,
		popup: {
			head: true,
			label: new OO.ui.HtmlSnippet( infoMessage ),
			padded: true,
			autoFlip: false,
		},
	} );
};

$( function () {
	const visualDataPageQueries = new VisualDataPageQueries();

	$( '.visualdata-page-query' ).each( function ( index, el ) {
		visualDataPageQueries.addToolbar( el );
	} );
} );

