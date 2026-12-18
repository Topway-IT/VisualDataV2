<?php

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
 * along with VisualData.  If not, see <http://www.gnu.org/licenses/>.
 *
 * @file
 * @ingroup extensions
 * @author thomas-topway-it <support@topway.it>
 * @copyright Copyright ©2026, https://wikisphere.org
 */

use MediaWiki\Extension\VisualData\Aliases\Title as TitleClass;
use MediaWiki\Extension\VisualData\DatabaseManager;
use MediaWiki\MediaWikiServices;

// back-compatibility
define( 'SLOT_ROLE_VISUALDATA_JSONDATA', 'jsondata' );
define( 'CONTENT_MODEL_VISUALDATA_JSONDATA', 'visualdata-jsondata' );

class VisualDataHooks implements
	\MediaWiki\Installer\Hook\LoadExtensionSchemaUpdatesHook
{

	/**
	 * @param array $credits
	 * @return void
	 */
	public static function initExtension( $credits = [] ) {
		$GLOBALS['wgVisualDataResultPrinterClasses'] = [
			'table' => 'TableResultPrinter',
			'datatable' => 'DatatableResultPrinter',
			'datatables' => 'DatatableResultPrinter',
			'json' => 'JsonResultPrinter',
			'table-json' => 'TableJsonResultPrinter',
			'tablejson' => 'TableJsonResultPrinter',
			'template' => 'TemplateResultPrinter',
			'templates' => 'TemplateResultPrinter',
			'raw' => 'RawResultPrinter',
			'base64' => 'Base64ResultPrinter',
			'lua' => 'LuaResultPrinter',
			'path' => 'PathResultPrinter',
			'carousel' => 'CarouselResultPrinter',
			'count' => 'CountResultPrinter',
			'pageid' => 'PageidResultPrinter',
			'pagetitle' => 'PagetitleResultPrinter',
			'map' => 'MapResultPrinter',
			'calendar' => 'CalendarResultPrinter',
			'list' => 'ListResultPrinter',
		];

		$GLOBALS['wgDebugLogGroups']['VisualData'] = $GLOBALS['IP'] . '/'
			. $GLOBALS['wgVisualDataDebugPath'];
	}

	/**
	 * @param MediaWikiServices $services
	 * @return void
	 */
	public static function onMediaWikiServices( $services ) {
		$services->addServiceManipulator( 'SlotRoleRegistry', static function ( \MediaWiki\Revision\SlotRoleRegistry $registry ) {
			if ( !$registry->isDefinedRole( SLOT_ROLE_VISUALDATA_JSONDATA ) ) {
				$registry->defineRoleWithModel( SLOT_ROLE_VISUALDATA_JSONDATA, CONTENT_MODEL_VISUALDATA_JSONDATA, [
					'display' => 'none',
					'region' => 'center',
					'placement' => 'append'
				] );
			}
		} );
	}

	/**
	 * @param MediaWiki\Installer\DatabaseUpdater|DatabaseUpdater $updater
	 */
	public function onLoadExtensionSchemaUpdates( $updater ) {
		$base = __DIR__;
		$db = $updater->getDB();
		$dbType = $db->getType();
		$tables = DatabaseManager::$tables;

		foreach ( $tables as $tableName ) {
			$filename = "$base/../$dbType/$tableName.sql";

			// echo $filename;
			if ( file_exists( $filename ) && !$db->tableExists( $tableName ) ) {
				$updater->addExtensionUpdate(
					[
						'addTable',
						$tableName,
						$filename,
						true
					]
				);
			}
		}
	}

	/**
	 * @param ParserOutput $parserOutput
	 * @param WikiPage $wikiPage
	 * @param ParserOptions $parserOptions
	 * @return void
	 */
	public static function onRejectParserCacheValue( $parserOutput, $wikiPage, $parserOptions ) {
		// phpcs:ignore MediaWiki.Usage.SuperGlobalsUsage.SuperGlobals
		if ( isset( $_GET['offset'] ) ) {
			return false;
		}
	}

	/**
	 * @param WikiPage|MediaWiki\Page\ProperPageIdentity $page
	 * @param User|MediaWiki\Permissions\Authority $deleter
	 * @param string $reason
	 * @param int $pageID
	 * @param RevisionRecord $deletedRev
	 * @param ManualLogEntry|MediaWiki\Logging\ManualLogEntry $logEntry
	 * @param int $archivedRevisionCount
	 * @return void
	 */
	public function onPageDeleteComplete( $page, $deleter, $reason, $pageID, $deletedRev, $logEntry, $archivedRevisionCount ) {
		// @TODO
	
	/*
		$databaseManager = new DatabaseManager();
		$page = $deletedRev->getPage();
		$title = TitleClass::newFromDBKey( $page->getDBkey() );
		$databaseManager->deletePage( $title );
	*/
	}

	/**
	 * @param Title|MediaWiki\Title\Title $title
	 * @param bool $create
	 * @param string $comment
	 * @param int $oldPageId
	 * @param array $restoredPages
	 * @return bool|void
	 */
	public function onArticleUndelete( $title, $create, $comment, $oldPageId, $restoredPages ) {
		// @TODO
	
	/*
		// @TODO use https://www.mediawiki.org/wiki/Manual:Hooks/PageUndeleteComplete
		$revisionRecord = \VisualData::revisionRecordFromTitle( $title );
		$user = RequestContext::getMain()->getUser();
		$wikipage = \VisualData::getWikiPage( $title );
		\VisualData::onArticleSaveOrUndelete( $user, $wikipage, $revisionRecord, true );
	*/
	}

	/**
	 * @param Parser $parser
	 */
	public static function onParserFirstCallInit( Parser $parser ) {
		$parser->setFunctionHook( 'visualdataquery', [
			\VisualData::class,
			'parserFunctionQuery',
		] );
		$parser->setFunctionHook( 'visualdataprint', [
			\VisualData::class,
			'parserFunctionPrint',
		] );
	}

	/**
	 * @param OutputPage $out
	 * @param ParserOutput $parserOutput
	 * @return void
	 */
	public static function onOutputPageParserOutput(
		OutputPage $out,
		ParserOutput $parserOutput,
	) {
		$title = $out->getTitle();
		$user = $out->getUser();

		if ( $parserOutput->getExtensionData( 'jsonforms' ) !== null ) {
			$out->addModules( 'ext.VisualData.AskQuery' );
		}
		
		if ( $parserOutput->getExtensionData( 'visualdata-queries' ) !== null ) {
			$out->addModules( 'ext.VisualData.PageQueries' );
		}
	}

	/**
	 * @param OutputPage $outputPage
	 * @param Skin $skin
	 * @return void
	 */
	public static function onBeforePageDisplay(
		OutputPage $outputPage,
		Skin $skin,
	) {
		$title = $outputPage->getTitle();
		if ( !$title ) {
			return;
		}

		if ( $title && $title->isSpecial( 'JsonFormsManage' ) ) {
			$outputPage->addModules( 'ext.VisualData.SchemaBuilder' );
		}

		if ( $title &&
			( $title->isSpecial( 'JsonFormsManage' ) || $title->isSpecial( 'JsonForms' ) )
		) {
			$outputPage->addModules( 'ext.VisualData.BuildQuery' );
		}
		
		$articleUrl = $title->getLocalURL();
		$requestUrl = $skin->getRequest()->getRequestURL();

		if (
			\JsonForms::isKnownArticle( $outputPage->getTitle() ) &&
			$articleUrl === $requestUrl
		) {
			$ns = $title->getNamespace();
			$user = $outputPage->getUser();

			// Handle JSON Schema namespace
			if ( $ns === NS_VISUALDATAQUERY && $user->isAllowed( 'visualdata-canmanagequeries' ) ) {
				$specialTitle = \SpecialPage::getTitleFor( 'VisualDataManage', 'Queries' );
				\JsonForms::renderNamespaceMessage(
					$outputPage,
					$specialTitle,
					$title,
					'visualdata-namespace-manage-query-message',
				);
				return;
			}
		}
	}

	/**
	 * @param Skin $skin
	 * @param array &$bar
	 * @return void
	 */
	public static function onSkinBuildSidebar( $skin, &$bar ) {
		if ( !empty( $GLOBALS['wgVisualDataDisableSidebarLink'] ) ) {
			return;
		}

		$user = $skin->getUser();
		$title = $skin->getTitle();

		if ( $user->isAllowed( 'visualdata-canmanagequeries' ) ) {
			$specialpage_title = SpecialPage::getTitleFor( 'VisualDataManage', 'Queries' );
			$bar[wfMessage( 'visualdata-sidepanel-section' )->text()][] = [
				'text' => wfMessage( 'visualdata-sidepanel-managequeries' )->text(),
				'href' => $specialpage_title->getLocalURL(),
			];
		}
	}

	/**
	 * @param string &$titleText
	 * @param string &$filePath
	 * @return void
	 */
	public static function onJsonFormsGetLatestResource( &$titleText, &$filePath ) {
		// import file from extension data folder
		if ( strpos( $filePath, 'VisualData' ) !== false ) {
			$filePath = str_replace( 'extensions/VisualData', 'extensions/VisualData',
				$filePath );
		}
	}

	/**
	 * @param User $user
	 * @param stdClass &$submittedData
	 * @param array &$errors
	 * @return void
	 */
	public static function onJsonFormsFormSubmitBeforeProcess(
		User $user,
		stdClass &$submittedData,
		&$errors = [],
	) {
	}

	/**
	 * @param User $user
	 * @param stdClass $submittedData
	 * @param array &$processedData
	 * @param array &$errors
	 * @return void
	 */
	public static function onJsonFormsFormSubmitBeforeSave(
		User $user,
		stdClass $submittedData,
		array &$processedData,
		&$errors = [],
	) {
	}

	/**
	 * @param User $user
	 * @param stdClass $submittedData
	 * @param array $processedData
	 * @param array &$errors
	 * @return void
	 */
	public static function onJsonFormsFormSubmitSuccess(
		User $user,
		stdClass $submittedData,
		array $processedData,
		array &$returnData,
		&$errors = [],
	) {
		if ( $submittedData->processor === 'PageForms' || $submittedData->processor === 'EditSchema' ) {
			// trigger_error('^^submittedData ' . print_r($submittedData,1) );
			// trigger_error('^^processedData ' . print_r($processedData,1) );

			$schemaName = explode( 'JsonSchema:', $submittedData->schemaId )[ 1 ];

			if ( $schemaName ) {
				$databaseManager = new DatabaseManager();
				$databaseManager->recordProperties( $schemaName, $processedData['targetTitle'], $submittedData->structuredValue, $errors );
			}
		}
	}
}
