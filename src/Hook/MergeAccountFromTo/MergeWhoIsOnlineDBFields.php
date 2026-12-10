<?php

namespace BlueSpice\WhoIsOnline\Hook\MergeAccountFromTo;

use BlueSpice\DistributionConnector\Hook\MergeAccountFromTo;

class MergeWhoIsOnlineDBFields extends MergeAccountFromTo {

	protected function doProcess() {
		$oldActorId = $this->oldUser->getActorId();
		if ( !$oldActorId ) {
			return;
		}
		$utilityFactory = $this->getServices()->getService( 'BSUtilityFactory' );
		$dbw = $this->getServices()->getDBLoadBalancer()->getConnection( DB_PRIMARY );
		$dbw->update(
			'bs_whoisonline',
			[
				'wo_user_id' => $this->newUser->getId(),
				'wo_actor' => $this->getServices()->getActorNormalization()->acquireActorId( $this->newUser, $dbw ),
				'wo_user_name' => $this->newUser->getName(),
				'wo_user_real_name' => $utilityFactory->getUserHelper( $this->newUser )
					->getDisplayName()
			],
			[ 'wo_actor' => $oldActorId ],
			__METHOD__
		);
	}

}
