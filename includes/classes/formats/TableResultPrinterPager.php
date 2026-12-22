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

namespace MediaWiki\Extension\VisualData\ResultPrinters;

use MediaWiki\Extension\VisualData\Aliases\Linker as LinkerClass;
use MediaWiki\Extension\VisualData\Aliases\Html as HtmlClass;
use MediaWiki\Extension\VisualData\Aliases\Title as TitleClass;
use MediaWiki\Linker\LinkRenderer;
use MWException;
use Wikimedia\Rdbms\FakeResultWrapper;
use Wikimedia\Rdbms\IResultWrapper;
use ParserOutput;
use TablePager;

class TableResultPrinterPager extends TablePager {

	/** @var parentClass */
	private $parentClass;

	/** @var string */
	private $pathPrefix = '';

	/** @var mLimit */
	public $mLimit;

	/** @var mLimit */
	private $currentIndex = -1;

	/**
	 * @param MediaWiki\Extension\VisualData\ResultPrinters\TableResultPrinter $parentClass
	 * @param LinkRenderer $linkRenderer
	 */
	public function __construct( $parentClass, LinkRenderer $linkRenderer ) {
		$this->parentClass = $parentClass;
		
		if ( isset( $this->parentClass->pathPrefix ) ) {
			$this->pathPrefix = $this->parentClass->pathPrefix;
		}

		$this->mLimit = !empty( $parentClass->params['limit'] ) ? $parentClass->params['limit'] : 20;

		parent::__construct( $parentClass->context, $linkRenderer );
	}

	/**
	 * @return array|bool
	 */
	public function getQueryInfo() {
		return false;
	}

	/**
	 * @inheritDoc
	 */
	public function getFullOutput() {
		$navigation = $this->getNavigationBar();
		// $body = parent::getBody();

		$parentParent = get_parent_class( get_parent_class( $this ) );
		$body = $parentParent::getBody();

		// $pout->addModuleStyles( $this->getModuleStyles() );
		return $body . $navigation;
	}

	/**
	 * @param IResultWrapper $result
	 */
	public function preprocessResults( $result ) {
	}

	/**
	 * @return array
	 */
	protected function getFieldNames() {
		$actualPrintouts = $this->parentClass->getActualPrintouts();

		// @TODO keys of page name and categories should
		// be the given name in the query builder, to let the user
		// handle name collisions

		$ret = [];
		if (
			!$this->parentClass->isNestedTable &&
			$this->parentClass->params['table']['subject_cell_label'] !== false
		) {
			$ret['_title'] = !is_bool( $this->parentClass->params['table']['subject_cell_label'] ) &&
				!empty( $this->parentClass->params['table']['subject_cell_label'] ) ?
				$this->parentClass->params['table']['subject_cell_label'] : 'article';
		}

		$processedSchema = $this->parentClass->getProcessedSchema();
		
		foreach ( $actualPrintouts as $value ) {
			// $schema = $this->parentClass->schemaEntryForPrintout( $value );
			$title = [];
			foreach ( $processedSchema as $schema ) {
				$fullPath = $this->pathPrefix === ''
					? $value
					: $this->pathPrefix . '.' . $value;
			
				if ( $schema['cleanPath'] === $fullPath ) {
					$title[] = !empty( $schema['title'] ) ? $schema['title'] : $value;
				}
			}
			$title = array_unique( $title );
			$ret[ $value ] = implode( ' / ', $title );
		}
		
		if ( !$this->parentClass->isNestedTable && $this->parentClass->params['categories'] ) {
			$ret[ '_categories'] = 'categories';
		}

		if (
			!$this->parentClass->isNestedTable &&
			$this->parentClass->params['table']['CRUD']['edit_item']
		) {
			$ret[ '_actions'] = 'actions';
		}

		return $ret;
	}

