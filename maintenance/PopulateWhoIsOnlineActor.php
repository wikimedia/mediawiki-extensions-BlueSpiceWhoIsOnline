<?php

use MediaWiki\Maintenance\LoggedUpdateMaintenance;

$IP = getenv( 'MW_INSTALL_PATH' );
if ( $IP === false ) {
	$IP = __DIR__ . '/../../..';
}
require_once "$IP/maintenance/Maintenance.php";

class PopulateWhoIsOnlineActor extends LoggedUpdateMaintenance {

	public function __construct() {
		parent::__construct();
		$this->addDescription( 'Populates bs_whoisonline.wo_actor from bs_whoisonline.wo_user_id' );
		$this->setBatchSize( 100 );
		$this->requireExtension( 'BlueSpiceWhoIsOnline' );
	}

	/**
	 * @return string
	 */
	protected function getUpdateKey() {
		return 'BlueSpiceWhoIsOnline-' . __CLASS__;
	}

	/**
	 * @return bool
	 */
	protected function doDBUpdates() {
		$dbw = $this->getPrimaryDB();
		if ( !$dbw->fieldExists( 'bs_whoisonline', 'wo_actor', __METHOD__ ) ) {
			$this->output( "Field bs_whoisonline.wo_actor does not exist, run update.php first\n" );
			return false;
		}
		$userIdentityLookup = $this->getServiceContainer()->getUserIdentityLookup();
		$actorNormalization = $this->getServiceContainer()->getActorNormalization();

		$updated = 0;
		$unknown = 0;
		$lastUserId = 0;
		while ( true ) {
			$userIds = $dbw->newSelectQueryBuilder()
				->select( 'wo_user_id' )
				->distinct()
				->from( 'bs_whoisonline' )
				->where( [
					'wo_actor' => 0,
					$dbw->expr( 'wo_user_id', '>', $lastUserId ),
				] )
				->orderBy( 'wo_user_id' )
				->limit( $this->getBatchSize() )
				->caller( __METHOD__ )
				->fetchFieldValues();
			if ( !$userIds ) {
				break;
			}
			foreach ( $userIds as $userId ) {
				$lastUserId = (int)$userId;
				$user = $userIdentityLookup->getUserIdentityByUserId( $lastUserId );
				if ( !$user ) {
					$this->output( "User with ID $lastUserId does not exist, skipping\n" );
					$unknown++;
					continue;
				}
				$actorId = $actorNormalization->acquireActorId( $user, $dbw );
				$dbw->newUpdateQueryBuilder()
					->update( 'bs_whoisonline' )
					->set( [ 'wo_actor' => $actorId ] )
					->where( [ 'wo_user_id' => $lastUserId, 'wo_actor' => 0 ] )
					->caller( __METHOD__ )
					->execute();
				$updated += $dbw->affectedRows();
			}
			$this->waitForReplication();
		}

		$this->output( "Populated wo_actor for $updated rows, $unknown unknown user IDs skipped\n" );
		return true;
	}
}

$maintClass = PopulateWhoIsOnlineActor::class;
require_once RUN_MAINTENANCE_IF_MAIN;
