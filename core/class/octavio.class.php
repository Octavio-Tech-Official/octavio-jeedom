<?php
/* This file is part of the Octavio plugin for Jeedom.
 *
 * It is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License, version 2 or later.
 */

require_once __DIR__ . '/../../../../core/php/core.inc.php';

/**
 * Octavio Bridge / StreamG2 controlled over the product's local IP API
 * (HTTP port 8091, see PROTOCOL.md of the device service).
 * Commands are sent at once; the state is read back every second by the
 * plugin's background task (cron "daemon", no dependency).
 */
class octavio extends eqLogic {

	const PORT = 8091;

	/** [logicalId, name, type, subType, generic type, unit] — both products. */
	private static function infoCommands($bridge) {
		$cmds = array(
			array('power', __('Marche', __FILE__), 'binary', 'MEDIA_STATE', ''),
			array('volume', __('Volume', __FILE__), 'numeric', 'VOLUME', '%'),
			array('mute', __('Muet', __FILE__), 'binary', '', ''),
			array('playback', __('État de lecture', __FILE__), 'string', 'MEDIA_STATUS', ''),
			array('media_title', __('Titre', __FILE__), 'string', 'MEDIA_TITLE', ''),
			array('media_artist', __('Artiste', __FILE__), 'string', 'MEDIA_ARTIST', ''),
			array('media_album', __('Album', __FILE__), 'string', 'MEDIA_ALBUM', ''),
			array('health', __('État du produit', __FILE__), 'string', '', ''),
		);
		if ($bridge) {
			$cmds[] = array('source', __('Entrée', __FILE__), 'string', '', '');
			$cmds[] = array('preset', __('Preset', __FILE__), 'string', '', '');
			$cmds[] = array('night', __('Mode nuit', __FILE__), 'binary', '', '');
			$cmds[] = array('loudness', __('Loudness', __FILE__), 'binary', '', '');
			$cmds[] = array('spatial', __('Mode spatial', __FILE__), 'binary', '', '');
		}
		$cmds[] = array('max_volume', __('Volume maximum', __FILE__), 'numeric', '', '');
		$cmds[] = array('power_on_volume_last', __('Conserver le volume précédent', __FILE__), 'binary', '', '');
		$cmds[] = array('power_on_volume', __('Volume au démarrage', __FILE__), 'numeric', '', '');
		if ($bridge) {
			$cmds[] = array('room_eq', __('Calibration acoustique', __FILE__), 'binary', '', '');
			$cmds[] = array('input_format', __('Format de l\'entrée optique', __FILE__), 'string', '', '');
			foreach (self::presetSettingNames() as $key => $names) {
				$cmds[] = array($key, $names[0], 'string', '', '');
			}
		}
		return $cmds;
	}

	/** Preset settings: key => [info name, action name]. */
	private static function presetSettingNames() {
		return array(
			'boot_preset' => array(__('Preset au démarrage', __FILE__), __('Choisir le preset au démarrage', __FILE__)),
			'auto_preset_spdif' => array(__('Preset pour Optique', __FILE__), __('Choisir le preset pour Optique', __FILE__)),
			'auto_preset_aux1' => array(__('Preset pour RCA 1', __FILE__), __('Choisir le preset pour RCA 1', __FILE__)),
			'auto_preset_aux2' => array(__('Preset pour RCA 2', __FILE__), __('Choisir le preset pour RCA 2', __FILE__)),
			'auto_preset_usbc' => array(__('Preset pour USB-C', __FILE__), __('Choisir le preset pour USB-C', __FILE__)),
			'auto_preset_stream' => array(__('Preset pour Streaming', __FILE__), __('Choisir le preset pour Streaming', __FILE__)),
		);
	}

	/** Spatial algorithm id => displayed name. */
	private static function algorithmNames() {
		return array('ircam' => 'StereoToSpatial by IRCAM', 'thx' => 'THX Spatial Audio');
	}

	/** API key read by an info command. */
	private static function apiKey($logicalId) {
		return $logicalId == 'power_on_volume_last' ? 'power_on_volume' : $logicalId;
	}

	/** API input id => displayed name. */
	private static function sourceNames() {
		return array(
			'spdif' => __('Optique', __FILE__),
			'aux1' => 'RCA 1',
			'aux2' => 'RCA 2',
			'usbc' => 'USB-C',
			'stream' => __('Streaming', __FILE__),
		);
	}