	/**
	 * @param string $field
	 * @param string $value
	 * @return string HTML
	 * @throws MWException
	 */
	public function formatValue( $field, $value ) {
		/** @var object $row */
		$row = $this->mCurrentRow;
		$dataRow = $this->parentClass->results[$this->currentIndex];

		$layout = $this->parentClass->params['table']['layout'] ?? 'standard';
		$separator = $this->parentClass->params['table']['separator']['value'];
		if ( $this->parentClass->params['table']['separator']['trailing_space'] ) {
			$separator .= ' ';
		}
		
		$templates = $this->parentClass->params['table']['templates'];

		if ( is_array( $templates ) && !empty( $templates[$field] ) ) {
			$template = $templates[$field];
			$value = $this->parentClass->templateRender->render( $value, $template );
			return $this->parentClass->templateRender::recursiveTagParseFully(
				$this->parentClass->parser,
				$value
			);
		}

		if ( $layout !== 'OOUI' ) {
			return $this->formatValueDefault( $field, $value, $dataRow, $separator );
		}

		// OOUI layout

		if ( $field === '_title' ) {
			$schemaInfo = [ 'x-format' => 'pagename' ];
			return $this->parentClass->infoboxRender->formatValue( $dataRow['title']->getFullText(), $schemaInfo );
		}

		if ( $field === '_categories' ) {
			if ( !empty( $dataRow['categories'] ) && is_array( $dataRow['categories'] ) ) {
				$schemaInfo = [ 'x-format' => 'category' ];
				$items = '';
				foreach ( $dataRow['categories'] as $item ) {
					$formatted = $this->parentClass->infoboxRender->formatValue( $item, $schemaInfo );
					$items .= $formatted;
				}
				return $items;
			}
		}

		if ( $field === '_actions' ) {
			$buttonGroup = new \OOUI\ButtonGroupWidget( [
				'infusable' => true,
			] );

			$items = [];
			if ( $this->parentClass->params['table']['CRUD']['edit_item'] ) {
				$items[] = new \OOUI\ButtonWidget( [
					'infusable' => true,
					'icon' => 'edit',
					'framed' => false,
					'classes' => [ 'visualdata-result-printer-table-actions' ],
					'flags' => [ 'progressive', 'primary' ],
					'data' => [
						'action' => 'edit',
						'index' => $this->currentIndex,
						'pageid' => $dataRow['title']->getID()
					]
				] );
			}

			$buttonGroup->addItems( $items );

			return (string)$buttonGroup;
		}

		$processedSchema = $this->parentClass->getProcessedSchema();
		$fullPath = $this->pathPrefix === ''
			? $field
			: $this->pathPrefix . '.' . $field;

		$schema = null;
		if ( isset( $dataRow['metadata']['cleanPathToJsonPath'][$fullPath] ) ) {
			$jsonPath = $dataRow['metadata']['cleanPathToJsonPath'][$fullPath];

			if ( !isset( $processedSchema[$jsonPath] ) ) {
				// log error
			}
			$schema = $processedSchema[$jsonPath];
		} else {
			$schema = $this->parentClass->schemaEntryForPrintout( $field );
			// log error
		}

		if ( \VisualData::isArrayOfScalars( $value ) ) {
			$schemaInfo = $schema['items'] ?? $schema;
			if ( $schemaInfo ) {
				$items = '';
				foreach ( $value as $item ) {
					$items .= $this->parentClass->infoboxRender->formatValue( $item, $schemaInfo );
				}
				return $items;
			}

			return implode( $separator, $value );
		}

		if ( is_array( $value ) || is_object( $value ) ) {
			return $this->printNestedTable( $value, $row, $field );
		}

		$schemaInfo = $schema['items'] ?? $schema;
		if ( $schemaInfo ) {
			return $this->parentClass->infoboxRender->formatValue( $value, $schemaInfo );
		}

		return $value;
	}

	/**
	 * Plain-text rendering for the 'default' layout.
	 * No infoboxRender->formatValue(), no OOUI widgets.
	 * Links use the LinkRenderer; list values are joined with $separator.
	 */
	protected function formatValueDefault( $field, $value, $dataRow, $separator ) {
		$linkRenderer = $this->getLinkRenderer();

		if ( $field === '_title' ) {
			return $linkRenderer->makeLink(
				$dataRow['title'],
				$dataRow['title']->getFullText()
			);
		}

		if ( $field === '_categories' ) {
			if ( empty( $dataRow['categories'] ) || !is_array( $dataRow['categories'] ) ) {
				return '';
			}
			$categoryLinks = [];
			foreach ( $dataRow['categories'] as $category ) {
				$categoryTitle = TitleClass::makeTitle( NS_CATEGORY, $category );
				$categoryLinks[] = $linkRenderer->makeLink(
					$categoryTitle,
					$categoryTitle->getText()
				);
			}
			return implode( $separator, $categoryLinks );
		}

		if ( $field === '_actions' ) {
			$buttonGroup = new \OOUI\ButtonGroupWidget( [
				'infusable' => true,
			] );

			$items = [];
			if ( $this->parentClass->params['table']['CRUD']['edit_item'] ) {
				$items[] = new \OOUI\ButtonWidget( [
					'infusable' => true,
					'icon' => 'edit',
					'framed' => false,
					'classes' => [ 'visualdata-result-printer-table-actions' ],
					'flags' => [ 'progressive', 'primary' ],
					'data' => [
						'action' => 'edit',
						'index' => $this->currentIndex,
						'pageid' => $dataRow['title']->isKnown() ? $dataRow['title']->getID() : 0
					]
				] );
			}

			$buttonGroup->addItems( $items );

			return (string)$buttonGroup;
		}

		if ( \VisualData::isArrayOfScalars( $value ) ) {
			return implode( $separator, $value );
		}

		if ( is_array( $value ) || is_object( $value ) ) {
			return $this->printNestedTable( $value, $this->mCurrentRow, $field );
		}

		return $value;
	}

