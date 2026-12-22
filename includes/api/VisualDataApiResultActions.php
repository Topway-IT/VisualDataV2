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

use MediaWiki\Extension\JsonForms\ParametersProcessor;
use MediaWiki\Extension\VisualData\Aliases\Title as TitleClass;
use MediaWiki\MediaWikiServices;

class VisualDataApiResultActions extends ApiBase {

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

		$data = json_decode( $params['data'], true );

		$formSchema = \JsonForms::getSourceSchema(
			'CreatePageForm',
			'JsonSchema/Core',
		);

		if ( !$formSchema ) {
			$result->addValue( [ $this->getModuleName() ], 'error', 'Cannot load core schema' );
			return;
		}

		$parametersProcessor = new ParametersProcessor( [], $formSchema );
		$parametersProcessor->buildOptionsSchema();
		$allParameters = $parametersProcessor->getOptions();

		// $formDescriptor = \JsonForms::getSourceSchema( $data['schema'], 'JsonForm' );
/*
		$formDescriptor = (object)[
			'edit' => $title->getFullText(),
			'schema' => $data['schema'],
			'editor_options' => (object)[
				'base_options' => 'MediaWiki:JsonFormsOptions',
				// 'debug' => true
			],
			'view' => 'popup',
			'width' => 'auto'
		];
*/

		if ( $data['action'] === 'create' ) {
			$formDescriptor = \JsonForms::getSourceSchema( $data['query']['table']['CRUD']['create_form'], 'JsonForm' );
			if ( !$formDescriptor ) {
				$result->addValue( [ $this->getModuleName() ], 'error', 'Cannot load form schema' );
				return;
			}
		} else {
			$title = TitleClass::newFromId( $data['pageid'] );

			if ( !$title || !$title->isKnown() ) {
				$result->addValue( [ $this->getModuleName() ], 'error', 'unknown article' );
				return;
			}

			$formDescriptor = \JsonForms::getSourceSchema( 'Default', 'JsonForm' );
			if ( !$formDescriptor ) {
				$result->addValue( [ $this->getModuleName() ], 'error', 'Cannot load form schema' );
				return;
			}
			$formDescriptor->edit = $title->getFullText();
			$formDescriptor->name = 'Default';
		}

		$formDescriptor->schema = $data['schema'];
		$formDescriptor->view = 'popup';
		$formDescriptor->return = 'origin';
		$formDescriptor->edit_categories = $data['query']['categories'];
		// $formDescriptor->editor_options->debug = true;

		$formDescriptor = $parametersProcessor->mergeFormDescriptor( $formDescriptor );

		unset( $formDescriptor->inline_css );

		$result_ = \JsonForms::getFormData( $user, $output, $formDescriptor );

		$result->addValue( [ $this->getModuleName() ], 'result', json_encode( $result_ ) );
	}

	/**
	 * @inheritDoc
	 */
	public function getAllowedParams() {
		return [
			'data' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_REQUIRED => true
			],
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getExamplesMessages() {
		return [
			'action=visualdataresultactions'
				=> 'apihelp-visualdataresultactions-example-1'
		];
	}
}