	/** [logicalId, name, subType, generic type, linked info, key, value] */
	private static function actionCommands($bridge) {
		$cmds = array(
			array('on', __('Allumer', __FILE__), 'other', 'MEDIA_ON', 'power', 'power', 'on'),
			array('off', __('Veille', __FILE__), 'other', 'MEDIA_OFF', 'power', 'power', 'standby'),
			array('volume_set', __('Régler le volume', __FILE__), 'slider', 'SET_VOLUME', 'volume', 'volume', '#slider#'),
			array('volume_up', __('Volume +', __FILE__), 'other', '', '', 'volume', 'up'),
			array('volume_down', __('Volume -', __FILE__), 'other', '', '', 'volume', 'down'),
			array('mute_on', __('Couper le son', __FILE__), 'other', 'MEDIA_MUTE', 'mute', 'mute', 'on'),
			array('mute_off', __('Rétablir le son', __FILE__), 'other', 'MEDIA_UNMUTE', 'mute', 'mute', 'off'),
			array('play', __('Lecture', __FILE__), 'other', 'MEDIA_RESUME', '', 'playback', 'play'),
			array('pause', __('Pause', __FILE__), 'other', 'MEDIA_PAUSE', '', 'playback', 'pause'),
			array('next', __('Suivant', __FILE__), 'other', 'MEDIA_NEXT', '', 'playback', 'next'),
			array('previous', __('Précédent', __FILE__), 'other', 'MEDIA_PREVIOUS', '', 'playback', 'previous'),
		);
		if ($bridge) {
			$cmds[] = array('source_set', __('Choisir l\'entrée', __FILE__), 'select', '', 'source', 'source', '#select#');
			$cmds[] = array('preset_set', __('Choisir le preset', __FILE__), 'select', '', 'preset', 'preset', '#select#');
			foreach (array('night' => __('Mode nuit', __FILE__), 'loudness' => __('Loudness', __FILE__), 'spatial' => __('Mode spatial', __FILE__)) as $key => $name) {
				$cmds[] = array($key . '_on', $name . ' ' . __('activé', __FILE__), 'other', '', $key, $key, 'on');
				$cmds[] = array($key . '_off', $name . ' ' . __('désactivé', __FILE__), 'other', '', $key, $key, 'off');
			}
		}
		$cmds[] = array('max_volume_set', __('Régler le volume maximum', __FILE__), 'slider', '', 'max_volume', 'max_volume', '#slider#');
		$cmds[] = array('power_on_volume_set', __('Régler le volume au démarrage', __FILE__), 'slider', '', 'power_on_volume', 'power_on_volume', '#slider#');
		$name = __('Conserver le volume précédent', __FILE__);
		$cmds[] = array('power_on_volume_last_on', $name . ' ' . __('activé', __FILE__), 'other', '', 'power_on_volume_last', 'power_on_volume', 'last');
		// as in the Octavio app: the current volume becomes the power-on volume
		$cmds[] = array('power_on_volume_last_off', $name . ' ' . __('désactivé', __FILE__), 'other', '', 'power_on_volume_last', 'power_on_volume', '#volume#');
		if ($bridge) {
			$name = __('Calibration acoustique', __FILE__);
			$cmds[] = array('room_eq_on', $name . ' ' . __('activé', __FILE__), 'other', '', 'room_eq', 'room_eq', 'on');
			$cmds[] = array('room_eq_off', $name . ' ' . __('désactivé', __FILE__), 'other', '', 'room_eq', 'room_eq', 'off');
			foreach (self::presetSettingNames() as $key => $names) {
				$cmds[] = array($key . '_set', $names[1], 'select', '', $key, $key, '#select#');
			}
		}
		return $cmds;
	}

	// --- Device API -------------------------------------------------------------

	public function apiUrl($path) {
		$url = 'http://' . $this->getConfiguration('ip') . ':' . self::PORT . '/v1' . $path . (strpos($path, '?') === false ? '?' : '&') . 'client=jeedom';
		$token = $this->getConfiguration('token');
		if ($token != '') {
			$url .= '&token=' . urlencode($token);
		}
		return $url;
	}

	public function apiGet($path, $timeout = 3) {
		$http = new com_http($this->apiUrl($path));
		$http->setNoReportError(true);
		$body = $http->exec($timeout, 1);
		$data = json_decode($body, true);
		if (!is_array($data)) {
			throw new Exception(__('Réponse invalide du produit', __FILE__));
		}
		if (isset($data['ok']) && $data['ok'] === false) {
			throw new Exception($data['error']['code'] . ': ' . $data['error']['message']);
		}
		return $data;
	}

	/** Command as a single URL (GET /v1/cmd/<key>/<value>). */
	public function send($key, $value) {
		$this->apiGet('/cmd/' . rawurlencode($key) . '/' . rawurlencode($value));
	}

