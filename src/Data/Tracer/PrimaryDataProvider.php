<?php

namespace BlueSpice\WhoIsOnline\Data\Tracer;

use BlueSpice\WhoIsOnline\Data\Record;

class PrimaryDataProvider extends \BlueSpice\WhoIsOnline\Data\PrimaryDataProvider {

	/**
	 * @return string[]
	 */
	protected function getFields() {
		return $this->makeGroupedFields( [ Record::USER_NAME ] );
	}

	/**
	 * @return array
	 */
	protected function getDefaultOptions() {
		return [
			'GROUP BY' => Record::USER_NAME,
			'ORDER BY' => 'MAX(' . Record::TIMESTAMP . ') DESC',
		];
	}

}
