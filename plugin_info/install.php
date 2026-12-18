<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

/** Background task that reads the state of every product each second. */
function octavio_cron() {
	$cron = cron::byClassAndFunction('octavio', 'pull');
	if (!is_object($cron)) {
		$cron = new cron();
		$cron->setClass('octavio');
		$cron->setFunction('pull');
	}
	$cron->setEnable(1);
	$cron->setDeamon(1);
	$cron->setDeamonSleepTime(1);
	$cron->setSchedule('* * * * *');
	$cron->setTimeout(1440);
	$cron->save();
}

function octavio_install() {
	octavio_cron();
}

function octavio_update() {
	octavio_cron();
	foreach (eqLogic::byType('octavio') as $eq) {
		$eq->save(); // adds the commands of a newer version
	}
}

function octavio_remove() {
	$cron = cron::byClassAndFunction('octavio', 'pull');
	if (is_object($cron)) {
		$cron->remove();
	}
}
