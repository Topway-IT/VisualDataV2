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

use MediaWiki\MediaWikiServices;

class VisualDataApiQuery extends ApiBase {

	/**
	 * @inheritDoc
	 */
	public function isWriteMode() {
		return false;
	}

	/**
	 * @inheritDoc
	 */
	public function mustBePosted(): bool {
		return true;
	}

	/**
	 * @inheritDoc
	 */
	public function needsToken() {
		return 'csrf';
	}

	/**
	 * @inheritDoc
	 */
	public function execute() {
		$user = $this->getUser();

		$result = $this->getResult();
		$params = $this->extractRequestParams();
		$context = RequestContext::getMain();
		$output = $this->getContext()->getOutput();

		$query = json_decode( $params['query'], true );
		$str = $params['str'];

		$parser = MediaWikiServices::getInstance()->getParserFactory()->create();
		$params = $query;
		$params['format'] = 'table-json';
		// @see ApiExpandTemplates
		// $parserOptions = ParserOptions::newFromContext( $context );
		// $titleObj = TitleClass::newFromText( $sourcePage );
		// $parser->startExternalParse( $titleObj, $parserOptions, Parser::OT_PREPROCESS );

		$errors_ = [];
		$resultPrinter = \VisualData::prepareResults(
			$parser,
			$context,
			$params,
			$errors_
		);

		$result_ = $resultPrinter->getResults();

		$errors = [];
		$result->addValue( [ $this->getModuleName() ], 'result', json_encode( $result_ ) );
	}

	/**
	 * @inheritDoc
	 */
	public function getAllowedParams() {
		return [
			'query' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_REQUIRED => true
			],
			'limit' => [
				ApiBase::PARAM_TYPE => 'integer',
				ApiBase::PARAM_REQUIRED => false
			],
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getExamplesMessages() {
		return [
			'action=visualdataquery'
				=> 'apihelp-visualdataquery-example-1'
		];
	}
}