	/**
	 * @param array|stdClass $value
	 * @param stdClass $row
	 * @param string $field
	 * @return string
	 */
	public function printNestedTable( $value, $row, $field = '' ) {
		$context = $this->parentClass->context;
		$processedSchemaMap = $this->parentClass->getProcessedSchemaMap();
		$processedSchema = $this->parentClass->getProcessedSchema();
		$infoboxRender = $this->parentClass->infoboxRender;
		$nestedPrefix = $this->pathPrefix === ''
			? $field
			: $this->pathPrefix . '.' . $field;

		$class = new class( $context, $processedSchemaMap, $processedSchema, $infoboxRender, $value, $row, $nestedPrefix ) {
			/** @var Context */
			public $context;

			/** @var array|stdClass */
			public $value;

			/** @var array */
			public $results;

			/** @var array */
			public $processedSchemaMap;

			/** @var array */
			public $processedSchema;

			/** @var InfoboxRender */
			public $infoboxRender;

			/** @var string */
			public $pathPrefix;

			/** @var bool */
			public $isNestedTable = true;

			public function __construct( $context, $processedSchemaMap, $processedSchema, $infoboxRender, $value, $row, $pathPrefix ) {
				$this->value = $value;
				$this->context = $context;
				$this->processedSchemaMap = $processedSchemaMap;
				$this->processedSchema = $processedSchema;
				$this->infoboxRender = $infoboxRender;
				$this->pathPrefix = $pathPrefix;

				$this->results = [
					[
						'data' => $value
					]
				];
			}

			public function getActualPrintouts() {
				return is_object( $this->value )
					? array_keys( get_object_vars( $this->value ) )
					: array_keys( $this->value );
			}

			public function getProcessedSchemaMap() {
				return $this->processedSchemaMap;
			}

			public function getProcessedSchema() {
				return $this->processedSchema;
			}

			public function schemaEntryForPrintout( string $printout ): ?array {
				$key = $this->pathPrefix === ''
					? $printout
					: $this->pathPrefix . '.' . $printout;
				return $this->processedSchemaMap[ $key ] ?? null;
			}
		};

		$linkRenderer = $this->getLinkRenderer();
		$pager = new self( $class, $linkRenderer );
		return $pager->getFullOutput();
	}

	/**
	 * @inheritDoc
	 */
	public function reallyDoQuery( $offset, $limit, $order ) {
		return $this->mockupResults();
	}