	// --- Equipment lifecycle ------------------------------------------------------

	public function preSave() {
		if ($this->getConfiguration('ip') == '') {
			throw new Exception(__('Renseignez l\'adresse IP du produit', __FILE__));
		}
		try {
			$info = $this->apiGet('/info');
			$this->setConfiguration('model', $info['model']);
			$this->setConfiguration('presets', isset($info['presets']) ? $info['presets'] : array());
			$keys = array();
			foreach (isset($info['keys']) ? $info['keys'] : array() as $k) {
				$keys[] = $k['key'];
			}
			$this->setConfiguration('keys', $keys);
		} catch (Exception $e) {
			log::add(__CLASS__, 'warning', $this->getHumanName() . ' : ' . $e->getMessage());
		}
	}

	public function postSave() {
		$bridge = $this->getConfiguration('model', 'bridge') == 'bridge';
		$infoIds = array();
		foreach (self::infoCommands($bridge) as $order => $c) {
			if ($this->hasKey(self::apiKey($c[0]))) {
				$infoIds[$c[0]] = $this->saveInfoCmd($c, $order);
			}
		}
		foreach (self::actionCommands($bridge) as $order => $c) {
			if ($this->hasKey($c[5])) {
				$this->saveActionCmd($c, 100 + $order, $infoIds);
			}
		}
		$refresh = $this->getCmd(null, 'refresh');
		if (!is_object($refresh)) {
			$refresh = new octavioCmd();
			$refresh->setLogicalId('refresh');
			$refresh->setName(__('Rafraîchir', __FILE__));
			$refresh->setOrder(200);
		}
		$refresh->setEqLogic_id($this->getId());
		$refresh->setType('action');
		$refresh->setSubType('other');
		$refresh->save();
		if ($this->getIsEnable()) {
			$this->refreshState();
		}
	}

	/** Keys listed by the product at the last save (all of them if unknown). */
	private function hasKey($key) {
		$keys = $this->getConfiguration('keys', array());
		return !is_array($keys) || count($keys) == 0 || in_array($key, $keys);
	}

	/** [logicalId, name, subType, generic type, unit]; returns the command id. */
	private function saveInfoCmd($c, $order) {
		list($logicalId, $name, $subType, $generic, $unit) = $c;
		$cmd = $this->getCmd(null, $logicalId);
		if (!is_object($cmd)) {
			$cmd = new octavioCmd();
			$cmd->setLogicalId($logicalId);
			$cmd->setName($name);
			$cmd->setOrder($order);
			$cmd->setIsVisible(in_array($logicalId, array('power', 'volume', 'source', 'preset', 'media_title')) ? 1 : 0);
		}
		$cmd->setEqLogic_id($this->getId());
		$cmd->setType('info');
		$cmd->setSubType($subType);
		if ($generic != '') {
			$cmd->setGeneric_type($generic);
		}
		if ($unit != '') {
			$cmd->setUnite($unit);
		}
		if (in_array($logicalId, array('volume', 'max_volume', 'power_on_volume'))) {
			$cmd->setConfiguration('minValue', 0);
			$cmd->setConfiguration('maxValue', 100);
		}
		$cmd->save();
		return $cmd->getId();
	}

	/** [logicalId, name, subType, generic type, linked info, key, value] */
	private function saveActionCmd($c, $order, $infoIds) {
		list($logicalId, $name, $subType, $generic, $linked, $key, $value) = $c;
		$cmd = $this->getCmd(null, $logicalId);
		if (!is_object($cmd)) {
			$cmd = new octavioCmd();
			$cmd->setLogicalId($logicalId);
			$cmd->setName($name);
			$cmd->setOrder($order);
		}
		$cmd->setEqLogic_id($this->getId());
		$cmd->setType('action');
		$cmd->setSubType($subType);
		$cmd->setConfiguration('key', $key);
		$cmd->setConfiguration('value', $value);
		if ($generic != '') {
			$cmd->setGeneric_type($generic);
		}
		if ($linked != '' && isset($infoIds[$linked])) {
			$cmd->setValue($infoIds[$linked]);
		}
		if ($subType == 'slider') {
			$cmd->setConfiguration('minValue', 0);
			$cmd->setConfiguration('maxValue', 100);
		}
		if ($subType == 'select') {
			$cmd->setConfiguration('listValue', $this->listFor($key));
		}
		$cmd->save();
	}

