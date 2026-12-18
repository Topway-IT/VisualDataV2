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

use MediaWiki\Extension\JsonForms\ParametersProcessor;
use MediaWiki\Extension\JsonForms\TemplateRender;
use MediaWiki\Extension\VisualData\ResultPrinter;

class RawResultPrinter extends ResultPrinter {

	/**
	 * @inheritDoc
	 */
	public function isHtml() {
		return false;
	}

	/**
	 * @inheritDoc
	 */
	public function getResults() {
		$results = $this->queryProcessor->getResults();
		// $results = $this->queryProcessor->getResultsTree();
		return $this->processResults( $results );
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

		$ret = [];
		foreach ( $results as $value ) {
			if ( $value['title']->isSpecial( 'Badtitle' ) ) {
				continue;
			}

			$ret[] = $value['data'];			
		}
		return $ret;
	}
	
}