	protected function extractResultInfo_( $isFirst, $limit, IResultWrapper $res ) {
		$numRows = $this->parentClass->count;

		if ( $this->mIsBackwards ) {
			$this->mIsFirst = ( $numRows < $limit );
			$this->mIsLast = $isFirst;
		} else {
			$this->mIsFirst = $isFirst;
			$this->mIsLast = ( $numRows < $limit );
		}
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultQuery() {
		$query = parent::getDefaultQuery();
		unset( $query['action'] );
		return $query;
	}

	/**
	 * @inheritDoc
	 */
	public function getPagingQueries() {
		if ( !$this->mQueryDone ) {
			$this->doQuery();
		}

		$offset = (int)( $this->parentClass->params['offset'] ?? 0 );
		$count = (int)( $this->parentClass->count ?? 0 );
		$limit = (int)$this->mLimit;

		$prevOffset = max( 0, $offset - $limit );
		$nextOffset = $offset + $limit;
		$lastOffset = max( 0, $count - $limit );

		$prev = $this->mIsFirst ? false : [ 'offset' => $prevOffset ];
		$next = $this->mIsLast  ? false : [ 'offset' => $nextOffset ];
		$first = $this->mIsFirst ? false : [ 'offset' => 0 ];
		$last = $this->mIsLast  ? false : [ 'offset' => $lastOffset ];

		return [
			'prev' => $prev,
			'next' => $next,
			'first' => $first,
			'last' => $last,
		];
	}

	/**
	 * @param bool $isFirst
	 * @param int $limit Exact query limit (mLimit + 1)
	 * @param IResultWrapper $res
	 */
	protected function extractResultInfo( $isFirst, $limit, IResultWrapper $res ) {
		$numRows = $res->numRows();

		$offset = (int)( $this->parentClass->params['offset'] ?? 0 );
		$count = (int)( $this->parentClass->count ?? 0 );

		$this->mIsFirst = ( $offset <= 0 );
		$this->mIsLast = ( $offset + $numRows >= $count );

		$this->mFirstShown = $numRows ? [ (string)$offset ] : [];
		$this->mLastShown = $numRows ? [ (string)( $offset + $numRows ) ] : [];
		$this->mPastTheEndIndex = [];
		$this->mPastTheEndRow = null;
	}

	/**
	 * @return FakeResultWrapper
	 * @see https://gerrit.wikimedia.org/r/plugins/gitiles/mediawiki/extensions/CIForms/+/refs/heads/master/includes/specials/CIFormsManage.php
	 */
	protected function mockupResults() {
		$data = $this->parentClass->results;

		$ret = [];
		foreach ( $data as $value ) {
			$ret[] = $value['data'];
		}
/*
		if ( !$this->parentClass->isNestedTable ) {
			foreach ( $data as $value ) {
				// if ( $value['title']->isSpecial( 'Badtitle' ) ) {
				// 	continue;
				// }
				$ret[] = $value['data'];
			}

		} else {
			foreach ( $data as $value ) {
				$ret[] = $value['data'];
			}
		}
*/
		return new FakeResultWrapper( $ret );
	}

	/**
	 * @param stdClass $row
	 * @return string
	 */
	public function formatRow( $row ) {
		$this->currentIndex++;

		if ( !$this->parentClass->isNestedTable ) {
			return parent::formatRow( $row );
		}

		// In case formatValue etc need to know
		$this->mCurrentRow = $row;

		$fieldNames = $this->getFieldNames();
		$s = '';

		foreach ( $fieldNames as $field => $name ) {
			$value = $row->$field ?? null;
			$formatted = strval( $this->formatValue( $field, $value ) );

			if ( $formatted === '' ) {
				$formatted = "\u{00A0}";
			}

			$s .= HtmlClass::openElement( 'tr', $this->getRowAttrs( $row ) ) . "\n";

			// <th> label for this field
			$s .= HtmlClass::rawElement(
				'th',
				[ 'class' => 'visualdata-pager-row-label' ],
				htmlspecialchars( $name )
			) . "\n";

			// <td> value for this field
			$s .= HtmlClass::rawElement(
				'td',
				$this->getCellAttrs( $field, $value ),
				$formatted
			) . "\n";

			$s .= HtmlClass::closeElement( 'tr' ) . "\n";
		}

		return $s;
	}

	/**
	 * @stable to override
	 * @return string
	 */
	protected function getStartBody() {
		if ( !$this->parentClass->isNestedTable ) {
			return parent::getStartBody();
		}

		$ret = HtmlClass::openElement( 'table', [
			'class' => $this->getTableClass() ]
		);
		$ret .= HtmlClass::openElement( 'tbody' ) . "\n";

		return $ret;
	}

	/**
	 * @return string
	 */
	protected function getTableClass() {
		$classes = [
			parent::getTableClass(),
			'visualdata-pager-table'
		];
		if ( $this->parentClass->isNestedTable ) {
			$classes[] = 'visualdata-pager-table-nested';
		}

		return implode( ' ', $classes );
	}

	/**
	 * @return string
	 */
	public function getIndexField() {
		return 'page_title';
	}

	/**
	 * @return string
	 */
	public function getDefaultSort() {
		return 'page_title';
	}

	/**
	 * @param string $field
	 * @return bool
	 */
	protected function isFieldSortable( $field ) {
		// return false;
	}
}