	/**
	 * The spatial algorithm commands appear once the product reports THX
	 * available, and then stay.
	 */
	private function addAlgorithmCommands() {
		$infoId = $this->saveInfoCmd(array('spatial_algorithm', __('Algorithme spatial', __FILE__), 'string', '', ''), 99);
		$this->saveActionCmd(array('spatial_algorithm_set', __('Choisir l\'algorithme spatial', __FILE__), 'select', '', 'spatial_algorithm', 'spatial_algorithm', '#select#'), 199, array('spatial_algorithm' => $infoId));
		$this->refreshWidget();
	}

	/** Preset id => name set in the Octavio app ("Preset N" when empty), unique. */
	public function presetNames() {
		$names = array('1' => 'Preset 1', '2' => 'Preset 2', '3' => 'Preset 3');
		foreach ((array) $this->getConfiguration('presets', array()) as $p) {
			if (isset($p['id'], $p['name']) && isset($names[$p['id']]) && trim($p['name']) != '') {
				$names[$p['id']] = trim(str_replace(array('|', ';'), ' ', $p['name']));
			}
		}
		$seen = array();
		foreach ($names as $id => $name) {
			if (isset($seen[$name])) {
				$names[$id] = $name . ' (' . $id . ')';
			}
			$seen[$names[$id]] = true;
		}
		return $names;
	}

	/**
	 * Select lists use the displayed names as values: the dashboard selects the
	 * option equal to the linked info, which holds the name. execute() turns
	 * them back into API ids.
	 */
	public function sourceList() {
		$names = self::sourceNames();
		unset($names['stream']); // read-only
		return self::selectList($names);
	}

	public function presetList() {
		return self::selectList($this->presetNames());
	}

	/** Select list of an action key. */
	public function listFor($key) {
		if ($key == 'source') {
			return $this->sourceList();
		}
		if ($key == 'spatial_algorithm') {
			return self::selectList(self::algorithmNames());
		}
		if ($key == 'preset') {
			return $this->presetList();
		}
		return self::selectList(array('none' => __('Aucun', __FILE__)) + $this->presetNames());
	}

	private static function selectList($names) {
		$list = array();
		foreach ($names as $name) {
			$list[] = $name . '|' . $name;
		}
		return implode(';', $list);
	}

	/** API value for a select: a displayed name or the API id itself. */
	public function apiValue($key, $value) {
		if ($key == 'source') {
			$id = array_search($value, self::sourceNames(), true);
		} elseif ($key == 'preset') {
			$id = array_search($value, $this->presetNames(), true);
		} elseif ($key == 'spatial_algorithm') {
			$id = array_search($value, self::algorithmNames(), true);
		} elseif ($key == 'boot_preset' || strpos($key, 'auto_preset_') === 0) {
			$id = array_search($value, array('none' => __('Aucun', __FILE__)) + $this->presetNames(), true);
		} else {
			$id = false;
		}
		return $id === false ? $value : (string) $id;
	}

	// --- State --------------------------------------------------------------------

	/** Reads /v1/state and updates the info commands (only changed values). */
	public function refreshState() {
		try {
			$state = $this->apiGet('/state', 2);
		} catch (Exception $e) {
			if ($this->getStatus('octavioOnline', 1) == 1) {
				log::add(__CLASS__, 'warning', $this->getHumanName() . ' ' . __('injoignable', __FILE__) . ' : ' . $e->getMessage());
				$this->setStatus('octavioOnline', 0);
			}
			return false;
		}
		$this->setStatus('octavioOnline', 1);
		if (isset($state['thx_available']) && $state['thx_available'] == 'yes' && !is_object($this->getCmd('info', 'spatial_algorithm'))) {
			$this->addAlgorithmCommands();
		}
		foreach ($state as $key => $value) {
			if ($value === null) {
				continue;
			}
			switch ($key) {
				case 'power':
					$value = $value == 'on' ? 1 : 0;
					break;
				case 'mute':
				case 'night':
				case 'loudness':
				case 'spatial':
				case 'room_eq':
					$value = $value == 'on' ? 1 : 0;
					break;
				case 'power_on_volume':
					// "last", "limit" (range set in the Octavio app) or a fixed volume
					$this->checkAndUpdateCmd('power_on_volume_last', $value === 'last' ? 1 : 0);
					if (!is_numeric($value)) {
						continue 2;
					}
					break;
				case 'input_format':
					$names = array('none' => __('Aucun signal', __FILE__), 'pcm' => 'PCM', 'ac3' => __('AC-3 multicanal', __FILE__), 'ac3_stereo' => __('AC-3 stéréo', __FILE__));
					$value = isset($names[$value]) ? $names[$value] : $value;
					break;
				case 'spatial_algorithm':
					$names = self::algorithmNames();
					$value = isset($names[$value]) ? $names[$value] : $value;
					break;
				case 'boot_preset':
				case 'auto_preset_spdif':
				case 'auto_preset_aux1':
				case 'auto_preset_aux2':
				case 'auto_preset_usbc':
				case 'auto_preset_stream':
					$names = array('none' => __('Aucun', __FILE__)) + $this->presetNames();
					$value = isset($names[$value]) ? $names[$value] : $value;
					break;
				case 'source':
					$names = self::sourceNames();
					$value = isset($names[$value]) ? $names[$value] : $value;
					break;
				case 'preset':
					$names = $this->presetNames();
					if ($value == 'custom') {
						$value = __('Réglages modifiés', __FILE__);
					} elseif (isset($names[$value])) {
						$value = $names[$value];
					}
					break;
				case 'playback':
					$names = array('playing' => __('Lecture', __FILE__), 'paused' => __('Pause', __FILE__), 'stopped' => __('Arrêt', __FILE__));
					$value = isset($names[$value]) ? $names[$value] : $value;
					break;
				case 'health':
					$names = array('ok' => 'OK', 'fault' => __('Défaut', __FILE__));
					$value = isset($names[$value]) ? $names[$value] : $value;
					break;
			}
			$this->checkAndUpdateCmd($key, $value);
		}
		return true;
	}

