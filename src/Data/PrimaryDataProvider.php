<?php

namespace BlueSpice\WhoIsOnline\Data;

class PrimaryDataProvider extends \MWStake\MediaWiki\Component\DataStore\PrimaryDatabaseDataProvider {

	/**
	 * @return string[]
	 */
	protected function getTableNames() {
		return [ Schema::TABLE_NAME ];
	}

	/**
	 * Fields for a query with `GROUP BY $groupBy`. Standard SQL (e.g. PostgreSQL or MySQL with
	 * `ONLY_FULL_GROUP_BY`) requires all other columns to be aggregated
	 *
	 * @param string[] $groupBy
	 * @return string[]
	 */
	protected function makeGroupedFields( array $groupBy ): array {
		$fields = [];
		foreach ( [
			Record::ID, Record::USER_ID, Record::ACTOR, Record::USER_NAME, Record::USER_REAL_NAME, Record::PAGE_ID,
			Record::PAGE_NAMESPACE, Record::PAGE_TITLE, Record::TIMESTAMP, Record::ACTION
		] as $field ) {
			$fields[$field] = in_array( $field, $groupBy, true ) ? $field : "MAX($field)";
		}
		return $fields;
	}

	/**
	 * @param \stdClass $row
	 */
	protected function appendRowToData( \stdClass $row ) {
		$this->data[] = new Record( (object)[
			Record::ID => $row->{Record::ID},
			Record::USER_ID => $row->{Record::USER_ID},
			Record::ACTOR => $row->{Record::ACTOR},
			Record::USER_NAME => $row->{Record::USER_NAME},
			Record::USER_REAL_NAME => $row->{Record::USER_REAL_NAME},
			Record::PAGE_ID => $row->{Record::PAGE_ID},
			Record::PAGE_NAMESPACE => $row->{Record::PAGE_NAMESPACE},
			Record::PAGE_TITLE => $row->{Record::PAGE_TITLE},
			Record::TIMESTAMP => $row->{Record::TIMESTAMP},
			Record::ACTION => $row->{Record::ACTION},
		] );
	}
}
