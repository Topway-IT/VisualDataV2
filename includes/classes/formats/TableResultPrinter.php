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

use MediaWiki\Extension\JsonForms\InfoboxRender;
use MediaWiki\Extension\JsonForms\TemplateRender;
use MediaWiki\Extension\VisualData\ResultPrinter;
use MediaWiki\MediaWikiServices;

class TableResultPrinter extends ResultPrinter {

	/** @var bool */
	public $isNestedTable = false;
			
	/** @var array */
	public $results;
			
	/** @var InfoboxRender */
	public $infoboxRender;
			
	/** @var TemplateRender */
	public $templateRender;

	/** @var int */
	public $count;

	/**
	 * @inheritDoc
	 */
	public function isHtml() {
		return true;
	}

	/**
	 * @inheritDoc
	 */
	public function getResults() {
		$methodCount = ( $this->params['table']['mode'] === 'repeat' ?  'getCount' : 'getCountTree' );
		$this->count = $this->queryProcessor->$methodCount();

		$method = ( $this->params['table']['mode'] === 'repeat' ?  'getResults' : 'getResultsTree' );
		$results = $this->queryProcessor->$method();

		$this->setContainerData( $results );

		return $this->processResults( $results );
	}

	/**
	 * @param array $results
	 */
	public function setContainerData( $results ) {
		$rows = [];
		foreach ( $results as $value ) {
			$rows[] = $value['title']->isKnown() ? $value['title']->getID() : 0;
		}

		$this->containerData['data-rows'] = json_encode( $rows );
	}

	/**
	 * @inheritDoc
	 */
	public function processResults( $results ) {
		if ( count( $this->queryProcessorErrors() ) ) {
			return implode( ', ', $this->queryProcessorErrors() );
		}
		if ( $this->params['debug'] ) {
			return $results;
		}

		$this->results = $results;
		
		// print_r($results);
		//exit;
		return $this->renderTable();
	}

	/**
	 * @inheritDoc
	 */
	private function renderTable() {
		$title = null;
		$parameters = [];
		$infoboxRender = new InfoboxRender( $this->user, $title, $parameters );
		$processedSchema = $this->getProcessedSchemaMap();
		if ( $processedSchema ) {
			$infoboxRender->setSchemaMap( $processedSchema );
		}
		$this->infoboxRender = $infoboxRender;

		$this->templateRender = new TemplateRender( $this->user, $title, $parameters );
		$this->templateRender->setParser( $this->parser );

		$linkRenderer = MediaWikiServices::getInstance()
			->getLinkRendererFactory()
			->create();

		$pager = new TableResultPrinterPager( $this, $linkRenderer );
		$this->context->getOutput()->enableOOUI();
		$out = $this->parser->getOutput();
		$out->addModuleStyles( $pager->getModuleStyles() );

		return $pager->getFullOutput();
	}

}