	/** Background loop body: Jeedom calls it again after deamonSleepTime. */
	public static function pull() {
		foreach (eqLogic::byType(__CLASS__, true) as $eq) {
			$eq->refreshState();
		}
	}

	/** Preset names can change in the app: re-read them every minute. */
	public static function cron() {
		foreach (eqLogic::byType(__CLASS__, true) as $eq) {
			if ($eq->getConfiguration('model', 'bridge') != 'bridge' || $eq->getStatus('octavioOnline', 1) == 0) {
				continue;
			}
			try {
				$info = $eq->apiGet('/info');
			} catch (Exception $e) {
				continue;
			}
			$presets = isset($info['presets']) ? $info['presets'] : array();
			if (json_encode($presets) == json_encode($eq->getConfiguration('presets', array()))) {
				continue;
			}
			$eq->setConfiguration('presets', $presets);
			$eq->save(true);
			foreach (array_merge(array('preset'), array_keys(self::presetSettingNames())) as $key) {
				$cmd = $eq->getCmd('action', $key . '_set');
				if (is_object($cmd)) {
					$cmd->setConfiguration('listValue', $eq->listFor($key));
					$cmd->save();
				}
			}
			// the preset infos take the new names at the next state read
		}
	}

	// --- Background task shown as the plugin daemon ---------------------------------

	public static function deamon_info() {
		$return = array('log' => '', 'state' => 'nok', 'launchable' => 'ok');
		$cron = cron::byClassAndFunction(__CLASS__, 'pull');
		if (is_object($cron) && $cron->running()) {
			$return['state'] = 'ok';
		}
		return $return;
	}

	public static function deamon_start() {
		self::deamon_stop();
		$cron = cron::byClassAndFunction(__CLASS__, 'pull');
		if (!is_object($cron)) {
			throw new Exception(__('Tâche octavio::pull introuvable, réinstallez le plugin', __FILE__));
		}
		$cron->run();
	}

	public static function deamon_stop() {
		$cron = cron::byClassAndFunction(__CLASS__, 'pull');
		if (is_object($cron)) {
			$cron->halt();
		}
	}

	public static function deamon_changeAutoMode($_mode) {
		$cron = cron::byClassAndFunction(__CLASS__, 'pull');
		if (is_object($cron)) {
			$cron->setEnable($_mode);
			$cron->save();
		}
	}
}

class octavioCmd extends cmd {

	public function execute($_options = array()) {
		$eq = $this->getEqLogic();
		if ($this->getLogicalId() == 'refresh') {
			$eq->refreshState();
			return;
		}
		$key = $this->getConfiguration('key');
		$value = $this->getConfiguration('value');
		if ($value == '#slider#') {
			$value = (string) round($_options['slider']);
		} elseif ($value == '#select#') {
			$value = $eq->apiValue($key, $_options['select']);
		} elseif ($value == '#volume#') {
			$volume = $eq->getCmd('info', 'volume');
			$volume = is_object($volume) ? $volume->execCmd() : '';
			$value = is_numeric($volume) ? (string) round($volume) : '30';
		}
		if ($key == '' || $value === '' || $value === null) {
			return;
		}
		$eq->send($key, $value);
		usleep(300000);
		$eq->refreshState();
	}
}
